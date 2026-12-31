<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\DepositDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BankDetailsRequest;
use App\Http\Requests\Admin\BankTransactionRequest;
use App\Http\Requests\Admin\CorrectBankTransactionRequest;
use App\Http\Requests\Admin\MatchDepositRequest;
use App\Http\Requests\Admin\ReasonRequest;
use App\Services\Admin\DepositService;
use App\Services\Admin\LedgerRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

/**
 * Deposits: record a bank transaction, match, approve, reject, reverse, and the company's bank details.
 */
class DepositController extends Controller
{
    public function __construct(private readonly DepositService $depositService, private readonly LedgerRequestService $ledgerRequestService) {}

    public function index(DepositDataTable $dataTable): JsonResponse|View|BaseResponse
    {
        return $dataTable->render('admin.deposit.index', [
            'title' => 'Deposits',
            'declarations' => $this->depositService->waitingDeclarations(),
            'bank' => $this->depositService->bankDetails(),
        ]);
    }

    public function show(int $id): View
    {
        $transaction = $this->depositService->find($id);
        $reversalRequest = $this->ledgerRequestService->pending()->firstWhere('journal_entry_id', $transaction->journal_entry_id ?? 0);

        return view('admin.deposit.show', ['title' => 'Deposit', 'transaction' => $transaction, 'reversalRequest' => $reversalRequest, ...$this->depositService->review($transaction)]);
    }

    public function store(BankTransactionRequest $request): JsonResponse
    {
        return $this->respond($this->depositService->record($request->validated()));
    }

    public function correct(CorrectBankTransactionRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->depositService->correct($id, $request->validated()));
    }

    public function match(MatchDepositRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->depositService->match($id, $request->string('account_key')->trim()->toString(), $request->string('note')->toString()));
    }

    public function approve(int $id): JsonResponse
    {
        return $this->respond($this->depositService->approve($id));
    }

    public function reject(ReasonRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->depositService->reject($id, $request->string('reason')->toString()));
    }

    public function reverse(ReasonRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->ledgerRequestService->depositReversal($id, $request->string('reason')->toString()));
    }

    public function dismissDeclaration(ReasonRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->depositService->dismissDeclaration($id, $request->string('reason')->toString()));
    }

    public function bankDetails(BankDetailsRequest $request): JsonResponse
    {
        return $this->respond($this->depositService->updateBankDetails($request->validated()));
    }

    /** A customer's receipt. It is not proof of payment. */
    public function receipt(int $id): Response
    {
        $file = $this->depositService->receipt($id);

        return response($file['content'], 200, [
            'Content-Type' => $file['mime'],
            'Content-Disposition' => 'inline; filename="'.preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($file['name'])).'"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @param  array{type: string, flashType: string, message: string, route: string}  $result
     */
    private function respond(array $result): JsonResponse
    {
        return $this->responseReturn(type: $result['type'], flashType: $result['flashType'], res: $result['message'], route: $result['route'], delay: 800);
    }
}
