<?php

namespace Database\Factories;

use App\Enums\AccountStatusEnum;
use App\Enums\AccountTypeEnum;
use App\Enums\ApplicationStatusEnum;
use App\Enums\CurrencyEnum;
use App\Models\Account;
use App\Models\AccountApplication;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * An open account, with the approved application it came from.
 *
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_application_id' => AccountApplication::factory()->completed()->submitted()->state(['status' => ApplicationStatusEnum::Approved]),
            'user_id' => fn (array $attributes): int => AccountApplication::query()->findOrFail($attributes['account_application_id'])->user_id,
            'account_number' => fake()->unique()->numerify('10########'),
            'payment_reference' => 'PAY-'.Str::upper(Str::random(8)),
            'type' => AccountTypeEnum::Individual,
            'currency' => CurrencyEnum::Chf,
            'status' => AccountStatusEnum::Active,
            'opened_at' => now(),
        ];
    }
}
