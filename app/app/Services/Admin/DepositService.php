<?php

namespace App\Services\Admin;

use App\Enums\DepositStatusEnum;
use App\Mail\DepositStatusMail;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\BankTransaction;
use App\Models\DepositDeclaration;
use App\Models\LedgerRequest;
use App\Repositories\AccountRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\BankTransactionRepository;
use App\Repositories\DepositDeclarationRepository;
use App\Repositories\GeneralSettingRepository;
use App\Repositories\KycFileRepository;
use App\Repositories\LedgerRequestRepository;
use App\Services\CustomerNotifier;
use App\Services\Ledger\LedgerException;
use App\Services\Ledger\LedgerService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Deposits (Phase 09): record a bank transaction, match it to an account, and have a second
 * person approve it, which posts it to the ledger. Also the company's bank details.
 */
class DepositService
{
    public function __construct(private readonly LedgerService $ledgerService) {}

    public function find(int $id): BankTransaction
    {
        return BankTransactionRepository::query()->with(['account.user', 'recorder', 'matcher', 'approver', 'journalEntry.reversal'])->findOrFail($id);
    }

    /**
     * What the person deciding on a transaction needs beside its figures: the customer's own
     * "I have paid" notes, whether the payer is the account holder, and what happened so far.
     *
     * @return array{declarations: Collection<int, DepositDeclaration>, nameDiffers: bool, history: array<int, array{label: string, who: string, at: ?Carbon, reason: ?string}>}
     */
    public function review(BankTransaction $transaction): array
    {
        $declarations = DepositDeclarationRepository::query()
            ->where(fn ($query) => $query
                ->where('bank_transaction_id', $transaction->id)
                ->orWhere(fn ($waiting) => $waiting->where('account_id', $transaction->account_id)->where('status', DepositStatusEnum::PendingBankConfirmation)))
            ->oldest('paid_on')->get();

        return [
            'declarations' => $declarations,
            'nameDiffers' => $transaction->account !== null && ! $this->payerIsHolder($transaction->payer_name, $transaction->account),
            'history' => $this->history($transaction),
        ];
    }

    /**
     * What customers say they have paid and is not confirmed yet.
     *
     * @return Collection<int, DepositDeclaration>
     */
    public function waitingDeclarations()
    {
        return DepositDeclarationRepository::query()->with(['account.user'])->where('status', DepositStatusEnum::PendingBankConfirmation)->oldest('paid_on')->get();
    }

    /**
     * Saves a bank transaction and matches it when the reference names an account of the same currency.
     *
     * @param  array<string, mixed>  $data
     */
    public function record(array $data): array
    {
        $account = $this->accountNamedIn($data);

        $transaction = BankTransactionRepository::create([
            ...$data,
            ...$this->matchFields($account),
            'recorded_by' => auth('admin')->id(),
        ]);

        AuditLogRepository::record('bank-transaction.recorded', $transaction, meta: ['bank_reference' => $transaction->bank_reference, 'matched' => (bool) $account]);

        return $this->done($transaction->id, $account ? __('Recorded and matched. Another person must approve it.') : __('Recorded, but not matched to an account.'));
    }

    /**
     * Reopens a rejected transaction with the right figures, so a wrong rejection or a typing
     * mistake does not lose the money. Whoever corrects it counts as the recorder.
     *
     * @param  array<string, mixed>  $data
     */
    public function correct(int $id, array $data): array
    {
        $reason = Arr::pull($data, 'reason');

        return $this->change($id, [DepositStatusEnum::Rejected], __('Reopened. Another person must approve it.'), function (BankTransaction $transaction) use ($data, $reason): void {
            $fields = ['amount', 'currency', 'value_date', 'payer_name', 'reference_text', 'reason', 'recorded_by'];
            $before = Arr::only($transaction->attributesToArray(), $fields);

            BankTransactionRepository::update($transaction, [
                ...$data,
                ...$this->matchFields($this->accountNamedIn($data)),
                'matched_by' => null,
                'reason' => null,
                'recorded_by' => auth('admin')->id(),
            ]);

            AuditLogRepository::record('bank-transaction.corrected', $transaction, before: $before, after: Arr::only($transaction->attributesToArray(), $fields), reason: $reason);
        });
    }

