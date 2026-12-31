<?php

use App\Enums\ApplicationStatusEnum;
use App\Enums\DocumentStatusEnum;
use App\Enums\PageStatusEnum;
use App\Mail\ApplicationSubmittedMail;
use App\Mail\SelfieLinkMail;
use App\Models\AccountApplication;
use App\Models\ApplicationDocument;
use App\Models\ApplicationSignature;
use App\Models\Media;
use App\Models\Page;
use App\Models\SelfieLink;
use App\Models\User;
use App\Repositories\KycFileRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * The customer's own application: steps, encrypted KYC files, sign and submit.
 */
beforeEach(function (): void {
    Storage::fake(KycFileRepository::DISK);
    Storage::fake('public');
    Mail::fake();
    Page::factory()->create(['slug' => 'account-agreement', 'title' => 'Account agreement', 'content' => '<p>Agreement text</p>', 'status' => PageStatusEnum::Published]);
});

/** Every document a private customer living in their country of nationality must upload, in the order the KYC step lists them. */
const INDIVIDUAL_DOCUMENTS = ['passport', 'national_id_front', 'national_id_back', 'proof_of_address', 'bank_statements', 'proof_of_income', 'selfie'];

function signaturePng(): string
{
    $image = imagecreatetruecolor(40, 20);
    ob_start();
    imagepng($image);

    return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
}

function uploadDocument(AccountApplication $application, string $type, ?UploadedFile $file = null, ?bool $capturedLive = null): TestResponse
{
    return test()->post("/api/v1/applications/{$application->id}/documents", [
        'document_type' => $type,
        'file' => $file ?? UploadedFile::fake()->image($type.'.jpg'),
        'captured_live' => $capturedLive ?? ($type === 'selfie' ? '1' : null),
    ], ['Accept' => 'application/json']);
}

function submitPayload(array $overrides = []): array
{
    return [
        'agreement_version' => Page::query()->where('slug', 'account-agreement')->sole()->updated_at->format('Y-m-d H:i:s'),
        'agreement_read' => true,
        'consent' => true,
        'signer_name' => 'Alex Example',
        'signature' => signaturePng(),
        ...$overrides,
    ];
}

it('returns no application before one is started, and starts one from the pre-check', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user, 'web');

    $this->getJson('/api/v1/applications/current')->assertOk()->assertJsonPath('data', null);

    $this->postJson('/api/v1/applications', ['account_type' => 'corporate', 'precheck' => [
        'country_of_incorporation' => 'DE', 'legal_form' => 'limited_company', 'held_by_company' => 'no', 'is_registered' => true,
    ]])->assertCreated()->assertJsonPath('data.type', 'corporate')->assertJsonPath('data.steps.0', 'company');

    $this->postJson('/api/v1/applications', ['account_type' => 'individual', 'precheck' => ['country_of_residence' => 'GB', 'nationality' => 'GB', 'is_adult' => true]])
        ->assertUnprocessable()->assertJsonValidationErrors(['account_type']);
});

it('saves a step, keeps only its own fields and moves on to the next step', function (): void {
    $application = AccountApplication::factory()->create();
    $this->actingAs($application->user, 'web');

    $this->putJson("/api/v1/applications/{$application->id}/steps/personal", [
        'full_name' => 'Alex Example', 'date_of_birth' => '1990-04-01', 'nationality' => 'GB', 'country_of_residence' => 'GB',
        'mobile' => '+44 20 0000 0000', 'occupation' => 'Engineer', 'is_admin' => true,
    ])->assertOk()->assertJsonPath('data.current_step', 'address');

    $application->refresh();
    expect($application->section('personal'))->toHaveKey('full_name', 'Alex Example')->not->toHaveKey('is_admin');
});

it('keeps the furthest step reached when an earlier step is edited again', function (): void {
    $application = AccountApplication::factory()->completed()->create();
    $this->actingAs($application->user, 'web');

    $this->putJson("/api/v1/applications/{$application->id}/steps/personal", [
        'full_name' => 'Alex Changed', 'date_of_birth' => '1990-04-01', 'nationality' => 'GB', 'country_of_residence' => 'GB',
        'mobile' => '+44 20 0000 0000', 'occupation' => 'Engineer',
    ])->assertOk()->assertJsonPath('data.current_step', 'review');

    expect($application->refresh()->section('personal'))->toHaveKey('full_name', 'Alex Changed');
});

