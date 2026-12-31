<?php

namespace App\Repositories;

use App\Enums\CurrencyEnum;
use App\Enums\LedgerAccountTypeEnum;
use App\Models\Account;
use App\Models\LedgerAccount;

/**
 * The chart of accounts. Ledger accounts are created when first needed.
 * PROVISIONAL codes until the client's finance advisers approve the chart (decision D5).
 */
class LedgerAccountRepository extends Repository
{
    public static function model(): string
    {
        return LedgerAccount::class;
    }

    /** The company's money at its bank. */
    public static function bank(CurrencyEnum $currency): LedgerAccount
    {
        return self::system('1000', 'Company bank account', LedgerAccountTypeEnum::Asset, $currency);
    }

    /** Money received that is not yet matched to a customer (Phase 09). */
    public static function suspense(CurrencyEnum $currency): LedgerAccount
    {
        return self::system('2900', 'Suspense / unmatched', LedgerAccountTypeEnum::Liability, $currency);
    }

    /** The other side of a manual adjustment. */
    public static function adjustments(CurrencyEnum $currency): LedgerAccount
    {
        return self::system('5000', 'Adjustments', LedgerAccountTypeEnum::Expense, $currency);
    }

    /** What the company owes on one customer account. */
    public static function forAccount(Account $account): LedgerAccount
    {
        return LedgerAccount::query()->createOrFirst(['account_id' => $account->id], [
            'code' => '2000-'.$account->account_number,
            'name' => 'Customer deposits '.$account->account_number,
            'type' => LedgerAccountTypeEnum::Liability,
            'currency' => $account->currency,
        ]);
    }

    private static function system(string $number, string $name, LedgerAccountTypeEnum $type, CurrencyEnum $currency): LedgerAccount
    {
        return LedgerAccount::query()->createOrFirst(['code' => $number.'-'.$currency->value], [
            'name' => $name.' '.$currency->value,
            'type' => $type,
            'currency' => $currency,
        ]);
    }
}
