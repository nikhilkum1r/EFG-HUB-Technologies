<?php

namespace App\Services\Admin;

use App\Enums\AccountStatusEnum;
use App\Enums\ApplicationStatusEnum;
use App\Enums\DocumentStatusEnum;
use App\Mail\ApplicationStatusMail;
use App\Models\AccountApplication;
use App\Repositories\AccountApplicationRepository;
use App\Repositories\AccountRepository;
use App\Repositories\AdminRepository;
use App\Repositories\ApplicationDocumentRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\KycFileRepository;
use App\Services\CustomerNotifier;
use App\Support\ApplicationForm;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Staff review of submitted applications (Phase 07): reviewer, notes, document decisions,
 * requests for more information, the decision and, on approval, the account.
 */
class ApplicationReviewService
{
    public function find(int $id): AccountApplication
    {
        return AccountApplicationRepository::findForReview($id);
    }

    /**
     * Admins who may be given an application to review.
     *
     * @return array<int, string>
     */
    public function reviewers(): array
    {
        return AdminRepository::query()->orderBy('name')->get()
            ->filter(fn ($admin): bool => $admin->isActive() && $admin->can('application.view'))
            ->pluck('name', 'id')
            ->all();
    }

    public function assign(int $id, int $adminId): array
    {
        $application = $this->find($id);

        if (! array_key_exists($adminId, $this->reviewers())) {
            return $this->failed(__('This administrator cannot review applications.'));
        }

        AccountApplicationRepository::update($application, ['assigned_admin_id' => $adminId]);

        return $this->done($id, __('Reviewer assigned'));
    }

    public function note(int $id, string $body): array
    {
        $this->find($id)->notes()->create(['admin_id' => auth('admin')->id(), 'body' => $body]);

        return $this->done($id, __('Note added'));
    }

    /** Submitted or resubmitted to "Under review"; also releases an application put on hold. */
    public function startReview(int $id): array
    {
        return $this->move($id, ApplicationStatusEnum::UnderReview, null, __('Review started'), function (AccountApplication $application): array {
            return $application->assigned_admin_id ? [] : ['assigned_admin_id' => auth('admin')->id()];
        });
    }

    public function hold(int $id, string $reason): array
    {
        return $this->move($id, ApplicationStatusEnum::OnHold, $reason, __('Application put on hold'));
    }

    public function decline(int $id, string $reason): array
    {
        $result = $this->move($id, ApplicationStatusEnum::Declined, $reason, __('Application declined'));

        if ($result['type'] !== 'error') {
            $this->mail($this->find($id));
        }

        return $result;
    }

    /**
     * Asks the customer to correct the listed steps and to replace every rejected document.
     *
     * @param  array<int, string>  $steps
     */
    public function requestInformation(int $id, string $message, array $steps): array
    {
        $result = $this->move($id, ApplicationStatusEnum::MoreInformationRequired, $message, __('The customer was asked for more information'), fn (AccountApplication $application): array => [
            'requested_steps' => array_values(array_intersect(ApplicationForm::dataSteps($application->type), $steps)),
            'current_step' => 'review',
        ]);

        if ($result['type'] !== 'error') {
            $this->mail($this->find($id), $message);
        }

        return $result;
    }

    /**
     * Required documents that are not accepted yet, and why. Approval is possible when empty.
     *
     * @return array<int, array{label: string, state: string}>
     */
    public function outstandingDocuments(AccountApplication $application): array
    {
        $outstanding = [];

        foreach (ApplicationForm::requiredDocuments($application) as $type) {
            $uploaded = $application->documents->where('document_type', $type);

            if ($uploaded->contains('status', DocumentStatusEnum::Accepted)) {
                continue;
            }

            $outstanding[] = [
                'label' => $type->label(),
                'state' => match (true) {
                    $uploaded->isEmpty() => __('Not uploaded'),
                    $uploaded->contains(fn ($document): bool => $document->status->needsReplacement()) => __('Rejected'),
                    default => __('Waiting for your decision'),
                },
            ];
        }

        return $outstanding;
    }

    /** Opens the account. Every required document must have been accepted first. */
    public function approve(int $id, string $currency, string $reason): array
    {
        $application = $this->find($id);
        $waiting = $this->outstandingDocuments($application);

        if ($waiting !== []) {
            return $this->failed(__('Accept these documents first: :documents.', ['documents' => implode(', ', array_column($waiting, 'label'))]));
        }

        $result = $this->move($id, ApplicationStatusEnum::Approved, $reason, __('Application approved and account opened'), function (AccountApplication $locked) use ($currency): array {
            AccountRepository::create([
                'user_id' => $locked->user_id,
                'account_application_id' => $locked->id,
                // Temporary formats until decision D11.
                'account_number' => '10'.str_pad((string) $locked->id, 8, '0', STR_PAD_LEFT),
                'payment_reference' => 'PAY-'.Str::upper(Str::random(8)),
                'type' => $locked->type,
                'currency' => $currency,
                'status' => AccountStatusEnum::Active,
                'opened_at' => now(),
            ]);

            return [];
        });

        if ($result['type'] !== 'error') {
            $this->mail($this->find($id));
        }

        return $result;
    }

