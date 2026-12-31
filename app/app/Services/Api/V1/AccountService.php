<?php

namespace App\Services\Api\V1;

use App\Enums\DepositStatusEnum;
use App\Enums\EntryDirectionEnum;
use App\Enums\JournalTypeEnum;
use App\Models\Account;
use App\Models\BankTransaction;
use App\Models\JournalLine;
use App\Models\User;
use App\Repositories\AccountRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\BankTransactionRepository;
use App\Repositories\BrandingSettingRepository;
use App\Repositories\JournalEntryRepository;
use App\Services\Ledger\LedgerService;
use Barryvdh\DomPDF\Facade\Pdf;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The customer's read-only view of their account (Phase 10). Balances and history come from
 * the ledger; nothing here moves money.
 */
class AccountService
{
    public function __construct(private readonly LedgerService $ledgerService) {}

    /**
     * @return array<string, mixed>
     */
    public function overview(User $user): array
    {
        $account = AccountRepository::forCustomer($user->id);

        if (! $account) {
            return ['account' => null, 'balances' => null, 'latest_deposits' => [], 'recent_activity' => []];
        }

        $balances = $this->ledgerService->balances($account);
        // Money on our bank statement, matched to this account and not yet approved. Never a customer's own claim.
        $pending = $this->pending($account)->reduce(fn (BigDecimal $sum, BankTransaction $transaction): BigDecimal => $sum->plus((string) $transaction->amount), BigDecimal::zero()->toScale(4));
        $recent = fn (?JournalTypeEnum $type): array => JournalEntryRepository::customerLines($account->id, type: $type)
            ->latest('journal_entry_id')->limit(5)->get()->map(fn (JournalLine $line): array => $this->row($line))->all();

        return [
            'account' => [
                'type_label' => $account->type->label(),
                'masked_number' => '•••• '.substr($account->account_number, -4),
                'currency' => $account->currency->value,
                'status_label' => $account->status->label(),
                'payment_reference' => $account->payment_reference,
                'opened_at' => $account->opened_at->toIso8601String(),
            ],
            'balances' => [
                'available' => $this->money($balances['available']),
                'held' => $this->money($balances['held']),
                'pending' => $this->money($pending),
                'balance' => $this->money($balances['balance']),
            ],
            'latest_deposits' => $recent(JournalTypeEnum::Deposit),
            'recent_activity' => $recent(null),
        ];
    }

    /**
     * Posted entries, newest first, and on the first page the money still waiting for approval.
     *
     * @param  array{type?: ?string, from?: ?string, to?: ?string, timezone?: ?string}  $filters
     * @return array<string, mixed>
     */
    public function transactions(User $user, array $filters): array
    {
        $account = AccountRepository::forCustomer($user->id);

        if (! $account) {
            return ['currency' => null, 'pending' => [], 'transactions' => [], 'page' => 1, 'last_page' => 1, 'total' => 0];
        }

        $zone = $filters['timezone'] ?? 'UTC';
        $from = empty($filters['from']) ? null : Carbon::parse($filters['from'], $zone)->startOfDay()->utc();
        $to = empty($filters['to']) ? null : Carbon::parse($filters['to'], $zone)->endOfDay()->utc();
        $type = JournalTypeEnum::tryFrom((string) ($filters['type'] ?? ''));
        $page = JournalEntryRepository::customerLines($account->id, $from, $to, $type)->latest('journal_entry_id')->latest('id')->paginate(15);

        // Pending money is a deposit that has no journal yet, so it has no posting date to filter by.
        $pending = $page->currentPage() === 1 && ! $from && ! $to && (! $type || $type === JournalTypeEnum::Deposit)
            ? $this->pending($account)->map(fn (BankTransaction $transaction): array => [
                'reference' => $transaction->bank_reference,
                'description' => __('Deposit waiting for approval'),
                'type' => JournalTypeEnum::Deposit->label(),
                'direction' => EntryDirectionEnum::Credit->value,
                'amount' => $this->money(BigDecimal::of((string) $transaction->amount)),
                'date' => $transaction->created_at?->toIso8601String(),
                'status' => 'pending',
            ])->all()
            : [];

        return [
            'currency' => $account->currency->value,
            'pending' => $pending,
            'transactions' => collect($page->items())->map(fn (JournalLine $line): array => $this->row($line))->all(),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ];
    }

