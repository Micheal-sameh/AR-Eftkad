{{--
    A page that shows another website in a frame, with zoom, full-screen, open-site and share.
    Used by several routes (routes/web.php), each passing:
      $page      ui.fg.<page> text section (eyebrow, title, subtitle, share_text)
      $activeNav nav key to highlight
      $urlConfig config key holding the site's URL (its host must be allowed in frame-src, docker/nginx/default.conf)
      $zoomKey   localStorage key remembering the zoom level on this device
    The frame keeps id="cw-frame": the Android/iOS shells load the site's own links into it.
--}}
@extends('layouts.app')

@php($uiSections = [])
@php($siteUrl = config($urlConfig))
@php($t = fn (string $key) => __("ui.fg.$page.$key"))
@php($c = fn (string $key) => __("ui.fg.frame.$key"))

@section('title', $t('title') . ' - Eftkad')

@section('content')
<style>
    /* The page fits the screen exactly so only the embedded site scrolls (no page scroll around it). */
    .framed-page { box-sizing: border-box; display: flex; flex-direction: column; height: calc(100vh - 5rem); height: calc(100dvh - 5rem); }
    .framed-page .page-heading { flex: none; align-items: center; }
    .framed-page .page-heading > div:first-child { min-width: 0; }
    .cw-actions { display: flex; gap: .5rem; flex: none; }
    .cw-frame-wrap { flex: 1; min-height: 0; display: flex; flex-direction: column; overflow: hidden; border: 1px solid var(--border); border-radius: .8rem; background: var(--surface-raised); }
    .cw-toolbar { flex: none; display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .3rem .4rem; border-bottom: 1px solid var(--border); background: var(--surface-soft); }
    .cw-zoom { display: flex; align-items: center; gap: .15rem; }
    .cw-toolbar .icon-button { width: 2.2rem; height: 2.2rem; color: var(--ink); }
    .cw-toolbar .icon-button:hover:not(:disabled) { background: var(--surface-raised); }
    .cw-toolbar .icon-button:disabled { opacity: .35; }
    .cw-zoom-level { min-width: 3.4rem; height: 2.2rem; border-radius: .6rem; font-size: .8rem; font-weight: 650; color: var(--ink-soft); font-variant-numeric: tabular-nums; }
    .cw-zoom-level:hover { background: var(--surface-raised); }
    /* Zoom = render the frame larger/smaller than the box, then scale it back to fit (the site is cross-origin, so its own text can't be resized). */
    .cw-viewport { position: relative; flex: 1; min-height: 0; overflow: hidden; background: #fff; }
    .framed-frame { position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0; transform-origin: 0 0; }
    /* Full screen: cover the whole app, bars included. */
    .cw-frame-wrap.is-expanded { position: fixed; inset: 0; z-index: 100; border: 0; border-radius: 0; padding: env(safe-area-inset-top, 0px) env(safe-area-inset-right, 0px) env(safe-area-inset-bottom, 0px) env(safe-area-inset-left, 0px); }
    body.cw-no-scroll { overflow: hidden; }
    @media (min-width: 821px) { .framed-page { padding-bottom: 1.5rem; } }
    @media (max-width: 820px) {
        .framed-page { height: calc(100vh - 4.3rem - env(safe-area-inset-top, 0px)); height: calc(100dvh - 4.3rem - env(safe-area-inset-top, 0px)); padding-top: 1rem; }
        .framed-page .page-heading { gap: .75rem; }
        .framed-page .page-heading p { display: none; }
        .framed-page .page-title { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        /* Icon-only buttons on phones so the heading fits on one line. */
        .cw-actions .button { width: 2.7rem; padding: 0; }
        .cw-actions .button span { display: none; }
        .cw-frame-wrap { border-radius: .6rem; }
    }
</style>
<div class="page-content framed-page">
    <div class="page-heading">
        <div>
            <div class="eyebrow">{{ $t('eyebrow') }}</div>
            <div class="page-title">{{ $t('title') }}</div>
            <p>{{ $t('subtitle') }}</p>
        </div>
        <div class="cw-actions">
            <a class="button button-secondary" href="{{ $siteUrl }}" target="_blank" rel="noopener" aria-label="{{ $c('open') }}">
                <x-icon name="external" :size="16" /><span>{{ $c('open') }}</span>
            </a>
            <button type="button" class="button button-primary" id="cw-share" aria-label="{{ $c('share') }}">
                <x-icon name="share" :size="16" /><span>{{ $c('share') }}</span>
            </button>
        </div>
    </div>

    <div class="cw-frame-wrap" id="cw-wrap">
        <div class="cw-toolbar">
            <div class="cw-zoom" dir="ltr">
                <button type="button" class="icon-button" id="cw-zoom-out" aria-label="{{ $c('zoom_out') }}" title="{{ $c('zoom_out') }}"><x-icon name="minus" :size="18" /></button>
                <button type="button" class="cw-zoom-level" id="cw-zoom-level" aria-label="{{ $c('zoom_reset') }}" title="{{ $c('zoom_reset') }}">100%</button>
                <button type="button" class="icon-button" id="cw-zoom-in" aria-label="{{ $c('zoom_in') }}" title="{{ $c('zoom_in') }}"><x-icon name="plus" :size="18" /></button>
            </div>
            <button type="button" class="icon-button" id="cw-expand" aria-label="{{ $c('fullscreen') }}" title="{{ $c('fullscreen') }}"><x-icon name="expand" :size="18" /></button>
        </div>
        <div class="cw-viewport">
            <iframe class="framed-frame" id="cw-frame" src="{{ $siteUrl }}" title="{{ $t('title') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    // Share the site's public page (works for people without an Eftkad account):
    // the phone's share menu when there is one, otherwise copy the link.
    document.getElementById('cw-share').addEventListener('click', async function () {
        const url = {!! json_encode($siteUrl, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!};
        const text = {!! json_encode($t('share_text'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!};
        try {
            if (navigator.share) { await navigator.share({ title: text, text: text, url: url }); return; }
            await navigator.clipboard.writeText(url);
            Eftkad.toast({!! json_encode($c('copied'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!});
        } catch (e) {}
    });

    // Zoom the embedded site in/out (remembered on this device) and a full-screen toggle.
    (function () {
        const $ = function (id) { return document.getElementById(id); };
        const MIN = 50, MAX = 200, STEP = 10, KEY = {!! json_encode($zoomKey, JSON_HEX_TAG) !!};
        const ICONS = { expand: Eftkad.icon('expand', 18), shrink: Eftkad.icon('shrink', 18) };
        const LABELS = {!! json_encode(['fullscreen' => $c('fullscreen'), 'exit' => $c('exit_fullscreen')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!};
        let zoom = 100;
        try { zoom = Math.min(MAX, Math.max(MIN, parseInt(localStorage.getItem(KEY), 10) || 100)); } catch (e) {}

        function applyZoom() {
            const z = zoom / 100;
            const f = $('cw-frame');
            f.style.width = (100 / z) + '%';
            f.style.height = (100 / z) + '%';
            f.style.transform = z === 1 ? '' : 'scale(' + z + ')';
            $('cw-zoom-level').textContent = zoom + '%';
            $('cw-zoom-out').disabled = zoom <= MIN;
            $('cw-zoom-in').disabled = zoom >= MAX;
            try { localStorage.setItem(KEY, String(zoom)); } catch (e) {}
        }
        function setZoom(z) { zoom = Math.min(MAX, Math.max(MIN, z)); applyZoom(); }

        function setExpanded(on) {
            $('cw-wrap').classList.toggle('is-expanded', on);
            document.body.classList.toggle('cw-no-scroll', on);
            const b = $('cw-expand');
            b.innerHTML = on ? ICONS.shrink : ICONS.expand;
            b.setAttribute('aria-label', on ? LABELS.exit : LABELS.fullscreen);
            b.title = on ? LABELS.exit : LABELS.fullscreen;
        }

        $('cw-zoom-out').addEventListener('click', function () { setZoom(zoom - STEP); });
        $('cw-zoom-in').addEventListener('click', function () { setZoom(zoom + STEP); });
        $('cw-zoom-level').addEventListener('click', function () { setZoom(100); });
        $('cw-expand').addEventListener('click', function () { setExpanded(!$('cw-wrap').classList.contains('is-expanded')); });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && $('cw-wrap').classList.contains('is-expanded')) setExpanded(false);
        });
        applyZoom();
    })();
</script>
@endsection
