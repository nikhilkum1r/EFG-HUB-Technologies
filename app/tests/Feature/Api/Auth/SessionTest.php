<?php

use App\Models\User;
use App\Repositories\SessionRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The customer's active sessions: list, end one, end the others (docs/api/auth.md).
 */
beforeEach(function (): void {
    config(['session.driver' => 'database']);
});

/** A stored login; without a guard key it stands for someone else's sign-in that shares the number. */
function storedSession(string $id, int $userId, ?string $guardKey = null, ?int $lastActivity = null): void
{
    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $userId,
        'ip_address' => '203.0.113.5',
        'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/140.0 Safari/537.36',
        'payload' => base64_encode(json_encode([$guardKey ?? Auth::guard('web')->getName() => $userId])),
        'last_activity' => $lastActivity ?? now()->timestamp,
    ]);
}

it('needs a signed-in customer', function (): void {
    $this->getJson('/api/v1/auth/sessions')->assertUnauthorized();
});

it('lists only the live customer sessions, without their ids', function (): void {
    $user = User::factory()->create();
    storedSession('laptop', $user->id);
    storedSession('admin-with-same-number', $user->id, 'login_admin_x');
    storedSession('expired', $user->id, lastActivity: now()->subDay()->timestamp);
    storedSession('someone-else', User::factory()->create()->id);

    $data = $this->actingAs($user)->getJson('/api/v1/auth/sessions')->assertOk()->assertDontSee('laptop')->json('data');

    expect($data)->toHaveCount(1)
        ->and($data[0]['device'])->toBe('Chrome on macOS')
        ->and($data[0]['id'])->toBe(hash('sha256', 'laptop'));
});

it('ends one session of the customer only', function (): void {
    $user = User::factory()->create();
    $other = User::factory()->create();
    storedSession('laptop', $user->id);
    storedSession('phone', $user->id);
    storedSession('theirs', $other->id);
    $this->actingAs($user);

    $this->deleteJson('/api/v1/auth/sessions/'.hash('sha256', 'theirs'))->assertNotFound();
    $this->deleteJson('/api/v1/auth/sessions/'.hash('sha256', 'phone'))->assertOk();

    expect(DB::table('sessions')->whereIn('id', ['laptop', 'theirs'])->count())->toBe(2)
        ->and(DB::table('sessions')->where('id', 'phone')->exists())->toBeFalse();
});

it('ends all other sessions, and a password reset ends only customer ones', function (): void {
    $user = User::factory()->create();
    storedSession('laptop', $user->id);
    storedSession('phone', $user->id);
    storedSession('admin-with-same-number', $user->id, 'login_admin_x');

    $this->actingAs($user)->deleteJson('/api/v1/auth/sessions')->assertOk()->assertJsonPath('data', []);
    expect(DB::table('sessions')->whereIn('id', ['laptop', 'phone'])->exists())->toBeFalse();

    storedSession('tablet', $user->id);
    UserRepository::endSessions($user->id);

    expect(DB::table('sessions')->where('id', 'tablet')->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'admin-with-same-number')->exists())->toBeTrue();
});

it('finds the session a real login stores', function (): void {
    $user = User::factory()->create(['password' => 'Secret-Pass-123']);

    $this->withHeaders(['Origin' => config('app.url'), 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Firefox/140.0'])
        ->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Secret-Pass-123'])
        ->assertOk();

    expect(SessionRepository::forCustomer($user->id))->toHaveCount(1);
});
