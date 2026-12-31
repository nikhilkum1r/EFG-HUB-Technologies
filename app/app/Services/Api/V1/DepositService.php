<?php

namespace App\Services\Api\V1;

use App\Enums\DepositStatusEnum;
use App\Models\Account;
use App\Models\BankTransaction;
use App\Models\DepositDeclaration;
use App\Models\User;
use App\Repositories\AccountRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\BankTransactionRepository;
use App\Repositories\DepositDeclarationRepository;
use App\Repositories\GeneralSettingRepository;
use App\Repositories\KycFileRepository;
use Illuminate\Http\UploadedFile;

/**
 * The customer's side of deposits (Phase 09): where to pay, "I have paid", and what arrived.
 * Nothing here changes a balance.
 */
class DepositService
{
    /**
     * @return array{account: ?array<string, string>, bank_details: ?array<string, ?string>, deposits: array<int, array<string, mixed>>}
     */
    public function overview(User $user): array
    {
        $account = $this->account($user);

        if (! $account) {
            return ['account' => null, 'bank_details' => null, 'deposits' => []];
        }

        $bank = GeneralSettingRepository::bank();

        $declared = DepositDeclarationRepository::query()->where('account_id', $account->id)->whereNull('bank_transaction_id')->get()
            ->map(fn (DepositDeclaration $declaration): array => $this->row('declaration-'.$declaration->id, (string) $declaration->amount, $account, $declaration->paid_on->toDateString(), $declaration->status));

        $arrived = BankTransactionRepository::query()->where('account_id', $account->id)->whereIn('status', [DepositStatusEnum::Confirmed, DepositStatusEnum::Reversed])->get()
            ->map(fn (BankTransaction $transaction): array => $this->row('bank-'.$transaction->id, (string) $transaction->amount, $account, $transaction->value_date->toDateString(), $transaction->status));

        return [
            'account' => ['account_number' => $account->account_number, 'payment_reference' => $account->payment_reference, 'currency' => $account->currency->value],
            'bank_details' => $bank['bank_iban'] ? $bank : null,
            'deposits' => $declared->concat($arrived)->sortByDesc('date')->values()->all(),
        ];
    }

    /**
     * @param  array{amount: string, paid_on: string}  $data
     */
    public function declare(User $user, array $data, ?UploadedFile $receipt): void
    {
        $account = $this->account($user);
        abort_unless($account !== null, 403, __('You do not have an open account yet.'));

        $declaration = DepositDeclarationRepository::create([
            'user_id' => $user->id,
            'account_id' => $account->id,
            'amount' => $data['amount'],
            'paid_on' => $data['paid_on'],
            'status' => DepositStatusEnum::PendingBankConfirmation,
            'receipt_media_id' => $receipt ? KycFileRepository::store($receipt, 'receipts')->id : null,
        ]);

        AuditLogRepository::recordUser('deposit.declared', $user, $declaration);
    }

    private function account(User $user): ?Account
    {
        return AccountRepository::forCustomer($user->id);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $id, string $amount, Account $account, string $date, DepositStatusEnum $status): array
    {
        return [
            'id' => $id,
            'amount' => number_format((float) $amount, 2, '.', ''),
            'currency' => $account->currency->value,
            'date' => $date,
            'status' => $status->value,
            'status_label' => $status === DepositStatusEnum::Confirmed ? 'Bank-verified deposit' : $status->label(),
        ];
    }
}
