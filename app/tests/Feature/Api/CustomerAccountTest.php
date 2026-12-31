<?php

use App\Enums\DepositStatusEnum;
use App\Enums\EntryDirectionEnum;
use App\Mail\NoticeMail;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\Api\V1\AccountService;
use App\Services\CustomerNotifier;
use App\Services\Ledger\LedgerService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * The customer's read-only dashboard, history, statements, notifications and profile (Phase 10).
 */
beforeEach(function (): void {
    Mail::fake();
});

function posted(Account $account, string $amount, EntryDirectionEnum $direction = EntryDirectionEnum::Credit): JournalEntry
{
    return app(LedgerService::class)->adjust($account, $direction, $amount, 'Internal reason staff wrote', (string) Str::uuid(), adminWithPermissions([])->id);
}

it('shows balances from the ledger and counts only our own unapproved bank money as pending', function (): void {
    $account = Account::factory()->create(['account_number' => '1000001234']);
    posted($account, '100.00');
    posted($account, '30.00', EntryDirectionEnum::Debit);
    BankTransaction::factory()->create(['account_id' => $account->id, 'status' => DepositStatusEnum::UnderReview, 'amount' => '25.00']);
    BankTransaction::factory()->create(['account_id' => $account->id, 'status' => DepositStatusEnum::Rejected, 'amount' => '999.00']);
    posted(Account::factory()->create(), '500.00');

    $this->actingAs($account->user)->getJson(route('api.v1.account.overview'))->assertOk()
        ->assertJsonPath('data.account.masked_number', '•••• 1234')
        ->assertJsonPath('data.balances', ['available' => '70.00', 'held' => '0.00', 'pending' => '25.00', 'balance' => '70.00'])
        ->assertJsonCount(2, 'data.recent_activity')
        ->assertDontSee('1000001234')
        ->assertDontSee('Internal reason staff wrote');
});

it('gives a customer without an account an empty dashboard and no statement', function (): void {
    $this->actingAs(User::factory()->create());

    $this->getJson(route('api.v1.account.overview'))->assertOk()->assertJsonPath('data.account', null);
    $this->getJson(route('api.v1.transactions.index'))->assertOk()->assertJsonPath('data.total', 0);
    $this->getJson(route('api.v1.statements.show', ['from' => '2026-01-01', 'to' => '2026-01-31']))->assertNotFound();
});

it('filters the history by type and by day in the customer’s time zone, and marks reversed entries', function (): void {
    $account = Account::factory()->create();
    $this->travelTo('2026-03-31 20:00:00');
    $first = posted($account, '10.00');
    $this->travelTo('2026-04-02 09:00:00');
    app(LedgerService::class)->reverse($first, 'Typed twice', adminWithPermissions([])->id);
    $this->actingAs($account->user);
    $history = fn (array $filters) => $this->getJson(route('api.v1.transactions.index', $filters))->assertOk();

    $history([])->assertJsonPath('data.total', 2)->assertJsonPath('data.transactions.1.status', 'reversed')->assertJsonPath('data.transactions.0.status', 'confirmed');
    $history(['type' => 'reversal'])->assertJsonPath('data.total', 1);
    // 20:00 UTC on 31 March is already 1 April in Dhaka.
    $history(['from' => '2026-04-01', 'to' => '2026-04-01', 'timezone' => 'Asia/Dhaka'])->assertJsonPath('data.total', 1);
    $history(['from' => '2026-04-01', 'to' => '2026-04-01'])->assertJsonPath('data.total', 0);
    $this->getJson(route('api.v1.transactions.index', ['from' => '2026-04-02', 'to' => '2026-04-01']))->assertJsonValidationErrors('to');
});

it('pages the history', function (): void {
    $account = Account::factory()->create();
    foreach (range(1, 16) as $number) {
        posted($account, '1.00');
    }

    $this->actingAs($account->user)->getJson(route('api.v1.transactions.index', ['page' => 2]))
        ->assertJsonPath('data.last_page', 2)->assertJsonCount(1, 'data.transactions');
});

