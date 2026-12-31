<?php

use App\Enums\EntryDirectionEnum;
use App\Enums\JournalTypeEnum;
use App\Models\Account;
use App\Models\Admin;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerRequest;
use App\Repositories\LedgerAccountRepository;
use App\Services\Ledger\LedgerException;
use App\Services\Ledger\LedgerService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The double-entry ledger (Phase 08) and Admin → Customers → Accounts.
 */
function ledger(): LedgerService
{
    return app(LedgerService::class);
}

function financeAdmin(): Admin
{
    return adminWithPermissions(['account.view', 'ledger.adjust', 'ledger.reverse', 'ledger.approve', 'ledger.reject', 'account-hold.hold', 'account-hold.release']);
}

function credit(Account $account, string $amount, ?string $key = null): JournalEntry
{
    return ledger()->adjust($account, EntryDirectionEnum::Credit, $amount, 'Opening figure', $key ?? (string) Str::uuid(), financeAdmin()->id);
}

/** @return array{balance: string, held: string, available: string} */
function money(Account $account): array
{
    return array_map(fn ($value): string => (string) $value->toScale(2), ledger()->balances($account));
}

it('keeps every journal balanced and adds balances up from the lines', function (): void {
    $account = Account::factory()->create();
    credit($account, '0.10');
    credit($account, '0.20');
    ledger()->adjust($account, EntryDirectionEnum::Debit, '0.05', 'Fee', (string) Str::uuid(), financeAdmin()->id);

    expect(money($account)['balance'])->toBe('0.25')
        ->and((float) JournalLine::query()->where('direction', 'debit')->sum('amount'))->toEqual((float) JournalLine::query()->where('direction', 'credit')->sum('amount'));
});

it('refuses a journal that does not balance', function (): void {
    $account = Account::factory()->create();
    $post = fn (string $debit, string $credit) => ledger()->post(JournalTypeEnum::Deposit, 'Deposit', [
        ['ledger_account' => LedgerAccountRepository::bank($account->currency), 'direction' => EntryDirectionEnum::Debit, 'amount' => $debit],
        ['ledger_account' => LedgerAccountRepository::forAccount($account), 'direction' => EntryDirectionEnum::Credit, 'amount' => $credit],
    ], (string) Str::uuid(), financeAdmin()->id);

    expect(fn () => $post('10.00', '9.99'))->toThrow(LedgerException::class)
        ->and(fn () => $post('0', '0'))->toThrow(LedgerException::class)
        ->and(fn () => $post('1.005', '1.005'))->toThrow(LedgerException::class)
        ->and(JournalEntry::query()->count())->toBe(0);
});

it('posts the same source only once', function (): void {
    $account = Account::factory()->create();

    expect(credit($account, '50', 'same-key')->id)->toBe(credit($account, '50', 'same-key')->id)
        ->and(money($account)['balance'])->toBe('50.00');
});

it('never lets a posted journal or line be changed or deleted', function (): void {
    $entry = credit(Account::factory()->create(), '5');
    $line = $entry->lines()->first();

    expect(fn () => $entry->update(['description' => 'Other']))->toThrow(LogicException::class)
        ->and(fn () => $line->delete())->toThrow(LogicException::class)
        ->and(fn () => DB::table('journal_lines')->where('id', $line->id)->update(['amount' => 500]))->toThrow(QueryException::class)
        ->and(fn () => DB::table('journal_entries')->where('id', $entry->id)->delete())->toThrow(QueryException::class);
});

it('reverses a journal once, back to the earlier balance', function (): void {
    $account = Account::factory()->create();
    credit($account, '100');
    $second = credit($account, '40');

    $reversal = ledger()->reverse($second, 'Posted twice by mistake', financeAdmin()->id);

    expect(money($account)['balance'])->toBe('100.00')
        ->and($reversal->reverses_journal_entry_id)->toBe($second->id)
        ->and(fn () => ledger()->reverse($second->refresh(), 'Again', financeAdmin()->id))->toThrow(LedgerException::class)
        ->and(fn () => ledger()->reverse($reversal, 'Undo', financeAdmin()->id))->toThrow(LedgerException::class);
});

