<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\ApplicationDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApplicationNoteRequest;
use App\Http\Requests\Admin\ApproveApplicationRequest;
use App\Http\Requests\Admin\AssignReviewerRequest;
use App\Http\Requests\Admin\ReasonRequest;
use App\Http\Requests\Admin\RequestInformationRequest;
use App\Services\Admin\ApplicationReviewService;
use App\Services\Api\V1\ApplicationService;
use App\Support\ApplicationSummary;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Account applications: the review queue, one application, and the decisions on it.
 */
class ApplicationController extends Controller
{
    public function __construct(private readonly ApplicationReviewService $applicationReviewService) {}

    public function index(ApplicationDataTable $dataTable): JsonResponse|View|Response
    {
        return $dataTable->render('admin.application.index', ['title' => 'Applications', 'reviewers' => $this->applicationReviewService->reviewers()]);
    }

    public function show(int $id): View
    {
        $application = $this->applicationReviewService->find($id);

        return view('admin.application.show', [
            'title' => 'Application '.$application->reference,
            'application' => $application,
            'sections' => ApplicationSummary::sections($application),
            'outstandingDocuments' => $this->applicationReviewService->outstandingDocuments($application),
            'reviewers' => $this->applicationReviewService->reviewers(),
        ]);
    }

    /** The signed PDF, as the customer downloads it. */
    public function signedCopy(int $id, ApplicationService $applicationService): Response
    {
        $application = $this->applicationReviewService->find($id);
        $file = $applicationService->signedCopy($application->user, $application->id);

        return response($file['content'], 200, [
            'Content-Type' => $file['mime'],
            'Content-Disposition' => 'attachment; filename="signed-application-'.$application->reference.'.pdf"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function assign(AssignReviewerRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->applicationReviewService->assign($id, $request->integer('admin_id')));
    }

    public function note(ApplicationNoteRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->applicationReviewService->note($id, $request->string('body')->toString()));
    }

    public function startReview(int $id): JsonResponse
    {
        return $this->respond($this->applicationReviewService->startReview($id));
    }

    public function hold(ReasonRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->applicationReviewService->hold($id, $request->string('reason')->toString()));
    }

    public function requestInfo(RequestInformationRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->applicationReviewService->requestInformation($id, $request->string('message')->toString(), (array) $request->input('steps')));
    }

    public function approve(ApproveApplicationRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->applicationReviewService->approve($id, $request->string('currency')->toString(), $request->string('reason')->toString()));
    }

    public function reject(ReasonRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->applicationReviewService->decline($id, $request->string('reason')->toString()));
    }

    /**
     * @param  array{type: string, flashType: string, message: string, route: string}  $result
     */
    private function respond(array $result): JsonResponse
    {
        return $this->responseReturn(type: $result['type'], flashType: $result['flashType'], res: $result['message'], route: $result['route'], delay: 800);
    }
}