it('draws a statement with opening balance, entries and closing balance', function (): void {
    $account = Account::factory()->create();
    $this->travelTo('2026-01-15 12:00:00');
    posted($account, '100.00');
    $this->travelTo('2026-02-10 12:00:00');
    posted($account, '40.00');
    posted($account, '15.00', EntryDirectionEnum::Debit);
    $this->travelTo('2026-03-05 12:00:00');
    posted($account, '1.00');

    $data = app(AccountService::class)->statementData($account, ['from' => '2026-02-01', 'to' => '2026-02-28']);
    expect($data['opening'])->toBe('100.00')->and($data['closing'])->toBe('125.00')
        ->and(array_column($data['rows'], 'balance'))->toBe(['140.00', '125.00']);

    $response = $this->actingAs($account->user)->get(route('api.v1.statements.show', ['from' => '2026-02-01', 'to' => '2026-02-28']))
        ->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF')
        ->and(AuditLog::query()->where('action', 'statement.downloaded')->exists())->toBeTrue();

    $this->getJson(route('api.v1.statements.show', ['from' => '2024-01-01', 'to' => '2026-01-01']))->assertJsonValidationErrors('to');
});

it('keeps each customer’s notifications to themselves', function (): void {
    [$customer, $other] = User::factory()->count(2)->create();
    CustomerNotifier::send($customer, 'Mine', 'Body');
    CustomerNotifier::send($other, 'Theirs', 'Body', email: true);
    Mail::assertQueued(NoticeMail::class, fn (NoticeMail $mail): bool => $mail->hasTo($other->email));
    Mail::assertQueuedCount(1);

    $this->actingAs($customer)->getJson(route('api.v1.notifications.index'))->assertJsonPath('data.unread', 1)->assertDontSee('Theirs');
    $this->postJson(route('api.v1.notifications.read', $other->notifications()->sole()->id))->assertOk();
    expect($other->unreadNotifications()->count())->toBe(1);
    $this->postJson(route('api.v1.notifications.read-all'))->assertJsonPath('data.unread', 0);
});

it('saves contact details, audits what changed and tells the customer', function (): void {
    $user = User::factory()->create(['name' => 'Alex Example']);
    $details = ['phone' => '+41 79 000 00 00', 'line1' => 'Main Street 1', 'city' => 'Zurich', 'postal_code' => '8000', 'country' => 'CH'];

    $this->actingAs($user)->putJson(route('api.v1.profile.update'), [...$details, 'name' => 'Someone Else'])->assertOk()->assertJsonPath('data.city', 'Zurich');
    $this->putJson(route('api.v1.profile.update'), $details)->assertOk();

    expect($user->refresh()->name)->toBe('Alex Example')
        ->and($user->address['line1'])->toBe('Main Street 1')
        ->and(AuditLog::query()->where('action', 'user.contact_details_updated')->count())->toBe(1);
    Mail::assertQueuedCount(1);
});

it('changes the password only with the current one', function (): void {
    $user = User::factory()->create(['password' => 'Old-Passw0rd!']);
    $new = ['password' => 'New-Passw0rd!', 'password_confirmation' => 'New-Passw0rd!'];
    $this->actingAs($user);

    $this->putJson(route('api.v1.profile.password'), ['current_password' => 'wrong', ...$new])->assertJsonValidationErrors('current_password');
    $this->putJson(route('api.v1.profile.password'), ['current_password' => 'Old-Passw0rd!', ...$new])->assertOk();

    expect(Hash::check('New-Passw0rd!', $user->refresh()->password))->toBeTrue();
    Mail::assertQueued(NoticeMail::class);
});

it('needs a login', function (string $route): void {
    $this->getJson(route($route))->assertUnauthorized();
})->with(['api.v1.account.overview', 'api.v1.transactions.index', 'api.v1.statements.show', 'api.v1.notifications.index', 'api.v1.profile.show']);

it('gives customers no way to move money or edit posted records', function (): void {
    $writes = collect(Route::getRoutes())
        ->filter(fn ($route): bool => str_starts_with($route->uri(), 'api/') && array_diff($route->methods(), ['GET', 'HEAD', 'OPTIONS']) !== []);

    expect($writes->filter(fn ($route): bool => (bool) preg_match('/withdraw|transfer|payment|payout|balance|ledger|journal|transaction|statement|account/i', $route->uri()))->map->uri()->all())->toBe([])
        // The one money-related write only records what a customer says they paid (see DepositTest).
        ->and($writes->filter(fn ($route): bool => str_contains($route->uri(), 'deposit'))->map->getName()->values()->all())->toBe(['api.v1.deposits.store']);
});
