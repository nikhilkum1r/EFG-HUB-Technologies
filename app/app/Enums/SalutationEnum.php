<?php

namespace App\Enums;

/** How an enquirer on the "Connect with us" form wishes to be addressed. */
enum SalutationEnum: string
{
    case MrsMs = 'mrs_ms';
    case Mr = 'mr';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::MrsMs => 'Mrs / Ms',
            self::Mr => 'Mr',
            self::Other => 'Other',
        };
    }
}
