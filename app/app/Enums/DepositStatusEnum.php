<?php

namespace App\Enums;

/** Deposit statuses (SPEC §10). "Awaiting deposit" is the state before anything is recorded. */
enum DepositStatusEnum: string
{
    case PendingBankConfirmation = 'pending_bank_confirmation';
    case ReceivedUnmatched = 'received_unmatched';
    case UnderReview = 'under_review';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';
    case Reversed = 'reversed';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(array_map(fn (self $case): array => [$case->value, $case->label()], self::cases()), 1, 0);
    }

    public function label(): string
    {
        return match ($this) {
            self::PendingBankConfirmation => 'Pending bank confirmation',
            self::ReceivedUnmatched => 'Received but unmatched',
            self::UnderReview => 'Under review',
            self::Confirmed => 'Confirmed and posted',
            self::Rejected => 'Rejected or not matched',
            self::Reversed => 'Reversed or returned',
        };
    }
}
