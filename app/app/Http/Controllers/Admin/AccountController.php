<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\AccountDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustmentRequest;
use App\Http\Requests\Admin\HoldRequest;
use App\Http\Requests\Admin\ReasonRequest;
use App\Services\Admin\AccountService;
use App\Services\Admin\LedgerRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Customer accounts: the list, one account's balances and statement, holds, adjustments and reversals.
 */
class AccountController extends Controller
{
    public function __construct(private readonly AccountService $accountService, private readonly LedgerRequestService $ledgerRequestService) {}

    public function index(AccountDataTable $dataTable): JsonResponse|View|Response
    {
        return $dataTable->render('admin.account.index', ['title' => 'Accounts', 'requests' => $this->ledgerRequestService->pending()]);
    }

    public function show(int $id): View
    {
        $data = $this->accountService->show($id);

        return view('admin.account.show', ['title' => 'Account '.$data['account']->account_number, ...$data]);
    }

    public function adjust(AdjustmentRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->ledgerRequestService->adjustment(
            $id,
            $request->string('direction')->toString(),
            $request->string('amount')->toString(),
            $request->string('reason')->toString(),
            $request->string('idempotency_key')->toString(),
            $request->input('external_reference'),
        ));
    }

    public function reverse(ReasonRequest $request, int $id, int $entryId): JsonResponse
    {
        return $this->respond($this->ledgerRequestService->reversal($id, $entryId, $request->string('reason')->toString()));
    }

    public function approve(int $id): JsonResponse
    {
        return $this->respond($this->ledgerRequestService->approve($id));
    }

    public function reject(ReasonRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->ledgerRequestService->reject($id, $request->string('reason')->toString()));
    }

    public function hold(HoldRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->accountService->placeHold($id, $request->string('amount')->toString(), $request->string('reason')->toString()));
    }

    public function release(ReasonRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->accountService->releaseHold($id, $request->string('reason')->toString()));
    }

    /**
     * @param  array{type: string, flashType: string, message: string, route: string}  $result
     */
    private function respond(array $result): JsonResponse
    {
        return $this->responseReturn(type: $result['type'], flashType: $result['flashType'], res: $result['message'], route: $result['route'], delay: 800);
    }
}
