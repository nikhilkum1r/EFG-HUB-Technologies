<?php

namespace App\Enums;

/** Side of a journal line. A credit raises what the company owes a customer. */
enum EntryDirectionEnum: string
{
    case Debit = 'debit';
    case Credit = 'credit';

    public function opposite(): self
    {
        return $this === self::Debit ? self::Credit : self::Debit;
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