it('validates each step', function (): void {
    $application = AccountApplication::factory()->create();
    $this->actingAs($application->user, 'web');

    $this->putJson("/api/v1/applications/{$application->id}/steps/personal", ['full_name' => '', 'date_of_birth' => now()->subYears(10)->toDateString()])
        ->assertUnprocessable()->assertJsonValidationErrors(['full_name', 'date_of_birth', 'nationality']);
    $this->putJson("/api/v1/applications/{$application->id}/steps/company", [])->assertNotFound();
});

it('keeps the answers encrypted in the database', function (): void {
    $application = AccountApplication::factory()->completed()->create();

    $raw = DB::table('account_applications')->where('id', $application->id)->value('data');

    expect($raw)->not->toContain('Alex Example')->not->toContain('X1234567');
});

it('stores KYC files encrypted on the private disk and serves them only to their owner', function (): void {
    $application = AccountApplication::factory()->create();
    $this->actingAs($application->user, 'web');

    uploadDocument($application, 'passport', UploadedFile::fake()->createWithContent('passport.jpg', 'RAW-ID-IMAGE'))->assertOk();

    $document = ApplicationDocument::query()->with('media')->sole();
    $stored = Storage::disk('kyc')->get($document->media->src);
    expect($document->media->storage)->toBe('kyc')
        ->and($stored)->not->toContain('RAW-ID-IMAGE')
        ->and(Storage::disk('public')->allFiles())->toBe([]);

    $this->get("/api/v1/applications/{$application->id}/documents/{$document->id}")
        ->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    expect($this->get("/api/v1/applications/{$application->id}/documents/{$document->id}")->getContent())->toBe('RAW-ID-IMAGE');

    $this->app['auth']->forgetGuards();
    $this->actingAs(User::factory()->create(), 'web')
        ->getJson("/api/v1/applications/{$application->id}/documents/{$document->id}")->assertNotFound();

    $this->app['auth']->forgetGuards();
    auth('web')->logout();
    $this->getJson("/api/v1/applications/{$application->id}/documents/{$document->id}")->assertUnauthorized();
});

it('replaces a document of the same type and refuses wrong file types', function (): void {
    $application = AccountApplication::factory()->create();
    $this->actingAs($application->user, 'web');

    uploadDocument($application, 'selfie')->assertOk();
    uploadDocument($application, 'selfie')->assertOk();
    expect(ApplicationDocument::query()->count())->toBe(1)
        ->and(Storage::disk('kyc')->allFiles())->toHaveCount(1);

    uploadDocument($application, 'selfie', UploadedFile::fake()->create('selfie.pdf', 10, 'application/pdf'))
        ->assertUnprocessable()->assertJsonValidationErrors(['file' => 'Please choose a JPG or PNG photo.']);
    uploadDocument($application, 'passport', UploadedFile::fake()->create('id.exe', 10, 'application/x-msdownload'))
        ->assertUnprocessable()->assertJsonValidationErrors(['file' => 'Please choose a JPG, PNG or PDF file.']);
    uploadDocument($application, 'company_registration')->assertUnprocessable()->assertJsonValidationErrors(['document_type']);
});

it('does not finish the documents step until the required files are uploaded', function (): void {
    $application = AccountApplication::factory()->create();
    $this->actingAs($application->user, 'web');
    $idDetails = [
        'passport_number' => 'P123', 'passport_issuing_country' => 'FR', 'passport_expiry_date' => now()->addYear()->toDateString(),
        'national_id_number' => 'N123', 'national_id_issuing_country' => 'FR', 'national_id_expiry_date' => now()->addYear()->toDateString(),
    ];

    $this->putJson("/api/v1/applications/{$application->id}/steps/documents", ['id_type' => 'passport', 'id_number' => 'P123'])
        ->assertUnprocessable()->assertJsonValidationErrors(['passport_number', 'national_id_number', 'national_id_expiry_date']);
    $this->putJson("/api/v1/applications/{$application->id}/steps/documents", $idDetails)
        ->assertUnprocessable()->assertJsonValidationErrors(['documents']);

    foreach (INDIVIDUAL_DOCUMENTS as $type) {
        uploadDocument($application, $type)->assertOk();
    }

    $this->putJson("/api/v1/applications/{$application->id}/steps/documents", $idDetails)->assertOk();
});

