<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReasonRequest;
use App\Services\Admin\ApplicationReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * One KYC document of a submitted application: view it, accept it or reject it.
 */
class KycDocumentController extends Controller
{
    public function __construct(private readonly ApplicationReviewService $applicationReviewService) {}

    public function show(int $id): Response
    {
        $file = $this->applicationReviewService->documentFile($id);

        return response($file['content'], 200, [
            'Content-Type' => $file['mime'],
            'Content-Disposition' => 'inline; filename="'.preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($file['name'])).'"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve(int $id): JsonResponse
    {
        return $this->respond($this->applicationReviewService->acceptDocument($id));
    }

    public function reject(ReasonRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->applicationReviewService->rejectDocument($id, $request->string('reason')->toString()));
    }

    /**
     * @param  array{type: string, flashType: string, message: string, route: string}  $result
     */
    private function respond(array $result): JsonResponse
    {
        return $this->responseReturn(type: $result['type'], flashType: $result['flashType'], res: $result['message'], route: $result['route'], delay: 500);
    }
}