    /**
     * A PDF of one period: opening balance, the entries with a running balance, closing balance.
     *
     * @param  array{from: string, to: string, timezone?: ?string}  $period
     * @return array{content: string, name: string}
     */
    public function statement(User $user, array $period): array
    {
        $account = AccountRepository::forCustomer($user->id) ?? throw new NotFoundHttpException;
        $data = $this->statementData($account, $period);

        AuditLogRepository::recordUser('statement.downloaded', $user, $account, ['from' => $period['from'], 'to' => $period['to']]);

        $content = Pdf::setOption(['enable_font_subsetting' => true])->loadView('pdf.statement', [
            ...$data,
            'account' => $account,
            'user' => $user,
            'siteName' => BrandingSettingRepository::config()['site_name'],
        ])->output();

        return ['content' => $content, 'name' => 'statement-'.$period['from'].'-to-'.$period['to'].'.pdf'];
    }

    /**
     * @param  array{from: string, to: string, timezone?: ?string}  $period
     * @return array{from: Carbon, to: Carbon, zone: string, opening: string, closing: string, rows: array<int, array<string, mixed>>}
     */
    public function statementData(Account $account, array $period): array
    {
        $zone = $period['timezone'] ?? 'UTC';
        $from = Carbon::parse($period['from'], $zone)->startOfDay();
        $to = Carbon::parse($period['to'], $zone)->endOfDay();
        $opening = JournalEntryRepository::balance($account->id, $from->copy()->utc());
        $balance = $opening;

        $rows = JournalEntryRepository::customerLines($account->id, $from->copy()->utc(), $to->copy()->utc())
            ->oldest('journal_entry_id')->oldest('id')->get()
            ->map(function (JournalLine $line) use (&$balance, $zone): array {
                $amount = BigDecimal::of((string) $line->amount);
                $credit = $line->direction === EntryDirectionEnum::Credit;
                $balance = $credit ? $balance->plus($amount) : $balance->minus($amount);

                return [
                    'date' => $line->entry->created_at?->copy()->setTimezone($zone)->format('d M Y'),
                    'reference' => $line->entry->reference,
                    'description' => $line->entry->description,
                    'in' => $credit ? $this->money($amount) : '',
                    'out' => $credit ? '' : $this->money($amount),
                    'balance' => $this->money($balance),
                ];
            })->all();

        return ['from' => $from, 'to' => $to, 'zone' => $zone, 'opening' => $this->money($opening), 'closing' => $this->money($balance), 'rows' => $rows];
    }

    /**
     * @return Collection<int, BankTransaction>
     */
    private function pending(Account $account)
    {
        return BankTransactionRepository::query()->where(['account_id' => $account->id, 'status' => DepositStatusEnum::UnderReview])->latest('id')->get();
    }

    /**
     * Nothing internal: no staff names and no reasons staff wrote.
     *
     * @return array<string, mixed>
     */
    private function row(JournalLine $line): array
    {
        return [
            'reference' => $line->entry->reference,
            'description' => $line->entry->description,
            'type' => $line->entry->type->label(),
            'direction' => $line->direction->value,
            'amount' => $this->money(BigDecimal::of((string) $line->amount)),
            'date' => $line->entry->created_at?->toIso8601String(),
            'status' => $line->entry->reversal ? 'reversed' : 'confirmed',
        ];
    }

    private function money(BigDecimal $amount): string
    {
        return number_format((float) (string) $amount, 2);
    }
}
