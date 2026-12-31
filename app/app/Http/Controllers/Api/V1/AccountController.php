<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\Account\StatementRequest;
use App\Http\Requests\Api\Account\TransactionsRequest;
use App\Services\Api\V1\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The customer's dashboard, history and statements (docs/api/account.md). Read only.
 */
class AccountController extends ApiController
{
    public function __construct(private readonly AccountService $accountService) {}

    public function overview(Request $request): JsonResponse
    {
        return $this->respondOk($this->accountService->overview($request->user()));
    }

    public function transactions(TransactionsRequest $request): JsonResponse
    {
        return $this->respondOk($this->accountService->transactions($request->user(), $request->validated()));
    }

    public function statement(StatementRequest $request): Response
    {
        $file = $this->accountService->statement($request->user(), $request->validated());

        return response($file['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$file['name'].'"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
