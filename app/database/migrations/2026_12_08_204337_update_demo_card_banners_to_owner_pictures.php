<?php

use App\Enums\BannerPositionEnum;
use App\Models\Banner;
use App\Repositories\MediaRepository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Http\UploadedFile;

/**
 * Puts the project owner's pictures on the three "Advice and products" cards of a site that was
 * seeded earlier (the deploy never runs the seeder). Only a card that still has one of the old demo
 * pictures is changed, so a picture the client uploaded in the admin is kept.
 */
return new class extends Migration
{
    /** Old demo picture => the picture that replaces it (both from public/images/demo). */
    private const REPLACEMENTS = [
        'card-savings.jpg' => 'card-individual.jpg',
        'card-advice.jpg' => 'card-corporate.jpg',
        'card-payments.jpg' => 'card-support.jpg',
    ];

    public function up(): void
    {
        $cards = Banner::query()->with('media')->where('position', BannerPositionEnum::Card->value)->get();

        foreach ($cards as $card) {
            $replacement = self::REPLACEMENTS[(string) $card->media?->original_file] ?? null;
            $source = $replacement ? public_path("images/demo/{$replacement}") : null;

            if ($source === null || ! is_file($source)) {
                continue;
            }

            $card->update([
                'media_id' => MediaRepository::storeByRequest(new UploadedFile($source, $replacement, 'image/jpeg', null, true), 'media/banner')->id,
            ]);
        }
    }

    public function down(): void
    {
        // Data fix only: nothing to undo.
    }
};
