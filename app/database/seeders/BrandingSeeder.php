<?php

namespace Database\Seeders;

use App\Repositories\BrandingSettingRepository;
use App\Repositories\SettingRepository;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Placeholder logo and favicon (public/images/brand, an original mark made for this project) until
 * the client's own identity is confirmed (decision D1). Only fills an image that is not set yet,
 * so a logo uploaded in Admin → Settings → Branding is never replaced. Also sets the site name
 * when none is saved yet.
 */
class BrandingSeeder extends Seeder
{
    public const SITE_NAME = 'Online bank service';

    public function run(): void
    {
        $current = BrandingSettingRepository::config();
        $siteName = SettingRepository::get('branding', 'site_name') ?: self::SITE_NAME;

        $logo = $current['logo'] ? null : $this->file('logo.png');
        $favicon = $current['favicon'] ? null : $this->file('favicon.png');

        if (! $logo && ! $favicon && SettingRepository::get('branding', 'site_name')) {
            return;
        }

        BrandingSettingRepository::update(['site_name' => $siteName], $logo, $favicon);
    }

    private function file(string $name): ?UploadedFile
    {
        $path = public_path("images/brand/{$name}");

        return is_file($path) ? new UploadedFile($path, $name, 'image/png', null, true) : null;
    }
}