    /** Matches by hand: the account number or payment reference, and why. */
    public function match(int $id, string $key, string $note): array
    {
        $account = AccountRepository::query()->where('account_number', $key)->orWhere('payment_reference', Str::upper($key))->first();

        if (! $account) {
            return $this->failed(__('No account has this number or payment reference.'));
        }

        return $this->change($id, [DepositStatusEnum::ReceivedUnmatched, DepositStatusEnum::UnderReview], __('Matched. Another person must approve it.'), function (BankTransaction $transaction) use ($account, $note): void {
            if ($account->currency !== $transaction->currency) {
                throw new LedgerException(__('The account is in :account, the money in :money.', ['account' => $account->currency->value, 'money' => $transaction->currency->value]));
            }

            BankTransactionRepository::update($transaction, ['account_id' => $account->id, 'match_note' => $note, 'matched_by' => auth('admin')->id(), 'status' => DepositStatusEnum::UnderReview]);
            AuditLogRepository::record('bank-transaction.matched', $transaction, meta: ['account_id' => $account->id], reason: $note);
        });
    }

    /** The second person's approval: posts to the ledger and tells the customer. */
    public function approve(int $id): array
    {
        return $this->change($id, [DepositStatusEnum::UnderReview], __('Deposit confirmed and posted'), function (BankTransaction $transaction): void {
            $adminId = (int) auth('admin')->id();

            if (in_array($adminId, [$transaction->recorded_by, $transaction->matched_by], true)) {
                throw new LedgerException(__('Another person must approve this: you recorded or matched it.'));
            }

            $entry = $this->ledgerService->deposit($transaction, $adminId);
            BankTransactionRepository::update($transaction, ['status' => DepositStatusEnum::Confirmed, 'approved_by' => $adminId, 'approved_at' => now(), 'journal_entry_id' => $entry->id]);

            DepositDeclarationRepository::query()
                ->where(['account_id' => $transaction->account_id, 'status' => DepositStatusEnum::PendingBankConfirmation, 'amount' => $transaction->amount])
                ->oldest('id')->first()
                ?->update(['status' => DepositStatusEnum::Confirmed, 'bank_transaction_id' => $transaction->id]);

            AuditLogRepository::record('deposit.confirmed', $transaction, meta: ['journal' => $entry->reference]);
            $this->notify($transaction);
        });
    }

    /** Not a customer deposit, or wrong: nothing is credited. */
    public function reject(int $id, string $reason): array
    {
        return $this->change($id, [DepositStatusEnum::ReceivedUnmatched, DepositStatusEnum::UnderReview], __('Marked as not matched'), function (BankTransaction $transaction) use ($reason): void {
            BankTransactionRepository::update($transaction, ['status' => DepositStatusEnum::Rejected, 'reason' => $reason]);
            AuditLogRepository::record('deposit.rejected', $transaction, reason: $reason);
        });
    }

    /** Called by LedgerRequestService once the reversal journal of a deposit is posted. */
    public function markReversed(BankTransaction $transaction, string $reason): void
    {
        BankTransactionRepository::update($transaction, ['status' => DepositStatusEnum::Reversed, 'reason' => $reason]);
        DepositDeclarationRepository::query()->where('bank_transaction_id', $transaction->id)->update(['status' => DepositStatusEnum::Reversed]);
        AuditLogRepository::record('deposit.reversed', $transaction, reason: $reason);
        $this->notify($transaction, reversed: true);
    }

