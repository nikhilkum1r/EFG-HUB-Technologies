<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\Deposit\DeclareDepositRequest;
use App\Services\Api\V1\DepositService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer's deposits (docs/api/deposits.md).
 */
class DepositController extends ApiController
{
    public function __construct(private readonly DepositService $depositService) {}

    public function index(Request $request): JsonResponse
    {
        return $this->respondOk($this->depositService->overview($request->user()));
    }

    public function store(DeclareDepositRequest $request): JsonResponse
    {
        $this->depositService->declare($request->user(), $request->safe()->only(['amount', 'paid_on']), $request->file('receipt'));

        return $this->respondCreated($this->depositService->overview($request->user()), __('Thank you. Your deposit appears on your account after we find it on our bank statement.'));
    }
}
