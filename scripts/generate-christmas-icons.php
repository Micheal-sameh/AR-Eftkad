<?php

/**
 * Builds the Christmas icon set (PWA, Android launcher, iOS alternate icon) from
 * scripts/christmas-icon-source.jpg. The default icons are not touched.
 * Run: php scripts/generate-christmas-icons.php
 */
$root = dirname(__DIR__);
$source = imagecreatefromjpeg(__DIR__.'/christmas-icon-source.jpg');

// The artwork and title inside the source's white tile (the black frame around it is dropped).
$art = imagecrop($source, ['x' => 130, 'y' => 75, 'width' => 735, 'height' => 850]);

// The tile's own off-white would show as a box on a white background: make near-white pure white.
for ($y = 0; $y < imagesy($art); $y++) {
    for ($x = 0; $x < imagesx($art); $x++) {
        $c = imagecolorat($art, $x, $y);
        if (min(($c >> 16) & 255, ($c >> 8) & 255, $c & 255) >= 244) {
            imagesetpixel($art, $x, $y, 0xFFFFFF);
        }
    }
}

/** Square icon with the artwork centred on white; $canvas is the square's side in source pixels. */
function square(GdImage $art, int $size, int $canvas): GdImage
{
    $full = imagecreatetruecolor($canvas, $canvas);
    imagefill($full, 0, 0, imagecolorallocate($full, 255, 255, 255));
    imagecopy($full, $art, intdiv($canvas - imagesx($art), 2), intdiv($canvas - imagesy($art), 2), 0, 0, imagesx($art), imagesy($art));

    $icon = imagecreatetruecolor($size, $size);
    imagecopyresampled($icon, $full, 0, 0, 0, 0, $size, $size, $canvas, $canvas);

    return $icon;
}

/** Cuts the corners to the given radius (half the size gives a circle), anti-aliased. */
function rounded(GdImage $icon, float $radius): GdImage
{
    $size = imagesx($icon);
    $out = imagecreatetruecolor($size, $size);
    imagealphablending($out, false);
    imagesavealpha($out, true);

    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $size; $x++) {
            $dx = max($radius - ($x + 0.5), ($x + 0.5) - ($size - $radius), 0);
            $dy = max($radius - ($y + 0.5), ($y + 0.5) - ($size - $radius), 0);
            $cover = max(0, min(1, $radius - sqrt($dx * $dx + $dy * $dy) + 0.5));
            $alpha = (int) round(127 * (1 - $cover));
            imagesetpixel($out, $x, $y, ($alpha << 24) | imagecolorat($icon, $x, $y));
        }
    }

    return $out;
}

function save(GdImage $icon, string $path): void
{
    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0755, true);
    }
    imagepng($icon, $path, 9);
}

// Canvas sizes: the smaller the number, the larger the artwork. Masked icons need more margin.
const TIGHT = 960;     // "any" icons, iOS
const MASKABLE = 1350; // PWA maskable: inside the central 80% circle
const ADAPTIVE = 1650; // Android adaptive foreground: inside the launcher's mask

$pwa = "$root/public/icons/christmas";
foreach ([192, 512] as $size) {
    save(rounded(square($art, $size, TIGHT), $size * 0.18), "$pwa/icon-$size.png");
    save(square($art, $size, MASKABLE), "$pwa/icon-$size-maskable.png");
}
save(square($art, 180, TIGHT), "$pwa/apple-touch-icon.png");

$res = "$root/android/app/src/main/res";
foreach (['mdpi' => 1, 'hdpi' => 1.5, 'xhdpi' => 2, 'xxhdpi' => 3, 'xxxhdpi' => 4] as $density => $scale) {
    $size = (int) (48 * $scale);
    save(rounded(square($art, $size, 1050), $size * 0.18), "$res/mipmap-$density/ic_launcher_christmas.png");
    save(rounded(square($art, $size, MASKABLE), $size / 2), "$res/mipmap-$density/ic_launcher_christmas_round.png");
    save(square($art, (int) (108 * $scale), ADAPTIVE), "$res/mipmap-$density/ic_launcher_christmas_foreground.png");
}

save(square($art, 1024, TIGHT), "$root/ios/App/App/Assets.xcassets/AppIcon-Christmas.appiconset/AppIcon-Christmas.png");

echo "Christmas icons generated\n";
