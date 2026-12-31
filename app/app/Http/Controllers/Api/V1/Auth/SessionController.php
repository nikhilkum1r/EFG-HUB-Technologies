<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\V1\ApiController;
use App\Services\Api\V1\Auth\SessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer's active sessions (docs/api/auth.md).
 */
class SessionController extends ApiController
{
    public function __construct(private readonly SessionService $sessionService) {}

    public function index(Request $request): JsonResponse
    {
        return $this->respondOk($this->sessionService->list($request));
    }

    public function destroy(Request $request, string $key): JsonResponse
    {
        $this->sessionService->end($request, $key);

        return $this->respondOk($this->sessionService->list($request), __('That session is logged out.'));
    }

    public function destroyOthers(Request $request): JsonResponse
    {
        $this->sessionService->endOthers($request);

        return $this->respondOk($this->sessionService->list($request), __('All other sessions are logged out.'));
    }
}
