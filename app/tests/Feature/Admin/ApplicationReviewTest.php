<?php

use App\Enums\ApplicationStatusEnum;
use App\Enums\DocumentStatusEnum;
use App\Mail\ApplicationStatusMail;
use App\Mail\NoticeMail;
use App\Models\AccountApplication;
use App\Models\Admin;
use App\Models\ApplicationDocument;
use App\Models\Media;
use App\Support\ApplicationForm;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Admin → Customers → Applications (Phase 07): review, document decisions, decision and account.
 */
beforeEach(function (): void {
    Mail::fake();
});

/** A submitted individual application with every required document uploaded. */
function reviewable(ApplicationStatusEnum $status = ApplicationStatusEnum::UnderReview): AccountApplication
{
    $application = AccountApplication::factory()->completed()->submitted()->create(['status' => $status]);

    foreach (ApplicationForm::requiredDocuments($application) as $type) {
        $media = Media::query()->create(['src' => 'documents/x.enc', 'path' => 'documents', 'type' => 'image', 'size' => 1, 'original_file' => $type->value.'.jpg', 'storage' => 'kyc']);
        $application->documents()->create(['media_id' => $media->id, 'document_type' => $type]);
    }

    return $application;
}

function reviewer(array $permissions = ['application.view', 'application.update', 'application.approve', 'application.reject', 'application.hold', 'application.request-info', 'application.assign', 'kyc-document.view', 'kyc-document.approve', 'kyc-document.reject']): Admin
{
    return adminWithPermissions($permissions);
}

