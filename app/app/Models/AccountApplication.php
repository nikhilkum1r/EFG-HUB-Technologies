<?php

namespace App\Models;

use App\Enums\AccountTypeEnum;
use App\Enums\ApplicationStatusEnum;
use Database\Factories\AccountApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['user_id', 'reference', 'type', 'status', 'assigned_admin_id', 'current_step', 'requested_steps', 'data', 'submitted_at'])]
#[Guarded(['id'])]
#[Hidden(['data'])]
class AccountApplication extends Model
{
    /** @use HasFactory<AccountApplicationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AccountTypeEnum::class,
            'status' => ApplicationStatusEnum::class,
            'data' => 'encrypted:array',
            'requested_steps' => 'array',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<SelfieLink, $this>
     */
    public function selfieLinks(): HasMany
    {
        return $this->hasMany(SelfieLink::class);
    }

    /**
     * @return HasMany<ApplicationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    /**
     * The latest signature: a corrected application is signed again.
     *
     * @return HasOne<ApplicationSignature, $this>
     */
    public function signature(): HasOne
    {
        return $this->hasOne(ApplicationSignature::class)->latestOfMany();
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_admin_id')->withTrashed();
    }

    /**
     * @return HasOne<Account, $this>
     */
    public function account(): HasOne
    {
        return $this->hasOne(Account::class);
    }

    /**
     * @return HasMany<ApplicationNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(ApplicationNote::class);
    }

    /**
     * @return HasMany<ApplicationStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class);
    }

    public function isDraft(): bool
    {
        return $this->status === ApplicationStatusEnum::Draft;
    }

    /**
     * Business days staff have had it (service target: 2–3), or null when it is not waiting for them.
     */
    public function businessDaysWaiting(): ?int
    {
        $waiting = [ApplicationStatusEnum::Submitted, ApplicationStatusEnum::Resubmitted, ApplicationStatusEnum::UnderReview];

        if (! in_array($this->status, $waiting, true)) {
            return null;
        }

        $since = $this->statusHistories->whereIn('to_status', [ApplicationStatusEnum::Submitted, ApplicationStatusEnum::Resubmitted])->max('created_at') ?? $this->submitted_at;

        return $since ? (int) $since->diffInWeekdays(now()) : null;
    }

    /** The customer may change a draft, or what staff asked them to correct. */
    public function isEditable(): bool
    {
        return $this->isDraft() || $this->status === ApplicationStatusEnum::MoreInformationRequired;
    }

    /** A draft step is open to the customer; after a request only the listed steps and the documents are. */
    public function allowsStep(string $step): bool
    {
        return $this->isDraft() || $step === 'documents' || in_array($step, (array) $this->requested_steps, true);
    }

    /** What staff asked for, while the application waits for the customer. */
    public function requestMessage(): ?string
    {
        if ($this->status !== ApplicationStatusEnum::MoreInformationRequired) {
            return null;
        }

        return $this->statusHistories()->where('to_status', $this->status)->latest('id')->value('note');
    }

    /**
     * The saved answers of one step.
     *
     * @return array<string, mixed>
     */
    public function section(string $step): array
    {
        return (array) ($this->data[$step] ?? []);
    }
}
