<?php

use App\Enums\DepositStatusEnum;
use App\Mail\DepositStatusMail;
use App\Models\Account;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\BankTransaction;
use App\Models\DepositDeclaration;
use App\Models\JournalEntry;
use App\Models\LedgerRequest;
use App\Models\Reconciliation;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Deposits and reconciliation (Phase 09): nothing is credited without a recorded bank
 * transaction that a second person approved.
 */
beforeEach(function (): void {
    Mail::fake();
    Storage::fake('kyc');
});

function finance(): Admin
{
    return adminWithPermissions(['deposit.view', 'deposit.update', 'deposit.approve', 'deposit.reject', 'deposit.reverse', 'bank-transaction.create', 'bank-transaction.update', 'reconciliation.view', 'reconciliation.create', 'reconciliation.approve']);
}

function statementLine(Account $account, array $with = []): array
{
    return ['bank_reference' => 'BANK-1', 'amount' => '250.00', 'currency' => 'CHF', 'value_date' => now()->toDateString(), 'payer_name' => 'Alex Example', 'reference_text' => 'Invoice '.strtolower($account->payment_reference), ...$with];
}

function balanceOf(Account $account): string
{
    return (string) app(LedgerService::class)->balances($account)['balance']->toScale(2);
}

it('credits a matched deposit only after a second person approves it', function (): void {
    $account = Account::factory()->create();
    $first = finance();
    $this->actingAs($first, 'admin')->postJson(route('admin.bank-transaction.store'), statementLine($account))->assertOk();
    $transaction = BankTransaction::query()->sole();

    expect($transaction->status)->toBe(DepositStatusEnum::UnderReview)->and($transaction->account_id)->toBe($account->id)->and(balanceOf($account))->toBe('0.00');
    $this->postJson(route('admin.deposit.approve', $transaction->id))->assertJsonPath('message', 'Another person must approve this: you recorded or matched it.');
    $this->get(route('admin.deposit.show', $transaction->id))->assertOk()->assertSee('Waiting for another person');

    $second = finance();
    $this->actingAs($second, 'admin')->postJson(route('admin.deposit.approve', $transaction->id))->assertOk()->assertJsonPath('message', 'Deposit confirmed and posted');
    $this->postJson(route('admin.deposit.approve', $transaction->id))->assertJsonPath('message', 'This is not possible in the current status.');

    $entry = JournalEntry::query()->sole();
    expect(balanceOf($account))->toBe('250.00')
        ->and($entry->posted_by)->toBe($first->id)
        ->and($entry->approved_by)->toBe($second->id)
        ->and($entry->description)->toBe('Bank-verified deposit')
        ->and($account->user->notifications()->sole()->data['body'])->toBe('CHF 250.00 was verified against our bank statement and credited.');
    Mail::assertQueued(DepositStatusMail::class, fn (DepositStatusMail $mail): bool => ! $mail->reversed && $mail->hasTo($account->user->email));
});

it('never records the same bank transaction twice', function (): void {
    $account = Account::factory()->create();
    $this->actingAs(finance(), 'admin');

    $this->postJson(route('admin.bank-transaction.store'), statementLine($account))->assertOk();
    $this->postJson(route('admin.bank-transaction.store'), statementLine($account))->assertJsonValidationErrors(['bank_reference' => 'already recorded']);
    expect(BankTransaction::query()->count())->toBe(1);
});

it('leaves an unknown reference unmatched until staff match it, in the right currency', function (): void {
    $account = Account::factory()->create();
    $this->actingAs(finance(), 'admin');
    $this->postJson(route('admin.bank-transaction.store'), statementLine($account, ['reference_text' => 'no reference', 'currency' => 'EUR']))->assertOk();
    $transaction = BankTransaction::query()->sole();

    expect($transaction->status)->toBe(DepositStatusEnum::ReceivedUnmatched);
    $this->postJson(route('admin.bank-transaction.match', $transaction->id), ['account_key' => $account->account_number, 'note' => 'Payer phoned'])->assertJsonPath('message', 'The account is in CHF, the money in EUR.');
    $this->postJson(route('admin.deposit.reject', $transaction->id), ['reason' => 'Unknown payer'])->assertOk();
    expect($transaction->refresh()->status)->toBe(DepositStatusEnum::Rejected)->and(JournalEntry::query()->count())->toBe(0);
});

