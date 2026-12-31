<?php

use App\Enums\BannerPositionEnum;
use App\Enums\BannerSegmentEnum;
use App\Enums\StatusEnum;
use App\Models\BankTransaction;
use App\Models\Banner;

/**
 * Times are stored in UTC and shown to staff in the zone their browser reports.
 */
beforeEach(function (): void {
    $this->travelTo('2026-12-13 20:00:00');
    $this->actingAs(adminWithPermissions(['deposit.view', 'bank-transaction.create', 'banner.create', 'banner.update']), 'admin');
    $this->withUnencryptedCookie('viewer_timezone', 'Asia/Dhaka')->withCredentials();
});

it('shows times and accepts "today" in the viewer\'s zone', function (): void {
    $line = ['bank_reference' => 'TZ-1', 'amount' => '10', 'currency' => 'CHF', 'value_date' => '2026-12-14', 'payer_name' => 'Alex Example'];
    $this->postJson(route('admin.bank-transaction.store'), $line)->assertOk();

    $this->get(route('admin.deposit.show', BankTransaction::query()->value('id')))
        ->assertSee('14 Dec 2026 02:00')
        ->assertSee('14 Dec 2026');
});

it('ignores a zone that does not exist', function (): void {
    BankTransaction::factory()->create();
    $this->withUnencryptedCookie('viewer_timezone', 'Nowhere/City');

    $this->get(route('admin.deposit.show', BankTransaction::query()->value('id')))->assertOk();
    expect(config('app.display_timezone'))->toBe('UTC');
});

it('stores a banner time typed in the viewer\'s zone as UTC and shows it back', function (): void {
    $this->postJson(route('admin.banner.store'), [
        'title' => 'Notice',
        'position' => BannerPositionEnum::cases()[0]->value,
        'segment' => BannerSegmentEnum::cases()[0]->value,
        'status' => StatusEnum::cases()[0]->value,
        'starts_at' => '2026-12-20T09:00',
    ])->assertOk();
    $banner = Banner::query()->sole();

    expect($banner->starts_at->toDateTimeString())->toBe('2026-12-20 03:00:00');
    $this->get(route('admin.banner.edit', $banner->id))->assertSee('2026-12-20T09:00');
});