    /**
     * Closes an "I have paid" note whose money never arrived. Nothing was credited, so nothing
     * changes on the account; the customer sees it as not matched.
     */
    public function dismissDeclaration(int $declarationId, string $reason): array
    {
        $dismissed = DB::transaction(function () use ($declarationId, $reason): bool {
            $declaration = DepositDeclarationRepository::query()->lockForUpdate()->findOrFail($declarationId);

            if ($declaration->status !== DepositStatusEnum::PendingBankConfirmation) {
                return false;
            }

            DepositDeclarationRepository::update($declaration, ['status' => DepositStatusEnum::Rejected]);
            AuditLogRepository::record('deposit.declaration_dismissed', $declaration, reason: $reason);

            return true;
        });

        return $dismissed
            ? ['type' => 'success', 'flashType' => 'success', 'message' => __('Note dismissed'), 'route' => route('admin.deposit.index')]
            : $this->failed(__('This is not possible in the current status.'));
    }

    /**
     * One customer receipt, decrypted. Every view is audited.
     *
     * @return array{content: string, mime: string, name: string}
     */
    public function receipt(int $declarationId): array
    {
        $declaration = DepositDeclarationRepository::findOrFail($declarationId);
        $content = $declaration->receipt ? KycFileRepository::contents($declaration->receipt) : null;

        if ($content === null) {
            throw new NotFoundHttpException;
        }

        AuditLogRepository::record('deposit.receipt_viewed', $declaration);

        return ['content' => $content, 'mime' => KycFileRepository::mime($declaration->receipt), 'name' => (string) $declaration->receipt->original_file];
    }

    /**
     * @return array<string, ?string>
     */
    public function bankDetails(): array
    {
        return GeneralSettingRepository::bank();
    }

