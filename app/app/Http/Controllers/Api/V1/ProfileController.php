<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\Account\ChangePasswordRequest;
use App\Http\Requests\Api\Account\UpdateProfileRequest;
use App\Services\Api\V1\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contact details and password of the signed-in customer.
 */
class ProfileController extends ApiController
{
    public function __construct(private readonly ProfileService $profileService) {}

    public function show(Request $request): JsonResponse
    {
        return $this->respondOk($this->profileService->show($request->user()));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $this->profileService->update($request->user(), $request->validated());

        return $this->respondOk($this->profileService->show($request->user()), __('Your details are saved.'));
    }

    public function password(ChangePasswordRequest $request): JsonResponse
    {
        $this->profileService->changePassword($request);

        return $this->respondOk(message: __('Your password is changed.'));
    }
}
