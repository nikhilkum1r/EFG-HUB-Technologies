<?php

use App\Enums\BannerPositionEnum;
use App\Models\Banner;
use App\Models\Media;
use Illuminate\Support\Facades\Storage;

/**
 * The data migration that gives a live site, seeded earlier, the project owner's "Advice and products" pictures.
 */
beforeEach(function (): void {
    Storage::fake('public');
});

function runCardPicturesMigration(): void
{
    (require database_path('migrations/2026_12_08_204337_update_demo_card_banners_to_owner_pictures.php'))->up();
}

function cardWithPicture(string $title, string $originalFile): Banner
{
    return Banner::factory()->create([
        'title' => $title,
        'position' => BannerPositionEnum::Card,
        'media_id' => Media::factory()->create(['original_file' => $originalFile])->id,
    ]);
}

it('replaces the old demo pictures on the cards with the owner\'s pictures', function (): void {
    $individual = cardWithPicture('Individual clients', 'card-savings.jpg');
    $corporate = cardWithPicture('Corporate clients', 'card-advice.jpg');
    $support = cardWithPicture('Help and support', 'card-payments.jpg');

    runCardPicturesMigration();

    expect($individual->refresh()->media->original_file)->toBe('card-individual.jpg')
        ->and($corporate->refresh()->media->original_file)->toBe('card-corporate.jpg')
        ->and($support->refresh()->media->original_file)->toBe('card-support.jpg')
        ->and(Storage::disk('public')->allFiles('media/banner'))->toHaveCount(3);
});

it('keeps a picture the client uploaded and touches no other banner', function (): void {
    $uploaded = cardWithPicture('Individual clients', 'our-branch.jpg');
    $hero = Banner::factory()->create(['media_id' => Media::factory()->create(['original_file' => 'card-savings.jpg'])->id]);

    runCardPicturesMigration();

    expect($uploaded->refresh()->media->original_file)->toBe('our-branch.jpg')
        ->and($hero->refresh()->media->original_file)->toBe('card-savings.jpg')
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('can run again without changing anything', function (): void {
    $card = cardWithPicture('Individual clients', 'card-savings.jpg');

    runCardPicturesMigration();
    $mediaId = $card->refresh()->media_id;
    runCardPicturesMigration();

    expect($card->refresh()->media_id)->toBe($mediaId);
});
