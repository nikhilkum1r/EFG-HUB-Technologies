<?php

use App\Models\AuditLog;
use App\Repositories\GeneralSettingRepository;

/**
 * Admin → Website → Agreement paper: the texts on the signed PDF and in the "application received" email.
 */
it('sends a guest to the admin sign-in page', function (): void {
    $this->get(route('admin.agreement-paper.index'))->assertRedirect(route('admin.login'));
});

it('refuses an admin without the agreement-paper permission', function (): void {
    $this->actingAs(adminWithPermissions(['branding.view']), 'admin')
        ->get(route('admin.agreement-paper.index'))
        ->assertForbidden();
});

it('shows the agreement paper page and its menu item', function (): void {
    $this->actingAs(adminWithPermissions(['agreement-paper.view', 'agreement-paper.update']), 'admin')
        ->get(route('admin.agreement-paper.index'))
        ->assertOk()
        ->assertSee('Agreement text on the PDF')
        ->assertSee('Consent sentence')
        ->assertSee('What happens next (email)');
});

it('saves the agreement paper texts, records it in the audit log and falls back to the standard wording when empty', function (): void {
    expect(GeneralSettingRepository::agreement())->toBe([
        'consent_text' => GeneralSettingRepository::DEFAULT_CONSENT_TEXT,
        'next_steps_text' => GeneralSettingRepository::DEFAULT_NEXT_STEPS_TEXT,
        'email_next_steps_text' => GeneralSettingRepository::DEFAULT_NEXT_STEPS_TEXT,
        'pdf_agreement_text' => null,
    ]);

    $this->actingAs(adminWithPermissions(['agreement-paper.update']), 'admin')
        ->postJson(route('admin.agreement-paper.update'), [
            'agreement_consent_text' => 'I agree to the terms.',
            'agreement_next_steps_text' => 'We will call you within 24 hours.',
            'email_next_steps_text' => 'Watch your inbox.',
            'agreement_pdf_text' => '<p>First paragraph.</p><p>Second <strong>paragraph</strong>.</p><script>alert(1)</script>',
        ])
        ->assertOk();

    expect(GeneralSettingRepository::agreement())->toBe([
        'consent_text' => 'I agree to the terms.',
        'next_steps_text' => 'We will call you within 24 hours.',
        'email_next_steps_text' => 'Watch your inbox.',
        'pdf_agreement_text' => '<p>First paragraph.</p><p>Second <strong>paragraph</strong>.</p>',
    ]);
    expect(AuditLog::query()->where('route_name', 'admin.agreement-paper.update')->exists())->toBeTrue();

    $this->actingAs(adminWithPermissions(['agreement-paper.update']), 'admin')
        ->postJson(route('admin.agreement-paper.update'), ['agreement_consent_text' => '', 'agreement_next_steps_text' => '', 'email_next_steps_text' => '', 'agreement_pdf_text' => ''])
        ->assertOk();

    expect(GeneralSettingRepository::agreement()['consent_text'])->toBe(GeneralSettingRepository::DEFAULT_CONSENT_TEXT)
        ->and(GeneralSettingRepository::agreement()['pdf_agreement_text'])->toBeNull();
});