it('reopens a rejected transaction with corrected figures, for another person to approve', function (): void {
    $account = Account::factory()->create();
    $this->actingAs($first = finance(), 'admin')->postJson(route('admin.bank-transaction.store'), statementLine($account, ['amount' => '25.00']));
    $transaction = BankTransaction::query()->sole();
    $this->postJson(route('admin.deposit.reject', $transaction->id), ['reason' => 'Wrong amount typed']);
    $fixed = [...Arr::except(statementLine($account), 'bank_reference'), 'reason' => 'The statement says 250'];

    $second = finance();
    $this->actingAs($second, 'admin')->get(route('admin.deposit.show', $transaction->id))->assertSee('Reopen and correct');
    $this->postJson(route('admin.bank-transaction.correct', $transaction->id), $fixed)->assertOk();
    $this->postJson(route('admin.bank-transaction.correct', $transaction->id), $fixed)->assertJsonPath('message', 'This is not possible in the current status.');
    $transaction->refresh();
    expect([$transaction->status, $transaction->amount, $transaction->recorded_by, $transaction->reason])->toBe([DepositStatusEnum::UnderReview, '250.0000', $second->id, null]);
    $this->assertDatabaseHas('audit_logs', ['action' => 'bank-transaction.corrected', 'reason' => 'The statement says 250']);

    $this->postJson(route('admin.deposit.approve', $transaction->id))->assertJsonPath('type', 'error');
    $this->actingAs($first, 'admin')->postJson(route('admin.deposit.approve', $transaction->id))->assertOk();
    expect(balanceOf($account))->toBe('250.00');
});

it('gives the approver the customer\'s note, a name warning, a confirmation and the history', function (): void {
    $account = Account::factory()->create();
    $account->user->update(['name' => 'Alex Example']);
    $account->application->update(['data' => []]);
    DepositDeclaration::query()->create(['user_id' => $account->user_id, 'account_id' => $account->id, 'amount' => '250', 'paid_on' => now(), 'status' => DepositStatusEnum::PendingBankConfirmation]);
    $this->actingAs($first = finance(), 'admin')->postJson(route('admin.bank-transaction.store'), statementLine($account, ['payer_name' => 'Mr EXAMPLE Alex']));
    $transaction = BankTransaction::query()->sole();

    $this->actingAs(finance(), 'admin')->get(route('admin.deposit.show', $transaction->id))
        ->assertSee('Amount matches')
        ->assertSee('data-confirm="Credit CHF 250.00', false)
        ->assertSeeInOrder(['History', 'Recorded', $first->name])
        ->assertDontSee("is not the account holder's name");

    $transaction->update(['payer_name' => 'Sam Example']);
    $this->get(route('admin.deposit.show', $transaction->id))->assertSee('The payer "Sam Example" is not');
});

it('lets staff dismiss a note whose money never arrived, without touching the balance', function (): void {
    $account = Account::factory()->create();
    $note = DepositDeclaration::query()->create(['user_id' => $account->user_id, 'account_id' => $account->id, 'amount' => '250', 'paid_on' => now(), 'status' => DepositStatusEnum::PendingBankConfirmation]);

    $this->actingAs(adminWithPermissions(['deposit.view']), 'admin')->postJson(route('admin.deposit.declaration.reject', $note->id), ['reason' => 'x'])->assertForbidden();
    $this->actingAs(finance(), 'admin')->get(route('admin.deposit.index'))->assertSee('Dismiss note');
    $this->postJson(route('admin.deposit.declaration.reject', $note->id), ['reason' => 'Never arrived'])->assertOk();
    $this->postJson(route('admin.deposit.declaration.reject', $note->id), ['reason' => 'Again'])->assertJsonPath('type', 'error');

    expect($note->refresh()->status)->toBe(DepositStatusEnum::Rejected)->and(balanceOf($account))->toBe('0.00');
    $this->assertDatabaseHas('audit_logs', ['action' => 'deposit.declaration_dismissed', 'reason' => 'Never arrived']);
    $this->actingAs($account->user, 'web')->getJson('/api/v1/deposits')->assertJsonPath('data.deposits.0.status_label', 'Rejected or not matched');
});

