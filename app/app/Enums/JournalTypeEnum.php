<?php

namespace App\Enums;

/** What a journal records. */
enum JournalTypeEnum: string
{
    case Deposit = 'deposit';
    case Adjustment = 'adjustment';
    case Reversal = 'reversal';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
