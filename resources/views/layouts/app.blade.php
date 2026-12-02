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
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand compact">
                <div class="brand-mark"><img src="/icons/icon-192.png?v=2" alt="{{ __('ui.app_name') }}" /></div>
                <div>
                    <div class="brand-name">Eftkad <span>افتقاد</span></div>
                </div>
            </div>
        </div>
        <nav class="sidebar-nav">
            @foreach ($nav as $item)
                <a href="{{ $item['href'] }}" data-nav-key="{{ $item['key'] }}" class="{{ ($activeNav ?? '') === $item['key'] ? 'active' : '' }} {{ ! empty($item['managers']) ? 'hidden' : '' }}" @if(! empty($item['managers'])) data-managers-only @endif>
                    <x-icon :name="$item['icon']" />
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
        <div class="sidebar-bottom">
            <div class="church-card">
                <div class="church-icon"><x-icon name="cross" /></div>
                <div>
                    <strong>{{ app()->getLocale() === 'ar' ? 'افتقاد' : 'Eftkad' }}</strong>
                    <span>{{ __('ui.fg.subtitle') }}</span>
                </div>
            </div>
            <button type="button" class="signout-link" data-signout>
                <x-icon name="logout" />
                <span>{{ __('ui.fg.nav.sign_out') }}</span>
            </button>
        </div>
    </aside>

    <div class="main-shell">
        <header class="topbar">
            <div class="topbar-brand" aria-hidden="true"><img class="brand-logo" src="/icons/icon-192.png?v=2" alt="" width="40" height="40" />{{ app()->getLocale() === 'ar' ? 'افتقاد' : 'Eftkad' }}</div>
            <div class="topbar-title">
                <span class="topbar-kicker" id="topbar-greeting">{{ __('ui.fg.greeting_anon') }}</span>
                <strong>{{ __('ui.fg.welcome') }}</strong>
            </div>
            <div class="topbar-actions">
                {{-- Local development only: rendered server-side behind the gate, never just hidden with CSS. --}}
                @if (config('app.dev_switcher') && app()->isLocal())
                    @include('partials.dev-switcher')
                @endif
                {{-- Phones only, while the app isn't installed (see setupInstallButton). --}}
                <button type="button" class="icon-button install-button hidden" id="install-button" aria-label="{{ __('ui.fg.install.title') }}" title="{{ __('ui.fg.install.title') }}"><x-icon name="download" /></button>
                <button type="button" class="icon-button font-size-button" data-font-toggle aria-label="{{ __('ui.fg.font_size') }}" title="{{ __('ui.fg.font_size') }}">Aa</button>
                {{-- Language and theme live on the profile page. --}}
                <div class="profile-menu">
                    <button type="button" class="profile-button" id="profile-toggle" aria-haspopup="menu" aria-expanded="false" aria-label="{{ __('ui.fg.profile.title') }}" title="{{ __('ui.fg.profile.title') }}">
                        <span id="profile-initials"><x-icon name="user" :size="20" /></span>
                        <div class="desktop-only">
                            <strong id="profile-name">&nbsp;</strong>
                            <small id="profile-type">&nbsp;</small>
                        </div>
                    </button>
                    <div class="menu-pop hidden" id="profile-pop" role="menu">
                        <a href="/profile" role="menuitem"><x-icon name="user" :size="18" /><span>{{ __('ui.fg.profile.title') }}</span></a>
                        <button type="button" role="menuitem" class="danger" data-signout><x-icon name="logout" :size="18" /><span>{{ __('ui.fg.nav.sign_out') }}</span></button>
                    </div>
                </div>
            </div>
        </header>

        <div class="install-banner hidden" id="install-banner">
            <div class="install-icon"><img src="/icons/icon-192.png?v=2" alt="" /></div>
            <div class="install-copy">
                <strong>{{ __('ui.fg.install.title') }}</strong>
                <span id="install-text">{{ __('ui.fg.install.text') }}</span>
            </div>
            <button type="button" class="button button-secondary" id="install-confirm"><span>{{ __('ui.fg.install.action') }}</span></button>
            <button type="button" class="icon-button" id="install-dismiss" aria-label="Close"><x-icon name="close" /></button>
        </div>

        <main>
            @yield('content')
        </main>
    </div>

    <nav class="bottom-nav">
        @foreach ($bottomNav as $item)
            @php($active = ($activeNav ?? '') === $item['key'])
            <a href="{{ $item['href'] }}" data-nav-key="{{ $item['key'] }}" class="{{ $active ? 'active' : '' }} {{ $item['key'] === 'create' ? 'new-action' : '' }} {{ ! empty($item['managers']) ? 'hidden' : '' }}" @if(! empty($item['managers'])) data-managers-only @endif @if($active) aria-current="page" @endif>
                <span class="bottom-icon"><x-icon :name="$item['icon']" /></span>
                <small>{{ $item['label'] }}</small>
            </a>
        @endforeach
        <button type="button" class="more-tab {{ $moreActive ? 'active' : '' }}" id="more-toggle" aria-haspopup="dialog" aria-controls="more-sheet" aria-expanded="false" @if($moreActive) aria-current="page" @endif>
            <span class="bottom-icon"><x-icon name="menu" /></span>
            <small>{{ __('ui.fg.nav.more') }}</small>
        </button>
    </nav>
</div>

{{-- Phone "More" sheet: the pages that don't fit in the bottom bar. --}}
<div class="sheet-wrap" id="more-sheet" role="dialog" aria-modal="true" aria-labelledby="more-title">
    <div class="sheet-backdrop" data-more-close></div>
    <div class="sheet">
        <div class="sheet-handle"></div>
        <div class="section-header">
            <div class="section-title" id="more-title">{{ __('ui.fg.nav.more') }}</div>
            <button type="button" class="icon-button" data-more-close aria-label="Close"><x-icon name="close" /></button>
        </div>
        <nav class="more-links">
            @foreach ($moreNav as $item)
                @php($active = ($activeNav ?? '') === $item['key'])
                <a href="{{ $item['href'] }}" data-nav-key="{{ $item['key'] }}" class="{{ $active ? 'active' : '' }} {{ ! empty($item['managers']) ? 'hidden' : '' }}" @if(! empty($item['managers'])) data-managers-only @endif @if($active) aria-current="page" @endif>
                    <span class="more-icon"><x-icon :name="$item['icon']" :size="20" /></span>
                    <span>{{ $item['label'] }}</span>
                    <x-icon name="chevron" :size="16" />
                </a>
            @endforeach
        </nav>
    </div>
</div>

<div id="toast-root"></div>

{{-- iOS install steps: Safari has no install API, so the install icon opens this guide instead. --}}
<div class="sheet-wrap" id="ios-install-sheet" role="dialog" aria-modal="true" aria-labelledby="ios-install-title">
    <div class="sheet-backdrop" data-ios-install-close></div>
    <div class="sheet">
        <div class="sheet-handle"></div>
        <div class="section-header">
            <div class="section-title" id="ios-install-title">{{ __('ui.fg.install.ios_title') }}</div>
            <button type="button" class="icon-button" data-ios-install-close aria-label="Close"><x-icon name="close" /></button>
        </div>
        <ol class="install-steps">
            <li><span class="install-step-icon"><x-icon name="ios-share" :size="22" /></span><span>{{ __('ui.fg.install.ios_step1') }}</span></li>
            <li><span class="install-step-icon"><x-icon name="add-square" :size="22" /></span><span>{{ __('ui.fg.install.ios_step2') }}</span></li>
            <li><span class="install-step-icon"><img src="/icons/icon-192.png?v=2" alt="" /></span><span>{{ __('ui.fg.install.ios_step3') }}</span></li>
        </ol>
        <p class="install-note">{{ __('ui.fg.install.ios_note') }}</p>
        <button type="button" class="button button-primary wide" data-ios-install-close>{{ __('ui.fg.install.ios_done') }}</button>
    </div>
</div>

<div class="modal-wrap hidden" id="signout-modal" role="dialog" aria-modal="true" aria-labelledby="signout-title">
    <div class="modal-backdrop" id="signout-backdrop"></div>
    <div class="modal signout-modal">
        <div class="signout-icon"><x-icon name="logout" :size="24" /></div>
        <div class="section-title" id="signout-title">{{ __('ui.fg.signout_title') }}</div>
        <p class="signout-text">{{ __('ui.fg.signout_text') }}</p>
        <div class="modal-actions">
            <button type="button" class="button button-ghost" id="signout-cancel"><span>{{ __('ui.fg.cancel') }}</span></button>
            <button type="button" class="button button-danger" id="signout-confirm">
                <x-icon name="logout" :size="18" />
                <span>{{ __('ui.fg.nav.sign_out') }}</span>
            </button>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (!Eftkad.requireAuth()) return;

        Eftkad.initChrome();

        // Header, menu and role-based links come from the cached user; the cache is refreshed from the
        // server once each time the app is opened (text size changed on another device, new role...).
        function paintUser(user) {
            if (!user) return;
            // The users page is for admins and above; plain users never see the link.
            if (user.role && ['admin', 'superadmin', 'owner'].indexOf(user.role.value) !== -1) {
                document.querySelectorAll('[data-managers-only]').forEach(function (el) { el.classList.remove('hidden'); });
            }
            var name = user.name || user.membership_code || '';
            var first = name.trim().split(/\s+/)[0];
            if (first) {
                document.getElementById('topbar-greeting').textContent = UI_TEXT.fg.greeting.replace(':name', first);
            }
            document.getElementById('profile-name').textContent = name;
            document.getElementById('profile-type').textContent = (user.type && user.type.name) ? user.type.name : '';
        }
        paintUser(Eftkad.user());
        Eftkad.syncUser().then(paintUser);

        // Profile icon: a small menu with the profile page and sign out.
        var profileToggle = document.getElementById('profile-toggle');
        var profilePop = document.getElementById('profile-pop');
        function setProfileMenu(open) {
            profilePop.classList.toggle('hidden', !open);
            profileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        profileToggle.addEventListener('click', function (e) { e.stopPropagation(); setProfileMenu(profilePop.classList.contains('hidden')); });
        profilePop.addEventListener('click', function () { setProfileMenu(false); });
        document.addEventListener('click', function () { setProfileMenu(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setProfileMenu(false); });

        // Bottom bar "More": a sheet with the pages that don't fit in the bar.
        var moreToggle = document.getElementById('more-toggle');
        var moreSheet = document.getElementById('more-sheet');
        function setMoreSheet(open) {
            moreSheet.classList.toggle('open', open);
            moreToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        moreToggle.addEventListener('click', function () { setMoreSheet(!moreSheet.classList.contains('open')); });
        moreSheet.querySelectorAll('[data-more-close]').forEach(function (el) {
            el.addEventListener('click', function () { setMoreSheet(false); });
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMoreSheet(false); });

        // Badge on the Home tab: how many visits are new for me (assigned or shared, not opened yet).
        Eftkad.homeData().then(function (res) {
            var d = res && res.ok && res.data && res.data.data;
            var n = d && d.new ? d.new.length : 0;
            if (!n) return;
            document.querySelectorAll('[data-nav-key="home"]').forEach(function (a) {
                (a.querySelector('.bottom-icon') || a).insertAdjacentHTML('beforeend', '<span class="nav-badge">' + (n > 9 ? '9+' : n) + '</span>');
            });
        }).catch(function () {});

        // Badge on Regular calls (and on More, where the link sits on phones): my calls due today.
        Eftkad.callsSummary().then(function (res) {
            var s = res && res.ok && res.data && res.data.data;
            var n = s ? s.mine_due : 0;
            if (!n) return;
            var badge = '<span class="nav-badge">' + (n > 9 ? '9+' : n) + '</span>';
            document.querySelectorAll('[data-nav-key="calls"]').forEach(function (a) {
                (a.querySelector('.more-icon') || a).insertAdjacentHTML('beforeend', badge);
            });
            var more = document.querySelector('#more-toggle .bottom-icon');
            if (more) more.insertAdjacentHTML('beforeend', badge);
        }).catch(function () {});

        // Signing out always asks first (the sidebar and the profile menu both land here).
        var signoutModal = document.getElementById('signout-modal');
        function setSignoutModal(open) {
            signoutModal.classList.toggle('hidden', !open);
            if (open) document.getElementById('signout-cancel').focus();
        }
        document.getElementById('signout-backdrop').addEventListener('click', function () { setSignoutModal(false); });
        document.getElementById('signout-cancel').addEventListener('click', function () { setSignoutModal(false); });
        document.getElementById('signout-confirm').addEventListener('click', function () {
            this.disabled = true;
            Eftkad.logout();
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setSignoutModal(false); });

        document.querySelectorAll('[data-signout]').forEach(function (b) {
            b.addEventListener('click', function (e) { e.preventDefault(); setSignoutModal(true); });
        });

        setupInstallBanner();
        setupInstallButton();
        Eftkad.enhanceSelects();
        Eftkad.initPullToRefresh();

        try {
            var msg = sessionStorage.getItem('eftkad_toast');
            if (msg) { sessionStorage.removeItem('eftkad_toast'); Eftkad.toast(msg); }
        } catch (e) {}
    });

    // Pull-to-refresh: drag down while the page is at the very top, release past the threshold to
    // reload. The browser's own gesture is disabled (overscroll-behavior), so this replaces it.
    // A page can supply its own refresh by setting window.EftkadRefresh = function () { ... }.
    Eftkad.initPullToRefresh = function () {
        // Phone-sized screens: the native app, the installed PWA (no reload button) and phone browsers,
        // whose own pull-to-refresh app.css switches off with overscroll-behavior at the same width.
        var native = window.Capacitor && typeof window.Capacitor.isNativePlatform === 'function' && window.Capacitor.isNativePlatform();
        if (!native && !Eftkad.isStandalone() && !window.matchMedia('(max-width: 820px)').matches) return;

        var THRESHOLD = 70, MAX = 120;
        var ring = document.createElement('div');
        ring.className = 'ptr';
        ring.innerHTML = '<span class="ptr-ring"></span>';
        document.body.appendChild(ring);
        var spinner = ring.firstChild;

        var startY = 0, startX = 0, pull = 0, tracking = false, busy = false, armed = false;

        function blocked(target) {
            return target.closest('.select-menu, .sheet-wrap.open, .modal-wrap:not(.hidden), textarea, input');
        }
        function render(p) {
            ring.style.transform = 'translateY(' + (p - 52) + 'px)';
            ring.style.opacity = Math.min(1, p / 40);
            spinner.style.transform = 'rotate(' + (p * 4) + 'deg)';
        }
        function reset() {
            ring.classList.remove('is-loading');
            ring.classList.add('is-settling');
            render(0);
            setTimeout(function () { ring.classList.remove('is-settling'); ring.style.opacity = 0; }, 250);
        }

        document.addEventListener('touchstart', function (e) {
            if (busy || e.touches.length !== 1 || window.scrollY > 0 || blocked(e.target)) { tracking = false; return; }
            tracking = true; armed = false; pull = 0;
            startY = e.touches[0].clientY; startX = e.touches[0].clientX;
            ring.classList.remove('is-settling');
        }, { passive: true });

        document.addEventListener('touchmove', function (e) {
            if (!tracking || busy) return;
            var dy = e.touches[0].clientY - startY;
            var dx = e.touches[0].clientX - startX;
            if (dy <= 0 || Math.abs(dx) > dy || window.scrollY > 0) { if (pull) { pull = 0; render(0); } if (dy <= 0) tracking = false; return; }
            if (e.cancelable) e.preventDefault();
            pull = Math.min(MAX, dy * 0.5);
            render(pull);
            armed = pull >= THRESHOLD;
        }, { passive: false });

        function end() {
            if (!tracking) return;
            tracking = false;
            if (pull >= THRESHOLD && !busy) {
                busy = true;
                ring.classList.add('is-loading', 'is-settling');
                render(THRESHOLD * 0.8);
                if (typeof window.EftkadRefresh === 'function') {
                    Promise.resolve(window.EftkadRefresh()).catch(function () {}).then(function () { busy = false; reset(); });
                } else {
                    setTimeout(function () { window.location.reload(); }, 250);
                }
            } else if (pull > 0) {
                reset();
            }
            pull = 0;
        }
        document.addEventListener('touchend', end, { passive: true });
        document.addEventListener('touchcancel', end, { passive: true });
    };

    // Custom dropdowns. The browser's own <select> list can't be themed (white popup on the
    // dark theme, huge font on phones), so every `.input-shell select` gets a themed trigger
    // and menu. The real <select> stays in the DOM and stays the source of truth: reading or
    // setting .value, `change` listeners and form code all keep working untouched.
    Eftkad.enhanceSelects = function () {
        var menu = null;
        var openFor = null;

        function closeMenu() {
            if (!menu) return;
            menu.remove();
            menu = null;
            if (openFor) { openFor.shell.classList.remove('is-open'); openFor.trigger.setAttribute('aria-expanded', 'false'); }
            openFor = null;
        }

        function labelOf(select) {
            var opt = select.options[select.selectedIndex];
            return opt ? opt.textContent : '';
        }

        function sync(c) {
            var opt = c.select.options[c.select.selectedIndex];
            var empty = !opt || opt.value === '';
            c.trigger.textContent = labelOf(c.select);
            c.trigger.classList.toggle('is-placeholder', empty);
        }

        // Sits under the field (or above it when there is no room); re-run on scroll/resize so it follows the field.
        function place() {
            if (!menu || !openFor) return;
            var r = openFor.shell.getBoundingClientRect();
            var below = window.innerHeight - r.bottom - 12;
            var h = Math.min(menu.scrollHeight, 256);
            var up = below < h && r.top > below;
            menu.style.minWidth = r.width + 'px';
            menu.style.maxWidth = Math.max(r.width, 280) + 'px';
            menu.style.maxHeight = Math.max(120, Math.min(256, up ? r.top - 12 : below)) + 'px';
            var left = document.documentElement.dir === 'rtl' ? r.right - menu.offsetWidth : r.left;
            menu.style.left = Math.max(8, Math.min(left, window.innerWidth - menu.offsetWidth - 8)) + 'px';
            menu.style.top = up ? (r.top - menu.offsetHeight - 6) + 'px' : (r.bottom + 6) + 'px';
        }

        function openMenu(c) {
            closeMenu();
            if (c.select.disabled) return;
            menu = document.createElement('div');
            menu.className = 'select-menu';
            menu.setAttribute('role', 'listbox');
            Array.prototype.forEach.call(c.select.options, function (o, i) {
                var item = document.createElement('div');
                var chosen = i === c.select.selectedIndex;
                item.className = 'select-option' + (chosen ? ' selected' : '') + (o.disabled ? ' disabled' : '') + (o.value === '' ? ' is-placeholder' : '');
                item.setAttribute('role', 'option');
                item.dataset.index = i;
                item.innerHTML = '<span></span>' + (chosen ? Eftkad.icon('check', 16) : '');
                item.firstChild.textContent = o.textContent;
                item.dataset.search = normalize(o.textContent + ' ' + o.value);
                menu.appendChild(item);
            });
            document.body.appendChild(menu);

            openFor = c;
            var search = c.select.hasAttribute('data-searchable') ? addSearch(c) : null;
            place();

            var sel = menu.querySelector('.selected');
            // Scroll inside the menu only; scrollIntoView would scroll the page and trip the close-on-scroll rule below.
            if (sel) menu.scrollTop = Math.max(0, sel.offsetTop - menu.clientHeight / 2 + sel.offsetHeight / 2);
            if (search) search.focus({ preventScroll: true });

            // Keeps focus on the trigger when picking an option, but lets the search box take focus.
            menu.addEventListener('mousedown', function (e) { if (e.target !== search) e.preventDefault(); });
            menu.addEventListener('click', function (e) {
                var item = e.target.closest('.select-option');
                if (!item || item.classList.contains('disabled')) return;
                c.select.selectedIndex = parseInt(item.dataset.index, 10);
                c.select.dispatchEvent(new Event('change', { bubbles: true }));
                sync(c);
                closeMenu();
                c.trigger.focus();
            });

            c.shell.classList.add('is-open');
            c.trigger.setAttribute('aria-expanded', 'true');
        }

        // Case-insensitive, and Arabic letter variants match each other (أ/إ/آ = ا, ة = ه, ى = ي, no diacritics).
        function normalize(text) {
            return String(text).toLowerCase()
                .replace(/[ً-ْـ]/g, '')
                .replace(/[أإآ]/g, 'ا')
                .replace(/ة/g, 'ه')
                .replace(/ى/g, 'ي')
                .trim();
        }

        // A search box pinned to the top of the menu (selects marked data-searchable): typing narrows
        // the options by name or code; Enter picks the first match.
        function addSearch(c) {
            var T = (window.UI_TEXT && UI_TEXT.common) || {};
            var box = document.createElement('div');
            box.className = 'select-search';
            // type=text + inputmode: phones still show a search key, without the forms plugin's
            // blue focus ring and the native clear button that type=search brings.
            box.innerHTML = '<input type="text" inputmode="search" enterkeyhint="search" autocomplete="off" autocorrect="off" spellcheck="false" />';
            var input = box.firstChild;
            input.placeholder = T.search || 'Search';
            var empty = document.createElement('div');
            empty.className = 'select-empty hidden';
            empty.textContent = T.no_results || 'No results found';
            menu.insertBefore(box, menu.firstChild);
            menu.appendChild(empty);
            // Fixed size while filtering, so the menu doesn't jump around as the list shrinks.
            menu.style.height = Math.min(menu.scrollHeight, 256) + 'px';

            input.addEventListener('input', function () {
                var q = normalize(input.value);
                var shown = 0;
                menu.querySelectorAll('.select-option').forEach(function (item) {
                    // The "all / choose" placeholder only shows while nothing is typed.
                    var match = q === '' || (!item.classList.contains('is-placeholder') && item.dataset.search.indexOf(q) !== -1);
                    item.classList.toggle('hidden', !match);
                    if (match) shown++;
                });
                empty.classList.toggle('hidden', shown > 0);
                menu.scrollTop = 0;
            });
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') { closeMenu(); c.trigger.focus(); }
                else if (e.key === 'Enter') {
                    e.preventDefault();
                    var first = menu.querySelector('.select-option:not(.hidden):not(.disabled)');
                    if (first) first.click();
                }
            });

            return input;
        }

        function move(c, dir) {
            var s = c.select, i = s.selectedIndex;
            do { i += dir; } while (i >= 0 && i < s.options.length && s.options[i].disabled);
            if (i < 0 || i >= s.options.length) return;
            s.selectedIndex = i;
            s.dispatchEvent(new Event('change', { bubbles: true }));
            sync(c);
        }

        function enhance(select) {
            if (select.dataset.enhanced) return;
            var shell = select.closest('.input-shell');
            if (!shell) return;
            select.dataset.enhanced = '1';
            shell.classList.add('is-enhanced');

            var trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'select-trigger';
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.setAttribute('aria-expanded', 'false');
            select.tabIndex = -1;
            select.setAttribute('aria-hidden', 'true');
            shell.insertBefore(trigger, select);

            var c = { select: select, shell: shell, trigger: trigger };
            sync(c);

            trigger.addEventListener('click', function () { openFor === c ? closeMenu() : openMenu(c); });
            trigger.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); move(c, e.key === 'ArrowDown' ? 1 : -1); }
                else if (e.key === 'Escape') closeMenu();
            });

            // Keep the trigger in step with the real select: options added later (API data),
            // and .value set from code (which does not fire any event).
            new MutationObserver(function () { sync(c); }).observe(select, { childList: true, subtree: true, attributes: true });
            var desc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
            Object.defineProperty(select, 'value', {
                get: function () { return desc.get.call(this); },
                set: function (v) { desc.set.call(this, v); sync(c); },
            });
            select.addEventListener('change', function () { sync(c); });
        }

        document.querySelectorAll('.input-shell select').forEach(enhance);
        document.addEventListener('mousedown', function (e) {
            if (menu && !menu.contains(e.target) && !(openFor && openFor.shell.contains(e.target))) closeMenu();
        });
        window.addEventListener('resize', place);
        window.addEventListener('scroll', function (e) { if (menu && !menu.contains(e.target)) place(); }, true);
    };

    // Toast: Eftkad.toast('message') shows the green confirmation pill for a moment.
    Eftkad.toast = function (message) {
        var root = document.getElementById('toast-root');
        root.innerHTML = '<div class="toast"><span>' + Eftkad.icon('check', 17) + '</span>' + Eftkad.esc(message) + '</div>';
        setTimeout(function () { root.innerHTML = ''; }, 2400);
    };

    // Install banner: shown when the browser can install the PWA (or on iOS, with
    // manual steps) and the app is not already running standalone.
    function setupInstallBanner() {
        // Temporarily off: set to true to show the banner again.
        var INSTALL_BANNER_ENABLED = false;
        if (!INSTALL_BANNER_ENABLED) return;

        var DISMISS_KEY = 'eftkad_install_dismissed';
        try { if (localStorage.getItem(DISMISS_KEY)) return; } catch (e) {}
        if (Eftkad.isStandalone()) return;

        var banner = document.getElementById('install-banner');
        var text = document.getElementById('install-text');
        var confirmBtn = document.getElementById('install-confirm');

        function show() {
            banner.classList.remove('hidden');
        }

        document.getElementById('install-dismiss').addEventListener('click', function () {
            banner.classList.add('hidden');
            try { localStorage.setItem(DISMISS_KEY, '1'); } catch (e) {}
        });
        confirmBtn.addEventListener('click', async function () {
            // No native prompt (iOS, or the browser hasn't offered one): show the manual steps instead.
            if (!Eftkad.deferredInstallPrompt) {
                text.textContent = Eftkad.isIos() ? UI_TEXT.install_prompt.text_ios : UI_TEXT.fg.install.manual;
                text.parentElement.querySelector('span').style.display = 'block';
                return;
            }
            Eftkad.deferredInstallPrompt.prompt();
            await Eftkad.deferredInstallPrompt.userChoice;
            Eftkad.deferredInstallPrompt = null;
            banner.classList.add('hidden');
        });

        // beforeinstallprompt may fire after load, so wait a moment before deciding.
        setTimeout(show, 1200);
        window.addEventListener('beforeinstallprompt', function () { setTimeout(show, 0); });
    }

    // Install icon in the top bar: on phone-sized screens, when running in the browser (not the
    // installed PWA, not the native app). Uses the browser's install prompt when it offers one;
    // otherwise (iOS, other browsers) it opens the install banner with the manual steps.
    function setupInstallButton() {
        var btn = document.getElementById('install-button');
        var native = window.Capacitor && typeof window.Capacitor.isNativePlatform === 'function' && window.Capacitor.isNativePlatform();
        if (!btn || native || Eftkad.isStandalone() || !window.matchMedia('(max-width: 820px)').matches) return;

        var banner = document.getElementById('install-banner');
        var iosSheet = document.getElementById('ios-install-sheet');
        btn.classList.remove('hidden');
        iosSheet.querySelectorAll('[data-ios-install-close]').forEach(function (el) {
            el.addEventListener('click', function () { iosSheet.classList.remove('open'); });
        });

        btn.addEventListener('click', async function () {
            if (Eftkad.deferredInstallPrompt) {
                var prompt = Eftkad.deferredInstallPrompt;
                Eftkad.deferredInstallPrompt = null;
                prompt.prompt();
                var choice = await prompt.userChoice;
                if (choice && choice.outcome === 'accepted') btn.classList.add('hidden');
                return;
            }
            if (Eftkad.isIos()) {
                iosSheet.classList.add('open');
                return;
            }
            document.getElementById('install-text').textContent = Eftkad.isIos() ? UI_TEXT.install_prompt.text_ios : UI_TEXT.fg.install.manual;
            document.getElementById('install-confirm').classList.add('hidden');
            banner.classList.remove('hidden');
        });
        document.getElementById('install-dismiss').addEventListener('click', function () { banner.classList.add('hidden'); });
        window.addEventListener('appinstalled', function () { btn.classList.add('hidden'); banner.classList.add('hidden'); });
    }
</script>
@yield('scripts')
</body>
</html>
