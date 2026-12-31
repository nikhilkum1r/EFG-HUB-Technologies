<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\AgreementPaperUpdateRequest;
use App\Services\Admin\Cms\AgreementPaperService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * The texts on the signed agreement paper (PDF) and in the "application received" email.
 */
class AgreementPaperController extends Controller
{
    public function __construct(private readonly AgreementPaperService $agreementPaperService) {}

    public function index(): View
    {
        return view('admin.cms.agreement-paper.index', array_merge(
            ['title' => 'Agreement Paper'],
            $this->agreementPaperService->viewData(),
        ));
    }

    public function update(AgreementPaperUpdateRequest $request): JsonResponse
    {
        $this->agreementPaperService->update($request->validated());

        return $this->responseReturn(
            type: 'saved',
            flashType: 'success',
            res: 'Agreement paper saved successfully.',
            route: route('admin.agreement-paper.index'),
            data: null,
            delay: 800
        );
    }
}
