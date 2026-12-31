<?php

use App\Mail\PasskeyChangedMail;
use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use ParagonIE\ConstantTime\Base64UrlSafe;

/**
 * Passkeys end to end (Phase 05): add, log in, rename and remove, with a software
 * authenticator standing in for the device's fingerprint reader.
 */
beforeEach(function (): void {
    config(['passkeys.relying_party_id' => 'bank.test', 'passkeys.allowed_origins' => ['https://bank.test'], 'passkeys.throttle' => null]);
    Mail::fake();
});

function b64(string $bytes): string
{
    return Base64UrlSafe::encodeUnpadded($bytes);
}

function clientData(string $type, string $challenge): string
{
    return json_encode(['type' => $type, 'challenge' => $challenge, 'origin' => 'https://bank.test', 'crossOrigin' => false]);
}

/** A new key and the credential a browser would send when registering it. */
function newDevice(array $options): array
{
    $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    $point = openssl_pkey_get_details($key)['ec'];
    $id = random_bytes(32);
    $cose = "\xa5\x01\x02\x03\x26\x20\x01\x21\x58\x20".str_pad($point['x'], 32, "\0", STR_PAD_LEFT)."\x22\x58\x20".str_pad($point['y'], 32, "\0", STR_PAD_LEFT);
    $authData = hash('sha256', 'bank.test', true)."\x45".pack('N', 0).str_repeat("\0", 16).pack('n', 32).$id.$cose;
    $attestation = "\xa3\x63fmt\x64none\x67attStmt\xa0\x68authData\x58".chr(strlen($authData)).$authData;

    return ['key' => $key, 'id' => $id, 'userHandle' => $options['user']['id'], 'credential' => [
        'id' => b64($id), 'rawId' => b64($id), 'type' => 'public-key',
        'response' => ['clientDataJSON' => b64(clientData('webauthn.create', $options['challenge'])), 'attestationObject' => b64($attestation)],
    ]];
}

/** The signed answer a browser would send when logging in. */
function assertion(array $device, string $challenge): array
{
    $authData = hash('sha256', 'bank.test', true)."\x05".pack('N', 1);
    $clientData = clientData('webauthn.get', $challenge);
    openssl_sign($authData.hash('sha256', $clientData, true), $signature, $device['key'], OPENSSL_ALGO_SHA256);

    return ['id' => b64($device['id']), 'rawId' => b64($device['id']), 'type' => 'public-key', 'response' => [
        'clientDataJSON' => b64($clientData), 'authenticatorData' => b64($authData), 'signature' => b64($signature), 'userHandle' => $device['userHandle'],
    ]];
}

it('asks for the password before a passkey is added or removed', function (): void {
    $this->actingAs(User::factory()->create(['password' => 'Secret-Pass-123']))->withHeader('Origin', config('app.url'));

    $this->getJson('/user/passkeys/options')->assertStatus(423);
    $this->postJson('/api/v1/auth/confirm-password', ['password' => 'wrong'])->assertJsonValidationErrors('password');
    $this->postJson('/api/v1/auth/confirm-password', ['password' => 'Secret-Pass-123'])->assertOk();
    $this->getJson('/user/passkeys/options')->assertOk();
});

it('adds a passkey, logs in with it, and refuses it after removal', function (): void {
    $user = User::factory()->create(['password' => 'Secret-Pass-123']);
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    $device = newDevice($this->getJson('/user/passkeys/options')->assertOk()->json('options'));
    $this->postJson('/user/passkeys', ['name' => 'My phone', 'credential' => $device['credential']])->assertOk();
    Mail::assertQueued(PasskeyChangedMail::class, fn (PasskeyChangedMail $mail): bool => $mail->added && $mail->hasTo($user->email));

    $id = $this->getJson('/api/v1/auth/passkeys')->assertOk()->assertJsonPath('data.0.name', 'My phone')->json('data.0.id');
    $this->patchJson('/api/v1/auth/passkeys/'.$id, ['name' => 'Old phone'])->assertOk()->assertJsonPath('data.0.name', 'Old phone');

    $login = function () use ($device) {
        auth()->guard('web')->logout();
        auth()->forgetGuards();
        $challenge = $this->getJson('/passkeys/login/options')->assertOk()->json('options.challenge');

        return $this->postJson('/passkeys/login', ['credential' => assertion($device, $challenge), 'remember' => true]);
    };

    $login()->assertOk()->assertJsonPath('user.email', $user->email)->assertCookieMissing(auth()->guard('web')->getRecallerName());
    $this->assertAuthenticatedAs($user, 'web');
    expect(LoginAttempt::query()->where('user_id', $user->id)->where('outcome', LoginAttempt::SUCCESS)->exists())->toBeTrue()
        ->and($user->refresh()->last_login_at)->not->toBeNull();

    $this->withSession(['auth.password_confirmed_at' => time()])->deleteJson('/user/passkeys/'.$id)->assertOk();
    Mail::assertQueued(PasskeyChangedMail::class, fn (PasskeyChangedMail $mail): bool => ! $mail->added);

    $login()->assertUnprocessable();
    $this->assertGuest('web');
});

it('does not let a customer touch another customer\'s passkey', function (): void {
    $owner = User::factory()->create();
    $passkey = $owner->passkeys()->create(['name' => 'Theirs', 'credential_id' => 'abc', 'credential' => []]);
    $this->actingAs(User::factory()->create())->withSession(['auth.password_confirmed_at' => time()]);

    $this->patchJson('/api/v1/auth/passkeys/'.$passkey->id, ['name' => 'Mine'])->assertNotFound();
    $this->deleteJson('/user/passkeys/'.$passkey->id)->assertForbidden();
    expect($passkey->refresh()->name)->toBe('Theirs');
});
