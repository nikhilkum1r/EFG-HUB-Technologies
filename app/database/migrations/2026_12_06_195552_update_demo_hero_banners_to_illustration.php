<?php

use App\Enums\BannerPositionEnum;
use App\Models\Banner;
use App\Repositories\MediaRepository;
use Database\Seeders\CmsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Http\UploadedFile;

/**
 * Puts the line-art illustration and the final hero text on the two hero banners of a site that was
 * seeded earlier (the seeder never touches a site that already has pages). Only a banner that still
 * has the demo picture is changed, so a picture or text the client set in the admin is kept.
 */
return new class extends Migration
{
    private const DEMO_PICTURES = ['hero-individual.jpg', 'hero-individual.png', 'hero-corporate.jpg', 'hero-corporate.png'];

    private const OLD_TITLES = ['Banking for individuals', 'Banking for companies', 'All your digital services in one place', 'All your business banking in one place'];

    private const TEXTS = [
        'individual' => ['All your digital services in one place', 'Your finances. Your way.'],
        'corporate' => ['All your business banking in one place', 'Your company. Your way.'],
    ];

    public function up(): void
    {
        $banners = Banner::query()->with('media')->where('position', BannerPositionEnum::Hero->value)->get();

        foreach ($banners as $banner) {
            $original = (string) $banner->media?->original_file;

            if (! in_array($original, self::DEMO_PICTURES, true)) {
                continue;
            }

            $segment = str_contains($original, 'corporate') ? 'corporate' : 'individual';
            $source = public_path("images/demo/hero-{$segment}.png");

            if (! is_file($source)) {
                continue;
            }

            $updates = [];

            if (! ($banner->media->extension === 'png' && (int) $banner->media->size === filesize($source))) {
                $updates['media_id'] = MediaRepository::storeByRequest(new UploadedFile($source, "hero-{$segment}.png", 'image/png', null, true), 'media/banner')->id;
            }

            if (in_array($banner->title, self::OLD_TITLES, true)) {
                $updates['title'] = self::TEXTS[$segment][0];

                if (! $banner->subtitle || $banner->subtitle === CmsSeeder::PLACEHOLDER || $banner->subtitle === 'Your finances. Your way.' || $banner->subtitle === 'Your company. Your way.') {
                    $updates['subtitle'] = self::TEXTS[$segment][1];
                }
            }

            if ($updates !== []) {
                $banner->update($updates);
            }
        }
    }

    public function down(): void
    {
        // Data fix only: nothing to undo.
    }
};