it('asks a private customer for passport and national ID, and a residence permit only when living abroad', function (): void {
    $application = AccountApplication::factory()->completed()->create();
    $this->actingAs($application->user, 'web');

    $this->getJson('/api/v1/applications/current')->assertOk()
        ->assertJsonPath('data.required_documents.*.type', INDIVIDUAL_DOCUMENTS);

    $this->putJson("/api/v1/applications/{$application->id}/steps/personal", [
        'full_name' => 'Alex Example', 'date_of_birth' => '1990-04-01', 'nationality' => 'IN', 'country_of_residence' => 'AE',
        'mobile' => '+971 50 000 0000', 'occupation' => 'Engineer',
    ])->assertOk()
        ->assertJsonPath('data.required_documents.*.type', ['passport', 'national_id_front', 'national_id_back', 'residence_permit', 'proof_of_address', 'bank_statements', 'proof_of_income', 'selfie']);

    foreach (INDIVIDUAL_DOCUMENTS as $type) {
        uploadDocument($application, $type)->assertOk();
    }

    $this->postJson("/api/v1/applications/{$application->id}/submit", submitPayload())
        ->assertUnprocessable()->assertJsonValidationErrors(['missing']);

    uploadDocument($application, 'residence_permit', UploadedFile::fake()->create('permit.pdf', 200, 'application/pdf'))->assertOk();

    $this->postJson("/api/v1/applications/{$application->id}/submit", submitPayload())->assertOk();
});

it('does not take the private-account documents on a corporate application', function (): void {
    $application = AccountApplication::factory()->corporate()->create();
    $this->actingAs($application->user, 'web');

    foreach (['passport', 'national_id_front', 'national_id_back', 'residence_permit', 'bank_statements', 'proof_of_income'] as $type) {
        uploadDocument($application, $type)->assertUnprocessable()->assertJsonValidationErrors(['document_type']);
    }
});

it('does not take the single representative ID on a private application', function (): void {
    $application = AccountApplication::factory()->create();
    $this->actingAs($application->user, 'web');

    foreach (['id_front', 'id_back'] as $type) {
        uploadDocument($application, $type)->assertUnprocessable()->assertJsonValidationErrors(['document_type']);
    }
});

it('signs and submits: reference, status history, evidence, signed PDF and email', function (): void {
    $application = AccountApplication::factory()->completed()->create();
    $this->actingAs($application->user, 'web');
    foreach (INDIVIDUAL_DOCUMENTS as $type) {
        uploadDocument($application, $type)->assertOk();
    }

    $this->getJson("/api/v1/applications/{$application->id}/agreement")->assertOk()->assertJsonPath('data.content', '<p>Agreement text</p>');

    $this->postJson("/api/v1/applications/{$application->id}/submit", submitPayload())
        ->assertOk()
        ->assertJsonPath('data.status', 'submitted')
        ->assertJsonPath('data.editable', false);

    $application->refresh();
    expect($application->status)->toBe(ApplicationStatusEnum::Submitted)
        ->and($application->reference)->toStartWith('APP-')
        ->and($application->statusHistories()->pluck('to_status')->map->value->all())->toBe(['submitted']);

    $signature = $application->signature;
    expect($signature->agreement_hash)->toBe(hash('sha256', '<p>Agreement text</p>'))
        ->and($signature->signer_name)->toBe('Alex Example')
        ->and($signature->ip_address)->not->toBeEmpty()
        ->and($signature->pdf_media_id)->not->toBeNull();

    $pdf = $this->get("/api/v1/applications/{$application->id}/signed-copy")->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($pdf->getContent())->toStartWith('%PDF');

    Mail::assertQueued(ApplicationSubmittedMail::class, function (ApplicationSubmittedMail $mail) use ($application): bool {
        return $mail->reference === $application->reference
            && $mail->documentLabels === [
                'Passport', 'National ID card — front', 'National ID card — back', 'Proof of address',
                'Bank statements (last 3–6 months)', 'Proof of income or source of funds', 'Selfie',
            ];
    });

    $this->putJson("/api/v1/applications/{$application->id}/steps/personal", [])->assertConflict();
    uploadDocument($application, 'selfie')->assertConflict();
});

it('names the company the representative signs for in the corporate signed copy', function (): void {
    $application = AccountApplication::factory()->corporate()->create([
        'reference' => 'APP-2026-000009',
        'data' => ['company' => ['company_name' => 'Demo Trading Ltd', 'registration_number' => 'CHE-123.456.789']],
    ]);
    $signature = new ApplicationSignature([
        'signer_name' => 'Robin Example', 'agreement_version' => '2026-12-05 09:00:00', 'agreement_hash' => str_repeat('a', 64),
        'agreement_text' => '<p>Agreement text</p>', 'consent_text' => 'I agree.', 'signed_at' => now(), 'ip_address' => '127.0.0.1', 'user_agent' => 'Test',
    ]);

    $html = view('pdf.signed-agreement', [
        'siteName' => 'Site', 'application' => $application, 'user' => $application->user, 'signature' => $signature,
        'agreementTitle' => 'Account agreement', 'signatureImage' => signaturePng(),
    ])->render();

    expect($html)->toContain('Robin Example, on behalf of Demo Trading Ltd')->toContain('CHE-123.456.789')
        ->toContain('Corporate Account Application')
        ->toContain('Company Information')
        ->toContain('Registered Business Address')
        ->toContain('Representatives and Beneficial Owners')
        ->toContain('Documents and Identity Verification')
        ->toContain('Declarations and Compliance')
        ->toContain('Application Review')
        ->toContain('Electronic Signature and Submission');
});

