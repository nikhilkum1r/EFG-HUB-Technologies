<?php

namespace App\Support;

use App\Repositories\BrandingSettingRepository;
use App\Repositories\GeneralSettingRepository;
use Illuminate\Support\Facades\Storage;

/**
 * What identifies the company on its PDFs: the logo (as a data URI, so the PDF needs no
 * network), the site name and the contact details from Admin → Settings.
 */
class PdfLetterhead
{
    /**
     * @return array{name: string, logo: ?string, lines: array<int, string>}
     */
    public static function data(): array
    {
        $branding = BrandingSettingRepository::config();
        $general = GeneralSettingRepository::config();

        $lines = array_values(array_filter([
            $general['address'] ? preg_replace('/\s*\R\s*/', ', ', trim($general['address'])) : null,
            implode('  ·  ', array_filter([$general['contact_phone'], $general['contact_email']])),
        ]));

        return ['name' => $branding['site_name'], 'logo' => self::logo($branding['logo']?->src), 'lines' => $lines];
    }

    private static function logo(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'][$extension] ?? null;

        return $mime ? 'data:'.$mime.';base64,'.base64_encode((string) Storage::disk('public')->get($path)) : null;
    }
}
