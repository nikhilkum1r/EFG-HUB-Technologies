<?php

namespace App\Enums;

/** Currencies an account can be opened in. PLACEHOLDER list until the client confirms it (decision D6). */
enum CurrencyEnum: string
{
    case Usd = 'USD';
    case Eur = 'EUR';
    case Chf = 'CHF';
    case Gbp = 'GBP';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(array_map(fn (self $case): array => [$case->value, $case->value], self::cases()), 1, 0);
    }
}