it('refuses to submit while a step or document is missing, or unsigned', function (): void {
    $application = AccountApplication::factory()->completed()->create();
    $this->actingAs($application->user, 'web');

    $this->postJson("/api/v1/applications/{$application->id}/submit", submitPayload())
        ->assertUnprocessable()->assertJsonValidationErrors(['missing']);

    foreach (INDIVIDUAL_DOCUMENTS as $type) {
        uploadDocument($application, $type)->assertOk();
    }

    $this->postJson("/api/v1/applications/{$application->id}/submit", submitPayload(['consent' => false, 'signature' => '']))
        ->assertUnprocessable()->assertJsonValidationErrors(['consent', 'signature']);
    $this->postJson("/api/v1/applications/{$application->id}/submit", submitPayload(['signature' => 'data:image/png;base64,bm90IGFuIGltYWdl']))
        ->assertUnprocessable()->assertJsonValidationErrors(['signature']);
    $this->postJson("/api/v1/applications/{$application->id}/submit", submitPayload(['agreement_version' => '2000-01-01 00:00:00']))
        ->assertUnprocessable()->assertJsonValidationErrors(['agreement_version']);

    expect($application->refresh()->status)->toBe(ApplicationStatusEnum::Draft);
});

it('never shows or changes another customer\'s application', function (): void {
    $application = AccountApplication::factory()->completed()->create();
    $this->actingAs(User::factory()->create(), 'web');

    $this->putJson("/api/v1/applications/{$application->id}/steps/personal", [])->assertNotFound();
    $this->postJson("/api/v1/applications/{$application->id}/submit", submitPayload())->assertNotFound();
    $this->getJson("/api/v1/applications/{$application->id}/signed-copy")->assertNotFound();
    $this->getJson('/api/v1/applications/current')->assertJsonPath('data', null);
});

it('allows only the moves the status rules list', function (): void {
    expect(ApplicationStatusEnum::Draft->canMoveTo(ApplicationStatusEnum::Submitted))->toBeTrue()
        ->and(ApplicationStatusEnum::Draft->canMoveTo(ApplicationStatusEnum::Approved))->toBeFalse()
        ->and(ApplicationStatusEnum::Declined->nextStatuses())->toBe([]);
});

it('only accepts a selfie that was taken live with the camera', function (): void {
    $application = AccountApplication::factory()->create();
    $this->actingAs($application->user, 'web');

    uploadDocument($application, 'selfie', null, false)
        ->assertUnprocessable()->assertJsonValidationErrors(['captured_live']);
    expect(ApplicationDocument::query()->count())->toBe(0);

    uploadDocument($application, 'selfie')->assertOk();
    expect(ApplicationDocument::query()->sole()->captured_live)->toBeTrue();

    uploadDocument($application, 'passport')->assertOk();
    expect(ApplicationDocument::query()->where('document_type', 'passport')->sole()->captured_live)->toBeFalse();
});

