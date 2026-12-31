<?php

namespace App\Services\Admin;

use App\Enums\CurrencyEnum;
use App\Enums\DepositStatusEnum;
use App\Enums\LedgerAccountTypeEnum;
use App\Models\BankTransaction;
use App\Models\Reconciliation;
use App\Repositories\AuditLogRepository;
use App\Repositories\BankTransactionRepository;
use App\Repositories\JournalEntryRepository;
use App\Repositories\ReconciliationRepository;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Daily reconciliation (Phase 09): the bank statement balance against the ledger's bank
 * account, with what is recorded but not posted. Whatever is left is a difference to explain.
 */
class ReconciliationService
{
    public function history(): LengthAwarePaginator
    {
        return ReconciliationRepository::query()->with(['preparer', 'approver'])->latest('statement_date')->latest('id')->paginate(15);
    }

    /**
     * Recorded money that is not in the ledger: waiting for a match or approval, or rejected.
     *
     * @return Collection<int, BankTransaction>
     */
    public function openItems()
    {
        return BankTransactionRepository::query()
            ->whereIn('status', [DepositStatusEnum::ReceivedUnmatched, DepositStatusEnum::UnderReview, DepositStatusEnum::Rejected])
            ->oldest('value_date')->get();
    }

    /**
     * Compares the figures as they are now.
     *
     * @param  array{statement_date: string, currency: string, statement_balance: string, note: ?string}  $data
     */
    public function prepare(array $data): array
    {
        $currency = CurrencyEnum::from($data['currency']);
        $bank = JournalEntryRepository::netDebit(fn ($accounts) => $accounts->where('code', '1000-'.$currency->value));
        $liabilities = JournalEntryRepository::netDebit(fn ($accounts) => $accounts->whereNotNull('account_id')->where('currency', $currency))->negated();
        $adjustments = JournalEntryRepository::netDebit(fn ($accounts) => $accounts->where('type', LedgerAccountTypeEnum::Expense)->where('currency', $currency));
        $unposted = BankTransactionRepository::query()
            ->where('currency', $currency)
            ->whereIn('status', [DepositStatusEnum::ReceivedUnmatched, DepositStatusEnum::UnderReview])
            ->get()
            ->reduce(fn (BigDecimal $sum, $transaction): BigDecimal => $sum->plus((string) $transaction->amount), BigDecimal::zero()->toScale(4));

        $reconciliation = ReconciliationRepository::create([
            ...$data,
            'ledger_bank_balance' => (string) $bank,
            'customer_liabilities' => (string) $liabilities,
            'adjustments' => (string) $adjustments,
            'unposted' => (string) $unposted,
            'difference' => (string) BigDecimal::of($data['statement_balance'])->minus($bank)->minus($unposted),
            'prepared_by' => auth('admin')->id(),
        ]);

        AuditLogRepository::record('reconciliation.prepared', $reconciliation);

        return $this->result('success', __('Reconciliation saved'));
    }

    public function approve(int $id): array
    {
        /** @var Reconciliation $reconciliation */
        $reconciliation = ReconciliationRepository::findOrFail($id);

        if ($reconciliation->approved_at) {
            return $this->result('error', __('This reconciliation is already approved.'));
        }

        if ($reconciliation->prepared_by === (int) auth('admin')->id()) {
            return $this->result('error', __('Another person must approve this: you prepared it.'));
        }

        if (! BigDecimal::of((string) $reconciliation->difference)->isZero() && ! $reconciliation->note) {
            return $this->result('error', __('There is a difference and no explanation. Prepare it again with a note.'));
        }

        ReconciliationRepository::update($reconciliation, ['approved_by' => auth('admin')->id(), 'approved_at' => now()]);
        AuditLogRepository::record('reconciliation.approved', $reconciliation);

        return $this->result('success', __('Reconciliation approved'));
    }

    /** The reconciliations as CSV, newest first. */
    public function csv(): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Date', 'Currency', 'Statement balance', 'Ledger bank', 'Not posted', 'Difference', 'Customer balances', 'Adjustments', 'Note', 'Prepared by', 'Approved by'], escape: '');

        foreach (ReconciliationRepository::query()->with(['preparer', 'approver'])->latest('statement_date')->latest('id')->get() as $row) {
            // A leading =, +, - or @ would run as a formula in a spreadsheet.
            $note = preg_match('/^[=+\-@]/', (string) $row->note) === 1 ? "'".$row->note : (string) $row->note;

            fputcsv($handle, [$row->statement_date->toDateString(), $row->currency->value, $row->statement_balance, $row->ledger_bank_balance, $row->unposted, $row->difference, $row->customer_liabilities, $row->adjustments, $note, $row->preparer?->name, $row->approver?->name], escape: '');
        }

        rewind($handle);

        return (string) stream_get_contents($handle);
    }

    /**
     * @return array{type: string, flashType: string, message: string, route: string}
     */
    private function result(string $type, string $message): array
    {
        return ['type' => $type, 'flashType' => $type, 'message' => $message, 'route' => $type === 'success' ? route('admin.reconciliation.index') : ''];
    }
}
