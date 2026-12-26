<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;

/**
 * Which app icon set is live. Admins switch it on the profile page; until someone has, the
 * CHRISTMAS_ICON env value applies. The Christmas set is public/icons/christmas
 * (built by scripts/generate-christmas-icons.php).
 */
class Branding
{
    private const SETTING = 'branding.christmas_icon';

    public static function christmas(): bool
    {
        // These pages did not need the database before, so a database problem only loses the switch.
        $stored = rescue(fn () => Cache::rememberForever(
            self::SETTING,
            fn () => AppSetting::find(self::SETTING)?->value ?? ''
        ), '', false);

        return $stored === '' ? (bool) config('app.christmas_icon') : $stored === '1';
    }

    public static function setChristmas(bool $on): void
    {
        AppSetting::updateOrCreate(['key' => self::SETTING], ['value' => $on ? '1' : '0']);
        Cache::forget(self::SETTING);
    }

    /**
     * Fixed address for use in pages: nginx caches the page HTML, so it must not change with the
     * switch. BrandingController::icon answers it with the live set's file.
     */
    public static function url(string $file): string
    {
        return "/app-icon/{$file}";
    }

    /** Address of a file in the live set, for the manifest. Each set has its own path. */
    public static function icon(string $file): string
    {
        return self::christmas() ? "/icons/christmas/{$file}?v=1" : "/icons/{$file}?v=2";
    }
}
