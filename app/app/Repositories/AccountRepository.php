<?php

namespace App\Repositories;

use App\Models\Account;

class AccountRepository extends Repository
{
    public static function model(): string
    {
        return Account::class;
    }

    /** The customer's account; one per customer for now. */
    public static function forCustomer(int $userId): ?Account
    {
        return Account::query()->where('user_id', $userId)->oldest('id')->first();
    }
}
