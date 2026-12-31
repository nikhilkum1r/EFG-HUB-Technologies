<?php

namespace App\Support;

use App\Enums\AccountTypeEnum;
use App\Models\AccountApplication;
use Illuminate\Support\Str;
use Locale;

/**
 * The numbered sections of the application PDF the customer downloads after submitting:
 * one section per step of the form (company or personal details, address, people, KYC,
 * declarations), then the application review and the electronic signature.
 */
class ApplicationSummary
{
    private const MONTHLY_DEPOSITS = [
        'under_10k' => 'Under 10,000',
        '10k_50k' => '10,000 – 50,000',
        '50k_250k' => '50,000 – 250,000',
        'over_250k' => 'Over 250,000',
    ];

    private const SOURCES = [
        'salary' => 'Salary or pension',
        'inheritance' => 'Inheritance or gift',
    ];

    /**
     * Sections before the review: [title, rows of [label, value]], and for the people step
     * also lists of persons.
     *
     * @return array<int, array{title: string, rows: array<int, array{0: string, 1: string}>, groups: array<int, array{title: string, rows: array<int, array{0: string, 1: string}>}>}>
     */
    public static function sections(AccountApplication $application): array
    {
        $corporate = $application->type === AccountTypeEnum::Corporate;
        $sections = [];

        if ($corporate) {
            $company = $application->section('company');
            $sections[] = self::section('Company Information', [
                ['Company name', $company['company_name'] ?? ''],
                ['Registration number', $company['registration_number'] ?? ''],
                ['Country of incorporation', self::country($company['country_of_incorporation'] ?? null)],
                ['Date of incorporation', $company['incorporation_date'] ?? ''],
                ['Legal form', self::words($company['legal_form'] ?? null)],
                ['Business activity', $company['business_activity'] ?? ''],
                ['Website', $company['website'] ?? ''],
                ['Phone', $company['phone'] ?? ''],
            ]);
        } else {
            $personal = $application->section('personal');
            $sections[] = self::section('Personal Information', [
                ['Full name', $personal['full_name'] ?? ''],
                ['Date of birth', $personal['date_of_birth'] ?? ''],
                ['Nationality', self::country($personal['nationality'] ?? null)],
                ['Country of residence', self::country($personal['country_of_residence'] ?? null)],
                ['Mobile', $personal['mobile'] ?? ''],
                ['Occupation', $personal['occupation'] ?? ''],
            ]);
        }

        $address = $application->section('address');
        $sections[] = self::section($corporate ? 'Registered Business Address' : 'Residential Address', [
            ['Address line 1', $address['line1'] ?? ''],
            ['Address line 2', $address['line2'] ?? ''],
            ['City', $address['city'] ?? ''],
            ['Postal code', $address['postal_code'] ?? ''],
            ['Country', self::country($address['country'] ?? null)],
        ]);

        if ($corporate) {
            $people = $application->section('people');
            $groups = [];

            foreach ((array) ($people['representatives'] ?? []) as $index => $person) {
                $groups[] = ['title' => 'Representative '.($index + 1), 'rows' => self::filled([
                    ['Full name', $person['full_name'] ?? ''],
                    ['Role', $person['role'] ?? ''],
                    ['Date of birth', $person['date_of_birth'] ?? ''],
                    ['Nationality', self::country($person['nationality'] ?? null)],
                    ['Email', $person['email'] ?? ''],
                ])];
            }

            foreach ((array) ($people['owners'] ?? []) as $index => $person) {
                $groups[] = ['title' => 'Beneficial owner '.($index + 1), 'rows' => self::filled([
                    ['Full name', $person['full_name'] ?? ''],
                    ['Ownership', ($person['ownership_percent'] ?? '').'%'],
                    ['Date of birth', $person['date_of_birth'] ?? ''],
                    ['Nationality', self::country($person['nationality'] ?? null)],
                ])];
            }

            $sections[] = ['title' => 'Representatives and Beneficial Owners', 'rows' => [], 'groups' => $groups];
        }

        $documents = $application->section('documents');
        $rows = isset($documents['passport_number']) ? [
            ['Passport number', $documents['passport_number']],
            ['Passport issuing country', self::country($documents['passport_issuing_country'] ?? null)],
            ['Passport valid until', $documents['passport_expiry_date'] ?? ''],
            ['National ID number', $documents['national_id_number'] ?? ''],
            ['National ID issuing country', self::country($documents['national_id_issuing_country'] ?? null)],
            ['National ID valid until', $documents['national_id_expiry_date'] ?? ''],
        ] : [
            ['ID type', ['passport' => 'Passport', 'national_id' => 'National ID card', 'driving_licence' => 'Driving licence'][$documents['id_type'] ?? ''] ?? self::words($documents['id_type'] ?? null)],
            ['ID number', $documents['id_number'] ?? ''],
            ['Issuing country', self::country($documents['id_issuing_country'] ?? null)],
            ['ID valid until', $documents['id_expiry_date'] ?? ''],
        ];

        foreach ($application->documents->sortBy('id') as $document) {
            $note = $document->status->label().($document->captured_live ? ', taken live with the camera' : '');
            $rows[] = [$document->document_type->label(), ($document->media?->original_file ?? '').' — '.$note];
        }

        $sections[] = self::section('Documents and Identity Verification', $rows);

        $declarations = $application->section('declarations');
        $sections[] = self::section('Declarations and Compliance', [
            ['Source of funds', self::SOURCES[$declarations['source_of_funds'] ?? ''] ?? self::words($declarations['source_of_funds'] ?? null)],
            ['Expected monthly deposits', self::MONTHLY_DEPOSITS[$declarations['expected_monthly_deposits'] ?? ''] ?? ''],
            ['Politically exposed person', ($declarations['is_pep'] ?? '') === 'yes' ? 'Yes' : (($declarations['is_pep'] ?? '') === 'no' ? 'No' : '')],
            ['Tax residence', self::country($declarations['tax_residence'] ?? null)],
            ['Confirmed true and complete', ! empty($declarations['confirm_true']) ? 'Yes' : ''],
        ]);

        return $sections;
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $rows
     * @return array{title: string, rows: array<int, array{0: string, 1: string}>, groups: array<int, never>}
     */
    private static function section(string $title, array $rows): array
    {
        return ['title' => $title, 'rows' => self::filled($rows), 'groups' => []];
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $rows
     * @return array<int, array{0: string, 1: string}>
     */
    private static function filled(array $rows): array
    {
        return array_values(array_filter($rows, fn (array $row): bool => trim((string) $row[1]) !== '' && trim((string) $row[1]) !== '%'));
    }

    private static function words(?string $value): string
    {
        return $value ? Str::headline($value) : '';
    }

    private static function country(?string $code): string
    {
        if (! $code) {
            return '';
        }

        return (string) (Locale::getDisplayRegion('-'.$code, 'en') ?: $code);
    }
}
