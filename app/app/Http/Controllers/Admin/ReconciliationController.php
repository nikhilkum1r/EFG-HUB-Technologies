<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReconciliationRequest;
use App\Services\Admin\ReconciliationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Daily reconciliation of the bank statement with the ledger.
 */
class ReconciliationController extends Controller
{
    public function __construct(private readonly ReconciliationService $reconciliationService) {}

    public function index(): View
    {
        return view('admin.reconciliation.index', [
            'title' => 'Reconciliation',
            'reconciliations' => $this->reconciliationService->history(),
            'openItems' => $this->reconciliationService->openItems(),
        ]);
    }

    public function store(ReconciliationRequest $request): JsonResponse
    {
        return $this->respond($this->reconciliationService->prepare($request->validated() + ['note' => null]));
    }

    public function approve(int $id): JsonResponse
    {
        return $this->respond($this->reconciliationService->approve($id));
    }

    public function export(): Response
    {
        return response($this->reconciliationService->csv(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="reconciliation-'.now()->format('Y-m-d').'.csv"',
            'Cache-Control' => 'no-store, private',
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