    public function acceptDocument(int $documentId): array
    {
        return $this->decideDocument($documentId, DocumentStatusEnum::Accepted, null);
    }

    public function rejectDocument(int $documentId, string $reason): array
    {
        return $this->decideDocument($documentId, DocumentStatusEnum::Rejected, $reason);
    }

    /**
     * One KYC file, decrypted. Every view is audited.
     *
     * @return array{content: string, mime: string, name: string}
     */
    public function documentFile(int $documentId): array
    {
        $document = ApplicationDocumentRepository::findOrFail($documentId);
        $application = $this->find($document->account_application_id);
        $content = $document->media ? KycFileRepository::contents($document->media) : null;

        if ($content === null) {
            throw new NotFoundHttpException;
        }

        AuditLogRepository::record('kyc-document.viewed', $document, meta: ['reference' => $application->reference]);

        return ['content' => $content, 'mime' => KycFileRepository::mime($document->media), 'name' => (string) $document->media->original_file];
    }

    private function decideDocument(int $documentId, DocumentStatusEnum $status, ?string $reason): array
    {
        $document = ApplicationDocumentRepository::findOrFail($documentId);
        $application = $this->find($document->account_application_id);

        if ($application->status !== ApplicationStatusEnum::UnderReview) {
            return $this->failed(__('Documents can only be decided while the application is under review.'));
        }

        $changed = $document->status !== $status;
        ApplicationDocumentRepository::update($document, ['status' => $status, 'rejection_reason' => $reason]);
        AuditLogRepository::record('kyc-document.'.$status->value, $document, meta: ['reference' => $application->reference], reason: $reason);

        // Deciding the same way again tells the customer nothing new. Only a rejection needs them to act, so only that is emailed.
        if ($changed && $status === DocumentStatusEnum::Accepted) {
            CustomerNotifier::documentAccepted($application->user, $document->document_type->label());
        } elseif ($changed) {
            CustomerNotifier::send(
                $application->user,
                __('A document was not accepted'),
                __(':document: :reason', ['document' => $document->document_type->label(), 'reason' => $reason]),
                email: true,
                tone: 'warning',
            );
        }

        return $this->done($application->id, __('Document :status', ['status' => Str::lower($status->label())]));
    }

    /**
     * The one way staff change a status: the row is locked so two admins cannot decide twice.
     *
     * @param  (\Closure(AccountApplication): array<string, mixed>)|null  $extra
     */
    private function move(int $id, ApplicationStatusEnum $to, ?string $note, string $message, ?\Closure $extra = null): array
    {
        $moved = DB::transaction(function () use ($id, $to, $note, $extra): bool {
            $application = AccountApplicationRepository::query()->lockForUpdate()->with('documents')->findOrFail($id);

            if (! $application->status->canMoveTo($to)) {
                return false;
            }

            AccountApplicationRepository::moveTo($application, $to, 'admin', (int) auth('admin')->id(), $note, $extra ? $extra($application) : []);
            AuditLogRepository::record('application.'.$to->value, $application, meta: ['reference' => $application->reference], reason: $note);

            return true;
        });

        return $moved ? $this->done($id, $message) : $this->failed(__('This is not possible in the current status.'));
    }

    private function mail(AccountApplication $application, ?string $message = null): void
    {
        [$title, $body, $tone] = match ($application->status) {
            ApplicationStatusEnum::Approved => [__('Your account is open'), __('Your application is approved and account :number is active.', ['number' => $application->account?->account_number]), 'success'],
            ApplicationStatusEnum::Declined => [__('Application declined'), __('We are sorry, we cannot open an account for you. We have sent you an email.'), 'danger'],
            default => [__('More information needed'), (string) $message, 'warning'],
        };
        CustomerNotifier::send($application->user, $title, $body, tone: $tone);

        Mail::to($application->user->email)->queue(new ApplicationStatusMail(
            $application->user->name,
            (string) $application->reference,
            $application->status,
            $message,
            $application->account?->account_number,
        ));
    }

    /**
     * @return array{type: string, flashType: string, message: string, route: string}
     */
    private function done(int $id, string $message): array
    {
        return ['type' => 'success', 'flashType' => 'success', 'message' => $message, 'route' => route('admin.application.show', $id)];
    }

    /**
     * @return array{type: string, flashType: string, message: string, route: string}
     */
    private function failed(string $message): array
    {
        return ['type' => 'error', 'flashType' => 'error', 'message' => $message, 'route' => ''];
    }
}
