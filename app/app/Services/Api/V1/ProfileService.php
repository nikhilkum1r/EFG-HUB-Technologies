<?php

namespace App\Services\Api\V1;

use App\Models\User;
use App\Repositories\AccountApplicationRepository;
use App\Repositories\AuditLogRepository;
use App\Services\Api\V1\Auth\SessionService;
use App\Services\CustomerNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Contact details and password of a signed-in customer.
 */
class ProfileService
{
    private const ADDRESS_FIELDS = ['line1', 'line2', 'city', 'postal_code', 'country'];

    public function __construct(private readonly SessionService $sessionService) {}

    /**
     * What the customer saved, or until then what they wrote on their application.
     *
     * @return array<string, mixed>
     */
    public function show(User $user): array
    {
        $application = AccountApplicationRepository::query()->where('user_id', $user->id)->latest('id')->first();
        $data = $application?->data ?? [];
        $address = $user->address ?? $data['address'] ?? [];

        return [
            'name' => $user->name,
            'email' => $user->email,
            'customer_number' => $user->customer_number,
            'phone' => $user->phone ?? $data['personal']['mobile'] ?? $data['company']['phone'] ?? '',
            ...array_combine(self::ADDRESS_FIELDS, array_map(fn (string $field): string => (string) ($address[$field] ?? ''), self::ADDRESS_FIELDS)),
        ];
    }

    /**
     * The signed application is left as it was. The audit log records which details changed.
     *
     * @param  array<string, ?string>  $data
     */
    public function update(User $user, array $data): void
    {
        $before = $this->show($user);
        $user->update(['phone' => $data['phone'], 'address' => Arr::only($data, self::ADDRESS_FIELDS)]);
        $changed = array_values(array_filter(['phone', ...self::ADDRESS_FIELDS], fn (string $field): bool => (string) ($before[$field] ?? '') !== (string) ($data[$field] ?? '')));

        if ($changed === []) {
            return;
        }

        AuditLogRepository::recordUser('user.contact_details_updated', $user, $user, ['changed' => $changed]);
        CustomerNotifier::send($user, __('Contact details changed'), __('Your contact details were changed.'), 'account-profile', email: true);
    }

    /** Changes the password and ends every other login. */
    public function changePassword(Request $request): void
    {
        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['password' => $request->string('password')->toString(), 'remember_token' => Str::random(60)])->save();

        $this->sessionService->endOthers($request);
        AuditLogRepository::recordUser('user.password_changed', $user);
        CustomerNotifier::send($user, __('Password changed'), __('Your password was changed and your other logins were ended.'), 'account-security', email: true);
    }
}
