<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\Application\UploadSelfieLinkRequest;
use App\Services\Api\V1\ApplicationService;
use Illuminate\Http\JsonResponse;

/**
 * The phone side of "take the selfie on your phone": opened from an emailed link, no login.
 * The one-time token is the only credential and only allows one selfie for one application.
 */
class SelfieLinkController extends ApiController
{
    public function __construct(private readonly ApplicationService $applicationService) {}

    public function show(string $token): JsonResponse
    {
        $this->applicationService->usableSelfieLink($token);

        return $this->respondOk(['valid' => true]);
    }

    public function store(UploadSelfieLinkRequest $request, string $token): JsonResponse
    {
        $this->applicationService->uploadSelfieThroughLink($token, $request->file('file'));

        return $this->respondOk(['saved' => true], __('Your selfie is saved. You can go back to your computer.'));
    }
}