it('holds money from the available balance and protects it', function (): void {
    $account = Account::factory()->create();
    credit($account, '100');
    $this->actingAs($admin = financeAdmin(), 'admin');

    $this->postJson(route('admin.account-hold.hold', $account->id), ['amount' => '80', 'reason' => 'Under investigation'])->assertOk();
    expect(money($account))->toBe(['balance' => '100.00', 'held' => '80.00', 'available' => '20.00']);

    $debit = ['direction' => 'debit', 'amount' => '30', 'reason' => 'Fee', 'idempotency_key' => (string) Str::uuid()];
    $this->postJson(route('admin.ledger.adjust', $account->id), $debit)->assertOk();
    $this->actingAs(financeAdmin(), 'admin')->postJson(route('admin.ledger.approve', LedgerRequest::query()->value('id')))->assertJsonPath('message', 'Not enough money on the account.');
    $this->actingAs($admin, 'admin');
    $this->postJson(route('admin.account-hold.hold', $account->id), ['amount' => '21', 'reason' => 'More'])->assertJsonPath('message', 'The hold is larger than the available balance.');

    $this->postJson(route('admin.account-hold.release', $account->holds()->value('id')), ['reason' => 'Cleared'])->assertOk();
    $this->actingAs(financeAdmin(), 'admin')->postJson(route('admin.ledger.approve', LedgerRequest::query()->value('id')))->assertJsonPath('message', 'Adjustment posted');
    expect(money($account))->toBe(['balance' => '70.00', 'held' => '0.00', 'available' => '70.00']);

    $this->assertDatabaseHas('audit_logs', ['action' => 'account.hold_placed', 'admin_id' => $admin->id]);
    $this->assertDatabaseHas('audit_logs', ['action' => 'account.hold_released', 'reason' => 'Cleared']);
});

it('shows the accounts and a statement, and lets only finance post', function (): void {
    $account = Account::factory()->create();
    $entry = credit($account, '1234.50');

    $this->actingAs(adminWithPermissions(['account.view']), 'admin');
    $this->getJson(route('admin.account.index', ['draw' => 1]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonPath('data.0.balance', '1234.50');
    $this->get(route('admin.account.show', $account->id))->assertOk()->assertSee('1,234.50')->assertSee($entry->reference)->assertDontSee('Request adjustment');
    $this->postJson(route('admin.ledger.adjust', $account->id), ['direction' => 'credit', 'amount' => '1', 'reason' => 'x', 'idempotency_key' => (string) Str::uuid()])->assertForbidden();
    $this->postJson(route('admin.ledger.reverse', [$account->id, $entry->id]), ['reason' => 'x'])->assertForbidden();
});

it('changes a balance by adjustment or reversal only after a second person approves', function (): void {
    $account = Account::factory()->create();
    $this->actingAs($first = financeAdmin(), 'admin');
    $form = ['direction' => 'credit', 'amount' => '25', 'reason' => 'Correction', 'idempotency_key' => (string) Str::uuid()];

    $this->postJson(route('admin.ledger.adjust', $account->id), $form)->assertOk();
    $this->postJson(route('admin.ledger.adjust', $account->id), $form)->assertOk();
    $request = LedgerRequest::query()->sole();
    $this->postJson(route('admin.ledger.approve', $request->id))->assertJsonPath('message', 'Another person must approve this: you requested it.');
    $this->get(route('admin.account.show', $account->id))->assertSee('Waiting for another person');
    expect(money($account)['balance'])->toBe('0.00');

    $this->actingAs($second = financeAdmin(), 'admin');
    $this->get(route('admin.account.index'))->assertSee('Approve and post');
    $this->postJson(route('admin.ledger.approve', $request->id))->assertOk();
    $this->postJson(route('admin.ledger.approve', $request->id))->assertJsonPath('message', 'This request has already been decided.');
    $entry = JournalEntry::query()->sole();
    expect([$entry->posted_by, $entry->approved_by, money($account)['balance']])->toBe([$first->id, $second->id, '25.00']);

    $this->postJson(route('admin.ledger.reverse', [$account->id, $entry->id]), ['reason' => 'Wrong account'])->assertOk();
    $this->postJson(route('admin.ledger.reverse', [$account->id, $entry->id]), ['reason' => 'Again'])->assertJsonPath('message', 'A reversal is already waiting for approval.');
    $this->postJson(route('admin.ledger.reject', LedgerRequest::query()->latest('id')->value('id')), ['reason' => 'Not needed'])->assertOk();
    expect(money($account)['balance'])->toBe('25.00');

    $this->postJson(route('admin.ledger.reverse', [$account->id, $entry->id]), ['reason' => 'Wrong account'])->assertOk();
    $this->actingAs($first, 'admin')->postJson(route('admin.ledger.approve', LedgerRequest::query()->latest('id')->value('id')))->assertOk();
    expect(money($account)['balance'])->toBe('0.00');
});

it('will not reverse a journal through another account\'s page', function (): void {
    $entry = credit(Account::factory()->create(), '10');
    $other = Account::factory()->create();

    $this->actingAs(financeAdmin(), 'admin')->postJson(route('admin.ledger.reverse', [$other->id, $entry->id]), ['reason' => 'x'])->assertNotFound();
});
