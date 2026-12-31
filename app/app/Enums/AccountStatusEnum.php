<?php

namespace App\Enums;

/** A new account is Active; restricting and closing come with the account admin (Phase 11). */
enum AccountStatusEnum: string
{
    case Active = 'active';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
        };
    }
}
