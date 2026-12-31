<?php

namespace App\Repositories;

use App\Models\BankTransaction;

class BankTransactionRepository extends Repository
{
    public static function model(): string
    {
        return BankTransaction::class;
    }
}