it('stops the person who matched it from approving', function (): void {
    $account = Account::factory()->create();
    $transaction = BankTransaction::factory()->create();
    $matcher = finance();

    $this->actingAs($matcher, 'admin')->postJson(route('admin.bank-transaction.match', $transaction->id), ['account_key' => $account->payment_reference, 'note' => 'Payer phoned'])->assertOk();
    $this->postJson(route('admin.deposit.approve', $transaction->id))->assertJsonPath('type', 'error');
    expect(balanceOf($account))->toBe('0.00');
});

it('reverses a deposit on its own page, not from the account statement', function (): void {
    $account = Account::factory()->create();
    $this->actingAs(finance(), 'admin')->postJson(route('admin.bank-transaction.store'), statementLine($account));
    $transaction = BankTransaction::query()->sole();
    $approver = finance();
    $approver->givePermissionTo('ledger.reverse', 'ledger.approve');
    $this->actingAs($approver, 'admin')->postJson(route('admin.deposit.approve', $transaction->id));

    $this->postJson(route('admin.ledger.reverse', [$account->id, $transaction->refresh()->journal_entry_id]), ['reason' => 'x'])->assertJsonPath('message', 'Reverse a deposit from the Deposits page.');
    $this->postJson(route('admin.deposit.reverse', $transaction->id), ['reason' => 'Returned by the bank'])->assertOk();
    $request = LedgerRequest::query()->sole();
    $this->postJson(route('admin.ledger.approve', $request->id))->assertJsonPath('message', 'Another person must approve this: you requested it.');
    $this->get(route('admin.deposit.show', $transaction->id))->assertSee('Waiting for another person');
    expect(balanceOf($account))->toBe('250.00');

    $other = finance();
    $other->givePermissionTo('ledger.approve');
    $this->actingAs($other, 'admin')->postJson(route('admin.ledger.approve', $request->id))->assertJsonPath('message', 'Reversal posted');

    expect(balanceOf($account))->toBe('0.00')->and($transaction->refresh()->status)->toBe(DepositStatusEnum::Reversed);
    Mail::assertQueued(DepositStatusMail::class, fn (DepositStatusMail $mail): bool => $mail->reversed);
});

