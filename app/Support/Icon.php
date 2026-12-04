<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Inline SVG icon markup from the fixed resources/icons.php registry. */
class Icon
{
    /** @var array<string, string>|null */
    private static ?array $registry = null;

    /** @return array<string, string> */
    public static function all(): array
    {
        return self::$registry ??= include resource_path('icons.php');
    }

    /**
     * The SVG child markup for a registered icon, or empty for an unknown name.
     * Only registry entries (never request data) are marked as trusted HTML.
     */
    public static function paths(string $name): HtmlString
    {
        return new HtmlString(self::all()[$name] ?? '');
    }
}