    /**
     * Changing where customers pay is a fraud risk, so old and new values are audited.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateBankDetails(array $data): array
    {
        $before = GeneralSettingRepository::bank();
        GeneralSettingRepository::updateBank($data);
        AuditLogRepository::record('deposit.bank_details_updated', before: $this->forAudit($before), after: $this->forAudit(GeneralSettingRepository::bank()));

        return ['type' => 'success', 'flashType' => 'success', 'message' => __('Bank details saved'), 'route' => route('admin.deposit.index')];
    }

    /**
     * The payer against the account's names (holder, applicant, company). Order, case, accents and
     * extra words such as a title do not count; a single shared word is not enough.
     */
    private function payerIsHolder(string $payer, Account $account): bool
    {
        $words = fn (?string $name): array => array_values(array_unique(preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii((string) $name)), -1, PREG_SPLIT_NO_EMPTY)));
        $paid = $words($payer);
        $data = $account->application?->data ?? [];

        foreach ([$account->user?->name, $data['personal']['full_name'] ?? null, $data['company']['company_name'] ?? null] as $name) {
            $held = $words($name);
            $shared = count(array_intersect($paid, $held));
            $shorter = min(count($paid), count($held));

            if ($shorter > 0 && $shared === $shorter && ($shorter > 1 || count($paid) === count($held))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Read from the audit log, so it shows what was recorded at the time.
     *
     * @return array<int, array{label: string, who: string, at: ?Carbon, reason: ?string}>
     */
    private function history(BankTransaction $transaction): array
    {
        $labels = [
            'bank-transaction.recorded' => 'Recorded',
            'bank-transaction.matched' => 'Matched by hand',
            'bank-transaction.corrected' => 'Reopened and corrected',
            'deposit.confirmed' => 'Approved and credited',
            'deposit.rejected' => 'Rejected',
            'deposit.reversed' => 'Reversed',
            'ledger-request.created' => 'Reversal requested',
            'ledger-request.rejected' => 'Reversal request rejected',
        ];
        $requests = $transaction->journal_entry_id
            ? LedgerRequestRepository::query()->where('journal_entry_id', $transaction->journal_entry_id)->pluck('id')
            : [];

        return AuditLogRepository::query()->with('admin')
            ->whereIn('action', array_keys($labels))
            ->where(fn ($query) => $query
                ->where(fn ($own) => $own->where('subject_type', class_basename(BankTransaction::class))->where('subject_id', $transaction->id))
                ->orWhere(fn ($own) => $own->where('subject_type', class_basename(LedgerRequest::class))->whereIn('subject_id', $requests)))
            ->oldest('id')->get()
            ->map(fn (AuditLog $log): array => ['label' => $labels[$log->action], 'who' => (string) $log->admin?->name, 'at' => $log->created_at, 'reason' => $log->reason])
            ->all();
    }

    /**
     * The audit log hides anything called an IBAN, which is right for customers' but not for the
     * company's pay-in number: a changed one must be traceable.
     *
     * @param  array<string, ?string>  $bank
     * @return array<string, ?string>
     */
    private function forAudit(array $bank): array
    {
        $number = Arr::pull($bank, 'bank_iban');

        return [...$bank, 'pay_to' => $number];
    }

    /**
     * The account whose payment reference the statement text names, in the same currency.
     *
     * @param  array<string, mixed>  $data
     */
    private function accountNamedIn(array $data): ?Account
    {
        return preg_match('/PAY-[A-Z0-9]{8}/i', (string) ($data['reference_text'] ?? ''), $found) === 1
            ? AccountRepository::query()->where('payment_reference', Str::upper($found[0]))->where('currency', $data['currency'])->first()
            : null;
    }

    /**
     * @return array{status: DepositStatusEnum, account_id: ?int, match_note: ?string}
     */
    private function matchFields(?Account $account): array
    {
        return [
            'status' => $account ? DepositStatusEnum::UnderReview : DepositStatusEnum::ReceivedUnmatched,
            'account_id' => $account?->id,
            'match_note' => $account ? 'Matched by the payment reference.' : null,
        ];
    }

    /**
     * The one way a transaction changes: the row is locked, so it cannot be approved twice.
     *
     * @param  array<int, DepositStatusEnum>  $from
     * @param  \Closure(BankTransaction): void  $change
     */
    private function change(int $id, array $from, string $message, \Closure $change): array
    {
        try {
            DB::transaction(function () use ($id, $from, $change): void {
                $transaction = BankTransactionRepository::query()->lockForUpdate()->findOrFail($id);

                if (! in_array($transaction->status, $from, true)) {
                    throw new LedgerException(__('This is not possible in the current status.'));
                }

                $change($transaction);
            });
        } catch (LedgerException $refused) {
            return $this->failed($refused->getMessage());
        }

        return $this->done($id, $message);
    }

    private function notify(BankTransaction $transaction, bool $reversed = false): void
    {
        /** @var Account $account */
        $account = $transaction->account()->with('user')->first();

        $amount = $transaction->currency->value.' '.number_format((float) $transaction->amount, 2);
        CustomerNotifier::send(
            $account->user,
            $reversed ? __('A deposit was reversed') : __('Your deposit has arrived'),
            $reversed ? __('A deposit of :amount was taken off your account again.', ['amount' => $amount]) : __(':amount was verified against our bank statement and credited.', ['amount' => $amount]),
            'account-transactions',
            tone: $reversed ? 'warning' : 'success',
        );

        Mail::to($account->user->email)->queue((new DepositStatusMail(
            $account->user->name,
            $transaction->currency->value.' '.number_format((float) $transaction->amount, 2),
            $transaction->bank_reference,
            $reversed,
        ))->afterCommit());
    }

    /**
     * @return array{type: string, flashType: string, message: string, route: string}
     */
    private function done(int $id, string $message): array
    {
        return ['type' => 'success', 'flashType' => 'success', 'message' => $message, 'route' => route('admin.deposit.show', $id)];
    }

    /**
     * @return array{type: string, flashType: string, message: string, route: string}
     */
    private function failed(string $message): array
    {
        return ['type' => 'error', 'flashType' => 'error', 'message' => $message, 'route' => ''];
    }
}
