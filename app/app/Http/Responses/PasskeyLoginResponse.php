<?php

namespace App\Http\Responses;

use App\Http\Resources\UserResource;
use App\Models\LoginAttempt;
use App\Repositories\AuditLogRepository;
use App\Repositories\LoginAttemptRepository;
use Illuminate\Http\JsonResponse;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;

/**
 * After a passkey login: recorded like a password login, and answered with the customer.
 */
class PasskeyLoginResponse implements PasskeyLoginResponseContract
{
    public function toResponse($request): JsonResponse
    {
        $user = $request->user('web');
        $user->forceFill(['last_login_at' => now()])->save();

        LoginAttemptRepository::record(LoginAttempt::GUARD_WEB, $user->email, LoginAttempt::SUCCESS, $request->ip(), $request->userAgent(), userId: $user->id);
        AuditLogRepository::recordUser('user.login', $user, meta: ['method' => 'passkey']);

        return new JsonResponse(['user' => (new UserResource($user))->resolve($request)]);
    }
}
