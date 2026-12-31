<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\Api\V1\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer's notification centre.
 */
class NotificationController extends ApiController
{
    public function __construct(private readonly NotificationService $notificationService) {}

    public function index(Request $request): JsonResponse
    {
        return $this->respondOk($this->notificationService->list($request->user()));
    }

    public function read(Request $request, ?string $id = null): JsonResponse
    {
        $this->notificationService->markRead($request->user(), $id);

        return $this->respondOk($this->notificationService->list($request->user()));
    }
}