it('lets a customer take the selfie on a phone through a one-time emailed link', function (): void {
    Mail::fake();
    $application = AccountApplication::factory()->create();
    $this->actingAs($application->user, 'web');

    $this->postJson("/api/v1/applications/{$application->id}/selfie-link")->assertOk()->assertJsonPath('data.email', $application->user->email);

    $url = null;
    Mail::assertQueued(SelfieLinkMail::class, function (SelfieLinkMail $mail) use (&$url, $application): bool {
        $url = $mail->url;

        return $mail->hasTo($application->user->email);
    });
    $token = basename($url);
    expect(SelfieLink::query()->sole()->token_hash)->toBe(hash('sha256', $token));

    // The phone has no login: the token is the credential.
    auth('web')->logout();
    $this->getJson("/api/v1/selfie-links/{$token}")->assertOk();

    $photo = UploadedFile::fake()->image('selfie.jpg');
    $this->post("/api/v1/selfie-links/{$token}", ['file' => $photo], ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonValidationErrors(['captured_live']);

    $this->post("/api/v1/selfie-links/{$token}", ['file' => $photo, 'captured_live' => '1'], ['Accept' => 'application/json'])->assertOk();
    $document = ApplicationDocument::query()->sole();
    expect($document->document_type->value)->toBe('selfie')->and($document->captured_live)->toBeTrue();

    // One use only, and unknown tokens look the same as used ones.
    $this->getJson("/api/v1/selfie-links/{$token}")->assertStatus(410);
    $this->getJson('/api/v1/selfie-links/'.str_repeat('a', 40))->assertStatus(410);
});

it('refuses an expired selfie link and replaces an older link with a new one', function (): void {
    Mail::fake();
    $application = AccountApplication::factory()->create();
    $this->actingAs($application->user, 'web');

    $this->postJson("/api/v1/applications/{$application->id}/selfie-link")->assertOk();
    $first = SelfieLink::query()->sole();
    $this->postJson("/api/v1/applications/{$application->id}/selfie-link")->assertOk();
    expect(SelfieLink::query()->count())->toBe(1)->and(SelfieLink::query()->sole()->id)->not->toBe($first->id);

    $link = SelfieLink::query()->sole();
    $link->update(['expires_at' => now()->subMinute()]);
    $token = Str::random(40);
    $link->update(['token_hash' => hash('sha256', $token)]);
    $this->getJson("/api/v1/selfie-links/{$token}")->assertStatus(410);
});

it('accepts a PDF for documents other than the selfie', function (): void {
    $application = AccountApplication::factory()->create();
    $this->actingAs($application->user, 'web');

    uploadDocument($application, 'passport', UploadedFile::fake()->create('id.pdf', 500, 'application/pdf'))->assertOk();
    expect(ApplicationDocument::query()->sole()->media->variants['mime'])->toBe('application/pdf');
});

it('can bring an application sent with the older document list all the way to an open account', function (): void {
    $application = AccountApplication::factory()->completed()->submitted()->create(['status' => ApplicationStatusEnum::UnderReview]);
    // As saved before passport, national ID, bank statements and income became required.
    $application->update(['data' => [...$application->data, 'documents' => ['id_type' => 'national_id', 'id_number' => '5858', 'id_issuing_country' => 'GB', 'id_expiry_date' => now()->addYear()->toDateString()]]]);
    foreach (['id_front', 'id_back', 'selfie', 'proof_of_address'] as $type) {
        $media = Media::query()->create(['src' => 'documents/x.enc', 'path' => 'documents', 'type' => 'image', 'size' => 1, 'original_file' => $type.'.jpg', 'storage' => 'kyc']);
        $application->documents()->create(['media_id' => $media->id, 'document_type' => $type, 'status' => DocumentStatusEnum::Accepted]);
    }
    $admin = adminWithPermissions(['application.view', 'application.update', 'application.approve', 'application.request-info', 'kyc-document.view', 'kyc-document.approve']);
    $missing = ['passport', 'national_id_front', 'national_id_back', 'bank_statements', 'proof_of_income'];

    $this->actingAs($admin, 'admin')->get(route('admin.application.show', $application->id))->assertSee('Ask the customer for 5 documents')->assertSee('Please upload these documents');
    $this->postJson(route('admin.application.request-info', $application->id), ['message' => 'Please upload the missing files'])->assertJsonPath('status', true);

    $this->actingAs($application->user, 'web')->getJson('/api/v1/applications/current')->assertJsonPath('data.editable', true)
        ->assertJsonPath('data.missing', array_map(fn (string $type): string => 'document:'.$type, $missing));
    foreach ($missing as $type) {
        uploadDocument($application, $type)->assertOk();
    }
    $this->putJson("/api/v1/applications/{$application->id}/steps/documents", $application->factory()->completed()->make()->data['documents'])->assertOk();
    $this->postJson("/api/v1/applications/{$application->id}/submit", submitPayload())->assertOk();
    expect($application->refresh()->status)->toBe(ApplicationStatusEnum::Resubmitted);

    $this->actingAs($admin, 'admin')->postJson(route('admin.application.start-review', $application->id))->assertJsonPath('status', true);
    $application->documents()->where('status', DocumentStatusEnum::Pending)->get()
        ->each(fn (ApplicationDocument $document) => $this->postJson(route('admin.kyc-document.approve', $document->id))->assertJsonPath('status', true));
    $this->postJson(route('admin.application.approve', $application->id), ['currency' => 'CHF', 'reason' => 'All checks passed'])->assertJsonPath('status', true);

    expect($application->refresh()->account)->not->toBeNull();
});
