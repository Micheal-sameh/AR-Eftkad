<?php

namespace App\Http\Controllers;

use App\Support\Branding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BrandingController extends Controller
{
    public function manifest(): JsonResponse
    {
        $icons = [];
        foreach (['any' => '', 'maskable' => '-maskable'] as $purpose => $suffix) {
            foreach ([192, 512] as $size) {
                $icons[] = [
                    'src' => Branding::icon("icon-{$size}{$suffix}.png"),
                    'sizes' => "{$size}x{$size}",
                    'type' => 'image/png',
                    'purpose' => $purpose,
                ];
            }
        }

        return response()->json([
            'name' => 'إفتقاد - نظام الخدمة الرعوية',
            'short_name' => 'إفتقاد',
            'description' => 'تسجيل ومتابعة الافتقادات الرعوية للآباء والخدام',
            'start_url' => '/visits',
            'id' => '/visits',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#faf9f6',
            'theme_color' => '#faf9f6',
            'dir' => 'rtl',
            'lang' => 'ar',
            'orientation' => 'portrait-primary',
            'icons' => $icons,
        ], 200, [
            'Content-Type' => 'application/manifest+json',
            'Cache-Control' => 'no-cache',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** The live set's file behind the fixed /app-icon address used in pages. */
    public function icon(Request $request, string $file): BinaryFileResponse
    {
        $path = public_path((Branding::christmas() ? 'icons/christmas/' : 'icons/').$file);

        $response = response()->file($path, ['Cache-Control' => 'no-cache']);
        // Compare by content only: the two sets' file dates say nothing about which one is newer.
        $response->setAutoEtag();
        // "private" stops Cloudflare caching it and replacing no-cache with its own hours-long browser cache.
        $response->setPrivate();
        $response->headers->remove('Last-Modified');
        $response->isNotModified($request);

        return $response;
    }

    public function flags(): JsonResponse
    {
        return response()->json(['christmasIcon' => Branding::christmas()], 200, ['Cache-Control' => 'no-store']);
    }
}
