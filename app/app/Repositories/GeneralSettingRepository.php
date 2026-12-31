<?php

namespace App\Repositories;

use Illuminate\Support\Facades\Schema;

/**
 * Public contact and company details for the website header, footer and contact
 * page (Admin → Settings → General). Same generic-settings shape as
 * BrandingSettingRepository.
 */
class GeneralSettingRepository
{
    private const GROUP = 'general';

    /** Site-wide text fields (Admin → Settings → General). */
    public const SITE_FIELDS = ['contact_email', 'contact_phone', 'address', 'office_hours', 'company_disclosure'];

    /** Home page section texts (Admin → Website → Home page). */
    public const HOME_FIELDS = ['help_heading', 'products_heading', 'services_heading', 'fraud_heading', 'fraud_notice', 'fraud_link_label'];

    /** Every text field, in the order the public API returns them. */
    public const FIELDS = ['contact_email', 'contact_phone', 'address', 'office_hours', 'company_disclosure', 'fraud_notice', 'help_heading', 'products_heading', 'services_heading', 'fraud_heading', 'fraud_link_label'];

    /** Multi-line fields, stored with the `text` type hint. */
    private const TEXT_FIELDS = ['address', 'company_disclosure', 'fraud_notice'];

    /** Texts on the signed agreement paper (Admin → Website → Agreement paper), never sent to the public site API. */
    public const AGREEMENT_FIELDS = ['agreement_consent_text', 'agreement_next_steps_text', 'email_next_steps_text', 'agreement_pdf_text'];

    public const DEFAULT_CONSENT_TEXT = 'I have read the account agreement. I confirm that the information and documents I gave are true and complete, and I sign this agreement electronically.';

    public const DEFAULT_NEXT_STEPS_TEXT = 'Our team checks the application and its documents by hand. This usually takes 2–3 business days. We will email you when there is news.';

    /** The company's account that customers pay into (Admin → Finance → Deposits). Shown only to account holders. */
    public const BANK_FIELDS = ['bank_beneficiary', 'bank_name', 'bank_iban', 'bank_bic'];

    /** Social networks shown in the footer. */
    public const SOCIAL_NETWORKS = ['linkedin', 'x', 'facebook'];

    /**
     * @return array{contact_email: ?string, contact_phone: ?string, address: ?string, office_hours: ?string, company_disclosure: ?string, fraud_notice: ?string, help_heading: ?string, products_heading: ?string, services_heading: ?string, fraud_heading: ?string, fraud_link_label: ?string, social_links: array{linkedin: ?string, x: ?string, facebook: ?string}}
     */
    public static function config(): array
    {
        $config = array_fill_keys(self::FIELDS, null);
        $config['social_links'] = array_fill_keys(self::SOCIAL_NETWORKS, null);

        if (! Schema::hasTable('settings')) {
            return $config;
        }

        foreach (self::FIELDS as $field) {
            $config[$field] = SettingRepository::get(self::GROUP, $field) ?: null;
        }

        foreach (self::SOCIAL_NETWORKS as $network) {
            $config['social_links'][$network] = SettingRepository::get(self::GROUP, 'social_'.$network) ?: null;
        }

        return $config;
    }

    /**
     * The consent sentence above the signature and the "what happens next" notes (PDF and email), with the built-in wording when the admin left them empty.
     *
     * @return array{consent_text: string, next_steps_text: string, email_next_steps_text: string, pdf_agreement_text: ?string}
     */
    public static function agreement(): array
    {
        $saved = Schema::hasTable('settings') ? SettingRepository::group(self::GROUP) : [];

        return [
            'consent_text' => $saved['agreement_consent_text'] ?? null ?: self::DEFAULT_CONSENT_TEXT,
            'next_steps_text' => $saved['agreement_next_steps_text'] ?? null ?: self::DEFAULT_NEXT_STEPS_TEXT,
            'email_next_steps_text' => $saved['email_next_steps_text'] ?? null ?: self::DEFAULT_NEXT_STEPS_TEXT,
            'pdf_agreement_text' => $saved['agreement_pdf_text'] ?? null ?: null,
        ];
    }

    /**
     * Saves the site-wide fields and social links; the home page texts are left as they are.
     *
     * @param  array<string, mixed>  $data
     */
    public static function update(array $data): void
    {
        $values = self::textValues(self::SITE_FIELDS, $data);

        foreach (self::SOCIAL_NETWORKS as $network) {
            $values['social_'.$network] = ['value' => $data['social_links'][$network] ?? null, 'is_public' => true];
        }

        SettingRepository::setMany(self::GROUP, $values);
    }

    /**
     * Saves the agreement paper texts only (Admin → Website → Agreement paper).
     *
     * @param  array<string, mixed>  $data
     */
    public static function updateAgreement(array $data): void
    {
        $values = [];

        foreach (self::AGREEMENT_FIELDS as $field) {
            $values[$field] = ['value' => $data[$field] ?? null, 'type' => 'text', 'is_public' => false];
        }

        SettingRepository::setMany(self::GROUP, $values);
    }

    /**
     * @return array{bank_beneficiary: ?string, bank_name: ?string, bank_iban: ?string, bank_bic: ?string}
     */
    public static function bank(): array
    {
        $saved = SettingRepository::group(self::GROUP);

        return array_combine(self::BANK_FIELDS, array_map(fn (string $field): ?string => $saved[$field] ?? null ?: null, self::BANK_FIELDS));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function updateBank(array $data): void
    {
        $values = [];

        foreach (self::BANK_FIELDS as $field) {
            $values[$field] = ['value' => $data[$field] ?? null, 'is_public' => false];
        }

        SettingRepository::setMany(self::GROUP, $values);
    }

    /**
     * Saves the home page section texts only.
     *
     * @param  array<string, mixed>  $data
     */
    public static function updateHome(array $data): void
    {
        SettingRepository::setMany(self::GROUP, self::textValues(self::HOME_FIELDS, $data));
    }

    /**
     * @param  array<int, string>  $fields
     * @param  array<string, mixed>  $data
     * @return array<string, array{value: mixed, type: string, is_public: bool}>
     */
    private static function textValues(array $fields, array $data): array
    {
        $values = [];

        foreach ($fields as $field) {
            $values[$field] = ['value' => $data[$field] ?? null, 'type' => in_array($field, self::TEXT_FIELDS, true) ? 'text' : 'string', 'is_public' => true];
        }

        return $values;
    }
}
