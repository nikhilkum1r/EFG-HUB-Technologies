<?php

namespace App\Http\Resources;

use App\Models\AccountApplication;
use App\Models\ApplicationDocument;
use App\Support\ApplicationForm;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The customer's own application, answers included. Only ever returned to its owner.
 *
 * @mixin AccountApplication
 */
class AccountApplicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'editable' => $this->isEditable(),
            'editable_steps' => array_values(array_filter(ApplicationForm::dataSteps($this->type), fn (string $step): bool => $this->isEditable() && $this->resource->allowsStep($step))),
            'request_message' => $this->resource->requestMessage(),
            'steps' => ApplicationForm::steps($this->type),
            'current_step' => $this->current_step,
            'data' => (object) ($this->data ?? []),
            'documents' => $this->documents->map(fn (ApplicationDocument $document): array => [
                'id' => $document->id,
                'document_type' => $document->document_type->value,
                'label' => $document->document_type->label(),
                'status' => $document->status->value,
                'status_label' => $document->status->label(),
                'rejection_reason' => $document->status->needsReplacement() ? $document->rejection_reason : null,
                'name' => $document->media?->original_file,
                'size' => (int) $document->media?->size,
                'captured_live' => (bool) $document->captured_live,
                'mime' => $document->media?->variants['mime'] ?? null,
                'uploaded_at' => $document->created_at?->toIso8601String(),
            ])->values(),
            'required_documents' => array_map(fn ($type): array => ['type' => $type->value, 'label' => $type->label()], ApplicationForm::requiredDocuments($this->resource)),
            'missing' => $this->isEditable() ? ApplicationForm::missing($this->resource) : [],
            'account' => $this->resource->account ? [
                'account_number' => $this->resource->account->account_number,
                'payment_reference' => $this->resource->account->payment_reference,
                'type_label' => $this->resource->account->type->label(),
                'currency' => $this->resource->account->currency->value,
                'status' => $this->resource->account->status->value,
                'status_label' => $this->resource->account->status->label(),
                'opened_at' => $this->resource->account->opened_at->toIso8601String(),
            ] : null,
            'signature' => $this->signature ? [
                'signer_name' => $this->signature->signer_name,
                'signed_at' => $this->signature->signed_at->toIso8601String(),
                'agreement_version' => $this->signature->agreement_version,
                'has_pdf' => $this->signature->pdf_media_id !== null,
            ] : null,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
