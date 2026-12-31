<?php

namespace App\Services\Api\V1\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Passkey;

/**
 * The customer's passkeys (Phase 05). Adding, removing and logging in with one is done by
 * laravel/passkeys (/user/passkeys, /passkeys/login); this lists and renames them.
 */
class PasskeyService
{
    /**
     * @return array<int, array{id: int, name: string, authenticator: ?string, created_at: ?string, last_used_at: ?string}>
     */
    public function list(User $user): array
    {
        return $user->passkeys()->latest('id')->get()->map(fn (Passkey $passkey): array => [
            'id' => $passkey->id,
            'name' => $passkey->name,
            'authenticator' => $passkey->authenticator,
            'created_at' => $passkey->created_at?->toIso8601String(),
            'last_used_at' => $passkey->last_used_at?->toIso8601String(),
        ])->all();
    }

    public function rename(User $user, int $id, string $name): void
    {
        $user->passkeys()->findOrFail($id)->update(['name' => $name]);
    }

    /** Required before a passkey is added or removed (the `password.confirm` middleware). */
    public function confirmPassword(Request $request): void
    {
        if (! Hash::check($request->string('password')->toString(), $request->user()->password)) {
            throw ValidationException::withMessages(['password' => [__('The password is wrong.')]]);
        }

        $request->session()->passwordConfirmed();
    }
}
