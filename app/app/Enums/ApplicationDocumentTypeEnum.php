<?php

namespace App\Enums;

/**
 * KYC documents an applicant uploads. Placeholder list until the client's
 * compliance advisers confirm it (decision D9).
 */
enum ApplicationDocumentTypeEnum: string
{
    case IdFront = 'id_front';
    case IdBack = 'id_back';
    case Passport = 'passport';
    case NationalIdFront = 'national_id_front';
    case NationalIdBack = 'national_id_back';
    case Selfie = 'selfie';
    case ProofOfAddress = 'proof_of_address';
    case ResidencePermit = 'residence_permit';
    case BankStatements = 'bank_statements';
    case ProofOfIncome = 'proof_of_income';
    case CompanyRegistration = 'company_registration';
    case CompanyArticles = 'company_articles';
    case CompanyProofOfAddress = 'company_proof_of_address';
    case Other = 'other';

    /**
     * @return array<int, string>
     */
    public static function getValuesForMigration(): array
    {
        return array_map(fn (self $case): string => $case->value, self::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(
            array_map(fn (self $case): array => [$case->value, $case->label()], self::cases()),
            1,
            0,
        );
    }

    public function label(): string
    {
        return match ($this) {
            self::IdFront => 'ID document — front',
            self::IdBack => 'ID document — back',
            self::Passport => 'Passport',
            self::NationalIdFront => 'National ID card — front',
            self::NationalIdBack => 'National ID card — back',
            self::Selfie => 'Selfie',
            self::ProofOfAddress => 'Proof of address',
            self::ResidencePermit => 'Residence visa or residence permit',
            self::BankStatements => 'Bank statements (last 3–6 months)',
            self::ProofOfIncome => 'Proof of income or source of funds',
            self::CompanyRegistration => 'Certificate of incorporation / register extract',
            self::CompanyArticles => 'Articles of association',
            self::CompanyProofOfAddress => 'Proof of company address',
            self::Other => 'Other supporting document',
        };
    }

    public function isImageOnly(): bool
    {
        return $this === self::Selfie;
    }
}
