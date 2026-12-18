<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Store branding (name, logo, accent colour) read from store_settings, with neutral defaults. */
class Branding
{
    public static function get(): array
    {
        $s = [];
        try {
            $s = DB::table('store_settings')
                ->whereIn('setting_key', ['brandName', 'brandSubtitle', 'store', 'footer', 'accent', 'store_logo_path', 'favicon_path'])
                ->pluck('setting_value', 'setting_key')->all();
        } catch (\Throwable $e) {
            // Database not migrated yet: fall back to defaults so the login page still renders.
        }

        $name = trim((string) ($s['brandName'] ?? '')) ?: 'POS Master';
        $accent = (string) ($s['accent'] ?? '');
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) $accent = '#218a48';

        return [
            'name' => $name,
            'subtitle' => trim((string) ($s['brandSubtitle'] ?? '')) ?: 'Retail management',
            'store' => trim((string) ($s['store'] ?? '')) ?: 'My Store',
            'footer' => trim((string) ($s['footer'] ?? '')) ?: $name,
            'initial' => mb_strtoupper(mb_substr($name, 0, 1)),
            'logo' => !empty($s['store_logo_path']) ? asset('storage/'.$s['store_logo_path']) : null,
            'favicon' => !empty($s['favicon_path']) ? asset('storage/'.$s['favicon_path']) : null,
            'accent' => $accent,
            'accentText' => self::readableText($accent),
        ];
    }

    /** White or near-black text, whichever is readable on the given hex background. */
    private static function readableText(string $hex): string
    {
        [$r, $g, $b] = array_map(fn ($c) => hexdec($c) / 255, str_split(ltrim($hex, '#'), 2));
        $lin = fn ($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        $lum = 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);
        return $lum > 0.4 ? '#14201a' : '#ffffff';
    }
}
