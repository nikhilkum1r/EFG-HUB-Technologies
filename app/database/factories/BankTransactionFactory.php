<?php

namespace Database\Factories;

use App\Enums\CurrencyEnum;
use App\Enums\DepositStatusEnum;
use App\Models\Admin;
use App\Models\BankTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A recorded bank transaction that is not matched yet.
 *
 * @extends Factory<BankTransaction>
 */
class BankTransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bank_reference' => fake()->unique()->bothify('BANK-########'),
            'amount' => '100.00',
            'currency' => CurrencyEnum::Chf,
            'value_date' => now()->toDateString(),
            'payer_name' => fake()->name(),
            'status' => DepositStatusEnum::ReceivedUnmatched,
            'recorded_by' => Admin::factory(),
        ];
    }
}
