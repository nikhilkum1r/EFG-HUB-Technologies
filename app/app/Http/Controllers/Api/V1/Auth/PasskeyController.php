<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\V1\ApiController;
use App\Services\Api\V1\Auth\PasskeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer's passkeys and password confirmation (docs/api/auth.md).
 */
class PasskeyController extends ApiController
{
    public function __construct(private readonly PasskeyService $passkeyService) {}

    public function index(Request $request): JsonResponse
    {
        return $this->respondOk($this->passkeyService->list($request->user()));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $name = $request->validate(['name' => ['required', 'string', 'max:100']])['name'];
        $this->passkeyService->rename($request->user(), $id, $name);

        return $this->respondOk($this->passkeyService->list($request->user()), __('Passkey renamed.'));
    }

    public function confirmPassword(Request $request): JsonResponse
    {
        $request->validate(['password' => ['required', 'string']]);
        abort_unless($request->hasSession(), 400);
        $this->passkeyService->confirmPassword($request);

        return $this->respondOk(null);
    }
}
