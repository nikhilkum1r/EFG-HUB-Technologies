<?php

namespace App\Enums;

/** Kinds of ledger account. PROVISIONAL chart until the client's finance advisers approve it (decision D5). */
enum LedgerAccountTypeEnum: string
{
    case Asset = 'asset';
    case Liability = 'liability';
    case Expense = 'expense';
}
