<?php

namespace App\Services\Admin\Cms;

use App\Repositories\GeneralSettingRepository;
use App\Repositories\PageRepository;
use App\Services\Api\V1\ApplicationService;
use App\Support\SafeHtml;

class AgreementPaperService
{
    /**
     * @return array{agreement: array<string, mixed>, agreementPageId: ?int}
     */
    public function viewData(): array
    {
        return [
            'agreement' => GeneralSettingRepository::agreement(),
            'agreementPageId' => PageRepository::findPublishedBySlug(ApplicationService::AGREEMENT_SLUG)?->id,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data): void
    {
        $data['agreement_pdf_text'] = SafeHtml::clean($data['agreement_pdf_text'] ?? null) ?: null;

        GeneralSettingRepository::updateAgreement($data);
    }
}