it('keeps "I have paid" and its receipt as a note that changes no balance', function (): void {
    $account = Account::factory()->create();
    $this->actingAs($account->user, 'web')->withHeader('Origin', config('app.url'));

    $this->post('/api/v1/deposits', ['amount' => '250.00', 'paid_on' => now()->toDateString(), 'receipt' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
        ->assertCreated()->assertJsonPath('data.deposits.0.status', 'pending_bank_confirmation');
    expect(balanceOf($account))->toBe('0.00')->and(DepositDeclaration::query()->sole()->receipt->storage)->toBe('kyc');

    // When the money arrives and is approved, the note is closed and the bank-verified deposit takes its place.
    $this->actingAs(finance(), 'admin')->postJson(route('admin.bank-transaction.store'), statementLine($account));
    $this->actingAs(finance(), 'admin')->postJson(route('admin.deposit.approve', BankTransaction::query()->value('id')));

    $this->actingAs($account->user, 'web')->getJson('/api/v1/deposits')
        ->assertJsonCount(1, 'data.deposits')->assertJsonPath('data.deposits.0.status_label', 'Bank-verified deposit');
});

it('shows bank details only to a customer with an account, and lets finance change them', function (): void {
    $this->actingAs(finance(), 'admin')->postJson(route('admin.deposit.bank-details.update'), ['bank_beneficiary' => 'Test Ltd', 'bank_name' => 'Test Bank', 'bank_iban' => 'CH93 0076 2011 6238 5295 7', 'bank_bic' => 'TESTCHZZ'])->assertOk();
    expect(AuditLog::query()->where('action', 'deposit.bank_details_updated')->sole()->after['pay_to'])->toBe('CH93 0076 2011 6238 5295 7');
    $this->postJson(route('admin.deposit.bank-details.update'), ['bank_beneficiary' => 'Test Ltd', 'bank_name' => 'Test Bank', 'bank_iban' => 'CH93 0076 2011 6238 5295 8'])->assertJsonValidationErrors(['bank_iban' => 'not valid']);
    $this->getJson('/api/v1/settings/general')->assertJsonMissingPath('data.bank_iban');

    $account = Account::factory()->create();
    $this->actingAs($account->user, 'web')->getJson('/api/v1/deposits')->assertJsonPath('data.bank_details.bank_iban', 'CH93 0076 2011 6238 5295 7');
    auth()->forgetGuards();
    $this->actingAs(User::factory()->create(), 'web')->getJson('/api/v1/deposits')->assertJsonPath('data.bank_details', null);
});

it('reconciles the statement with the ledger and needs a second person', function (): void {
    $account = Account::factory()->create();
    $first = finance();
    $this->actingAs($first, 'admin')->postJson(route('admin.bank-transaction.store'), statementLine($account));
    $this->actingAs(finance(), 'admin')->postJson(route('admin.deposit.approve', BankTransaction::query()->value('id')));
    BankTransaction::factory()->create(['amount' => '40.00']);

    $this->actingAs($first, 'admin')->postJson(route('admin.reconciliation.store'), ['statement_date' => now()->toDateString(), 'currency' => 'CHF', 'statement_balance' => '300.00'])->assertOk();
    $row = Reconciliation::query()->sole();

    expect([$row->ledger_bank_balance, $row->customer_liabilities, $row->unposted, $row->difference])->toBe(['250.0000', '250.0000', '40.0000', '10.0000']);
    $this->postJson(route('admin.reconciliation.approve', $row->id))->assertJsonPath('message', 'Another person must approve this: you prepared it.');
    $this->actingAs(finance(), 'admin')->postJson(route('admin.reconciliation.approve', $row->id))->assertJsonPath('message', 'There is a difference and no explanation. Prepare it again with a note.');

    $this->postJson(route('admin.reconciliation.store'), ['statement_date' => now()->toDateString(), 'currency' => 'CHF', 'statement_balance' => '290.00'])->assertOk();
    $this->actingAs(finance(), 'admin')->postJson(route('admin.reconciliation.approve', Reconciliation::query()->max('id')))->assertJsonPath('message', 'Reconciliation approved');

    $this->get(route('admin.reconciliation.index'))->assertOk()->assertSee('Balanced')->assertSee('Difference 10.00');
    $this->get(route('admin.reconciliation.export.show'))->assertOk()->assertSee('290.0000', false);
});

it('lists deposits and keeps recording and approving to finance', function (): void {
    $transaction = BankTransaction::factory()->create();
    $this->actingAs(adminWithPermissions(['deposit.view']), 'admin');

    $this->get(route('admin.deposit.index'))->assertOk()->assertDontSee('Record transaction')->assertDontSee('Save bank details');
    $this->getJson(route('admin.deposit.index', ['draw' => 1]), ['X-Requested-With' => 'XMLHttpRequest'])->assertJsonPath('recordsFiltered', 1);
    $this->postJson(route('admin.deposit.approve', $transaction->id))->assertForbidden();
    $this->postJson(route('admin.bank-transaction.store'), [])->assertForbidden();
});
