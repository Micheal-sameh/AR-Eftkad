<!DOCTYPE html>
<html dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" lang="{{ app()->getLocale() }}">
<head>
@php($uiSections = array_merge($uiSections ?? [], ['fg', 'install_prompt']))
@include('partials.head-assets')
<title>@yield('title', 'Eftkad')</title>
</head>
<body>
@include('partials.api-js')

@php($nav = [
    ['key' => 'home', 'href' => '/visits', 'icon' => 'home', 'label' => __('ui.fg.nav.home')],
    ['key' => 'visits', 'href' => '/visits/all', 'icon' => 'calendar', 'label' => __('ui.fg.nav.visits')],
    ['key' => 'create', 'href' => '/visits/create', 'icon' => 'plus', 'label' => __('ui.fg.nav.new_visit')],
    ['key' => 'directory', 'href' => '/directory', 'icon' => 'book', 'label' => __('ui.fg.nav.directory')],
    ['key' => 'calls', 'href' => '/calls', 'icon' => 'phone', 'label' => __('ui.fg.nav.calls'), 'in_more' => true],
    ['key' => 'users', 'href' => '/users', 'icon' => 'users', 'label' => __('ui.fg.nav.users'), 'managers' => true, 'in_more' => true],
    ['key' => 'about-church', 'href' => '/about-church', 'icon' => 'cross', 'label' => __('ui.fg.about_church.title'), 'in_more' => true],
    ['key' => 'service-helper', 'href' => '/service-helper', 'icon' => 'graduation', 'label' => __('ui.fg.service_helper.title'), 'in_more' => true],
    ['key' => 'about', 'href' => '/about', 'icon' => 'info', 'label' => __('ui.fg.about.title'), 'in_more' => true],
])
{{-- Phone bottom bar: Home sits in the middle (Visits and New on one side, Directory and More on the other).
     Everything else lives in the More sheet; the desktop sidebar still lists every link. --}}
@php($bottomNav = collect($nav)->reject(fn ($item) => ! empty($item['in_more']))->sortBy(fn ($item) => ['visits' => 0, 'create' => 1, 'home' => 2, 'directory' => 3][$item['key']])->values()->all())
@php($moreNav = collect($nav)->filter(fn ($item) => ! empty($item['in_more']))->values()->all())
@php($moreActive = collect($moreNav)->contains(fn ($item) => ($activeNav ?? '') === $item['key']))

<div class="app-shell">
    @include('layouts.app.sidebar')

    <div class="main-shell">
        @include('layouts.app.topbar')

        @include('layouts.app.install-banner')

        <main>
            @yield('content')
        </main>
    </div>

    @include('layouts.app.bottom-nav')
</div>

@include('layouts.app.more-sheet')

<div id="toast-root"></div>

@include('layouts.app.ios-install-sheet')

@include('layouts.app.signout-modal')

{{-- Layout modules bundled by resources/js/app.js; they need partials.api-js above:
     resources/js/layout/select-menus.js, resources/js/layout/pull-to-refresh.js,
     resources/js/layout/toast.js, resources/js/layout/install.js --}}
@vite(['resources/js/app.js'])
<script>
    @include('layouts.app.scripts.chrome')
</script>
@yield('scripts')
</body>
</html>