it('lists submitted applications but never drafts', function (): void {
    $listed = reviewable(ApplicationStatusEnum::Submitted);
    $listed->user->forceFill(['customer_number' => 'C000777'])->save();
    AccountApplication::factory()->create();
    $this->actingAs(reviewer(), 'admin');

    $this->get(route('admin.application.index'))->assertOk()->assertSee('application-table');
    $this->getJson(route('admin.application.index', ['draw' => 1]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.customer_number', 'C000777');
});

it('shows an application with its answers and documents', function (): void {
    $application = reviewable();

    $this->actingAs(reviewer(), 'admin')->get(route('admin.application.show', $application->id))
        ->assertOk()->assertSee('Alex Example')->assertSee($application->reference)->assertSee('Approve and open account');
});

it('does not open a draft', function (): void {
    $draft = AccountApplication::factory()->create();

    $this->actingAs(reviewer(), 'admin')->get(route('admin.application.show', $draft->id))->assertNotFound();
});

it('refuses approval to an admin who may only check documents', function (): void {
    $application = reviewable();

    $this->actingAs(reviewer(['application.view', 'kyc-document.view', 'kyc-document.approve']), 'admin')
        ->postJson(route('admin.application.approve', $application->id), ['currency' => 'CHF', 'reason' => 'ok'])
        ->assertForbidden();

    expect($application->refresh()->status)->toBe(ApplicationStatusEnum::UnderReview)->and($application->account)->toBeNull();
});

it('approves only after every document is accepted, then opens one active account', function (): void {
    $application = reviewable(ApplicationStatusEnum::Submitted);
    $this->actingAs($admin = reviewer(), 'admin');
    $approve = fn () => $this->postJson(route('admin.application.approve', $application->id), ['currency' => 'CHF', 'reason' => 'All checks passed']);

    $this->postJson(route('admin.application.start-review', $application->id))->assertJsonPath('status', true);
    $this->get(route('admin.application.show', $application->id))->assertSee('Required documents not accepted yet')->assertSee('Waiting for your decision');
    $approve()->assertJsonPath('status', false);
    expect($application->refresh()->account)->toBeNull()->and($application->assigned_admin_id)->toBe($admin->id);

    $application->documents->each(fn (ApplicationDocument $document) => $this->postJson(route('admin.kyc-document.approve', $document->id))->assertJsonPath('status', true));
    $approve()->assertJsonPath('status', true);
    $approve()->assertJsonPath('status', false);
    $this->get(route('admin.application.show', $application->id))->assertDontSee('Required documents not accepted yet');

    $account = $application->refresh()->account;
    expect($application->status)->toBe(ApplicationStatusEnum::Approved)
        ->and($account->currency->value)->toBe('CHF')
        ->and($account->status->value)->toBe('active')
        ->and($account->account_number)->toHaveLength(10)
        ->and($account->payment_reference)->toStartWith('PAY-');
    Mail::assertQueued(ApplicationStatusMail::class, 1);
    // One entry lists every accepted document, however many there are.
    $data = $application->user->notifications()->get()->pluck('data');
    expect($data->where('kind', 'documents-accepted'))->toHaveCount(1)
        ->and($data->firstWhere('kind', 'documents-accepted')['documents'])->toHaveCount($application->documents->unique('document_type')->count())
        ->and($data->pluck('title'))->toContain('Your account is open');
});

it('declines with a reason, creating no account and not telling the customer the reason', function (): void {
    $application = reviewable();
    $this->actingAs(reviewer(), 'admin');

    $this->postJson(route('admin.application.reject', $application->id), [])->assertJsonValidationErrors('reason');
    $this->postJson(route('admin.application.reject', $application->id), ['reason' => 'INTERNAL-REASON'])->assertJsonPath('status', true);

    expect($application->refresh()->status)->toBe(ApplicationStatusEnum::Declined)->and($application->account)->toBeNull();
    Mail::assertQueued(ApplicationStatusMail::class, fn (ApplicationStatusMail $mail): bool => ! str_contains($mail->render(), 'INTERNAL-REASON'));
});

it('asks for more information and lets the customer replace only what is not accepted', function (): void {
    Storage::fake('kyc');
    $application = reviewable();
    $selfie = $application->documents->firstWhere('document_type.value', 'selfie');
    $passport = $application->documents->firstWhere('document_type.value', 'passport');
    $this->actingAs(reviewer(), 'admin');

    $this->postJson(route('admin.kyc-document.approve', $passport->id));
    $this->postJson(route('admin.kyc-document.reject', $selfie->id), ['reason' => 'Too dark']);
    $this->postJson(route('admin.application.note', $application->id), ['body' => 'SECRET-NOTE']);
    $this->postJson(route('admin.application.request-info', $application->id), ['message' => 'Please take a new selfie', 'steps' => ['address', 'nonsense']])->assertJsonPath('status', true);

    Mail::assertQueued(ApplicationStatusMail::class, fn (ApplicationStatusMail $mail): bool => str_contains($mail->render(), 'Please take a new selfie'));
    Mail::assertQueued(NoticeMail::class, fn (NoticeMail $mail): bool => $mail->body === 'Selfie: Too dark');
    expect($application->user->notifications()->pluck('data')->pluck('title'))->toContain('A document was not accepted', 'More information needed');
    $customer = $application->user;
    $data = $this->actingAs($customer, 'web')->getJson('/api/v1/applications/current')->assertOk()->assertDontSee('SECRET-NOTE')->json('data');

    expect($data['editable'])->toBeTrue()
        ->and($data['editable_steps'])->toBe(['address', 'documents'])
        ->and($data['request_message'])->toBe('Please take a new selfie')
        ->and($data['missing'])->toBe(['document:selfie']);

    $upload = fn (string $type) => $this->postJson("/api/v1/applications/{$application->id}/documents", ['document_type' => $type, 'file' => UploadedFile::fake()->image('new.jpg'), 'captured_live' => true]);
    $upload('passport')->assertJsonValidationErrors('file');
    $this->deleteJson("/api/v1/applications/{$application->id}/documents/{$passport->id}")->assertConflict();
    $this->putJson("/api/v1/applications/{$application->id}/steps/personal", [])->assertConflict();
    $upload('selfie')->assertOk()->assertJsonPath('data.missing', []);

    expect($application->documents()->where('document_type', 'selfie')->sole()->status)->toBe(DocumentStatusEnum::Pending);
});

it('puts an application on hold and resumes it', function (): void {
    $application = reviewable();
    $this->actingAs(reviewer(), 'admin');

    $this->postJson(route('admin.application.hold', $application->id), ['reason' => 'Waiting for a reference'])->assertJsonPath('status', true);
    $this->postJson(route('admin.application.start-review', $application->id))->assertJsonPath('status', true);

    expect($application->refresh()->status)->toBe(ApplicationStatusEnum::UnderReview);
});

it('keeps the money screens out of the menu until the client approves them', function (): void {
    $admin = adminWithPermissions(['application.view', 'account.view', 'deposit.view', 'reconciliation.view']);

    $this->actingAs($admin, 'admin')->get(route('admin.application.index'))
        ->assertSee(route('admin.application.index'))
        ->assertDontSee(route('admin.account.index'))
        ->assertDontSee(route('admin.deposit.index'))
        ->assertDontSee(route('admin.reconciliation.index'));
});
