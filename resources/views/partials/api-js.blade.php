<script>
    // Shared client-side helpers: token storage, API fetch wrapper, locale toggle.
    // Auth is fully token/JS-driven (Sanctum token in localStorage) - there is no
    // Laravel session-based auth for these pages.
    window.Eftkad = {
        TOKEN_KEY: 'eftkad_token',
        USER_KEY: 'eftkad_user',
        LOCALE_KEY: 'eftkad_locale',

        locale() {
            return localStorage.getItem(this.LOCALE_KEY) || 'ar';
        },

        // Syncs the `lang` cookie so the server (SetLocale middleware) picks
        // the same locale on the next full page load - localStorage alone
        // is invisible to server-rendered Blade pages.
        setLocaleCookie(locale) {
            document.cookie = 'lang=' + locale + '; path=/; max-age=' + (60 * 60 * 24 * 365) + '; samesite=lax';
        },

        toggleLocale() {
            const next = this.locale() === 'ar' ? 'en' : 'ar';
            localStorage.setItem(this.LOCALE_KEY, next);
            this.setLocaleCookie(next);
            window.location.reload();
        },

        token() {
            return localStorage.getItem(this.TOKEN_KEY);
        },

        user() {
            try {
                return JSON.parse(localStorage.getItem(this.USER_KEY) || 'null');
            } catch (e) {
                return null;
            }
        },

        setAuth(token, user) {
            localStorage.setItem(this.TOKEN_KEY, token);
            localStorage.setItem(this.USER_KEY, JSON.stringify(user || null));
            // The text size is saved on the account, so signing in on a new device restores it.
            this.applyFontSize(user && user.font_size);
        },

        // Text size for readability (older users): 0 = normal, 1 = large, 2 = extra large. Also kept in
        // localStorage so partials/head-assets can apply it before first paint (html[data-font]).
        applyFontSize(level) {
            level = parseInt(level, 10) || 0;
            if (level === 1 || level === 2) document.documentElement.setAttribute('data-font', level);
            else document.documentElement.removeAttribute('data-font');
            try { localStorage.setItem('eftkad_font', String(level)); } catch (e) {}
        },

        clearAuth() {
            localStorage.removeItem(this.TOKEN_KEY);
            localStorage.removeItem(this.USER_KEY);
            sessionStorage.removeItem('eftkad_last_list');
            Object.keys(localStorage)
                .filter(function (k) { return k.indexOf(Eftkad.CACHE_PREFIX) === 0; })
                .forEach(function (k) { localStorage.removeItem(k); });
        },

        // GET with a short-lived localStorage cache, for rarely-changing
        // reference data (enums, father/servant filters) that every page
        // otherwise refetches on each navigation.
        CACHE_PREFIX: 'eftkad_cache:',
        // Hash of app/Enums: editing any enum (names, translations) changes it, so
        // browsers drop entries cached under the old version instead of showing
        // stale labels until the TTL runs out.
        CACHE_VERSION: '{{ substr(md5(implode('', array_map('file_get_contents', glob(app_path('Enums/*.php')) ?: []))), 0, 8) }}',

        async cachedApi(path, ttlMs = 10 * 60 * 1000) {
            const versioned = this.CACHE_PREFIX + this.CACHE_VERSION + ':';
            const key = versioned + this.locale() + ':' + path;
            try {
                const hit = JSON.parse(localStorage.getItem(key) || 'null');
                if (hit && Date.now() - hit.t < ttlMs) return hit.res;
            } catch (e) {}

            const res = await this.api(path);
            if (res.ok && res.data) {
                try {
                    // Remove entries left over from older versions.
                    Object.keys(localStorage)
                        .filter(function (k) { return k.indexOf(Eftkad.CACHE_PREFIX) === 0 && k.indexOf(versioned) !== 0; })
                        .forEach(function (k) { localStorage.removeItem(k); });
                    localStorage.setItem(key, JSON.stringify({ t: Date.now(), res: res }));
                } catch (e) {}
            }
            return res;
        },

        // Redirects to /login when there's no token. Call at the top of any
        // authenticated page.
        requireAuth() {
            if (!this.token()) {
                window.location.href = '/login';
                return false;
            }
            return true;
        },

        // Minimal fetch wrapper: adds Authorization + Accept-Language headers,
        // JSON-encodes plain object bodies, and normalizes the response shape.
        async api(path, opts = {}) {
            const headers = Object.assign(
                { Accept: 'application/json', 'Accept-Language': this.locale() },
                opts.headers || {}
            );

            let body = opts.body;
            if (body && typeof body === 'object' && !(body instanceof FormData)) {
                body = JSON.stringify(body);
                headers['Content-Type'] = 'application/json';
            }

            const token = this.token();
            if (token) {
                headers['Authorization'] = 'Bearer ' + token;
            }

            let res;
            try {
                res = await fetch('/api' + path, { ...opts, body, headers });
            } catch (e) {
                return { ok: false, status: 0, data: null, networkError: true };
            }

            let data = null;
            try {
                data = await res.json();
            } catch (e) {
                // no JSON body
            }

            if (res.status === 401) {
                this.clearAuth();
                window.location.href = '/login';
            }

            return { ok: res.ok, status: res.status, data };
        },

        async logout() {
            await this.api('/auth/logout', { method: 'POST' });
            this.clearAuth();
            window.location.href = '/login';
        },

        // PWA install: the browser fires beforeinstallprompt asynchronously
        // (any time before or after DOMContentLoaded), so this listener is
        // registered eagerly, here, on every page - not inside a page's own
        // DOMContentLoaded handler, or the event could be missed.
        INSTALL_FLAG_KEY: 'eftkad_show_install_prompt',
        deferredInstallPrompt: null,

        markShowInstallPromptAfterLogin() {
            sessionStorage.setItem(this.INSTALL_FLAG_KEY, '1');
        },

        isStandalone() {
            return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        },

        isIos() {
            return /iphone|ipad|ipod/i.test(window.navigator.userAgent);
        },
    };

    // Shared view helpers: inline SVG icons (same set as the icon Blade component),
    // HTML escaping, avatar initials, dark/light theme and a locale setter.
    Eftkad.ICONS = @json(include resource_path('icons.php'));

    Eftkad.icon = function (name, size) {
        size = size || 20;
        return '<svg class="icon" width="' + size + '" height="' + size + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (Eftkad.ICONS[name] || '') + '</svg>';
    };

    Eftkad.esc = function (str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    };

    Eftkad.initials = function (name) {
        var words = String(name || '?').trim().split(/\s+/);
        if (words.length > 1) return (words[0].charAt(0) + words[1].charAt(0)).toUpperCase();
        return words[0].slice(0, 2).toUpperCase();
    };

    Eftkad.setLocale = function (locale) {
        if (Eftkad.locale() === locale) return;
        localStorage.setItem(Eftkad.LOCALE_KEY, locale);
        Eftkad.setLocaleCookie(locale);
        window.location.reload();
    };

    Eftkad.toggleTheme = function () {
        var dark = document.documentElement.classList.toggle('dark');
        try { localStorage.setItem('eftkad_theme', dark ? 'dark' : 'light'); } catch (e) {}
        // iOS app shell: tell the native side so it can switch the status bar text colour.
        try { window.webkit.messageHandlers.eftkad.postMessage({ type: 'theme', dark: dark }); } catch (e) {}
        // Keep the phone's status bar / browser chrome in step with the theme.
        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', dark ? '#1c2428' : '#faf9f6');
        document.querySelectorAll('[data-theme-icon]').forEach(function (el) {
            el.innerHTML = Eftkad.icon(dark ? 'sun' : 'moon');
        });
    };

    // Text size for readability (older users): 0 = normal, 1 = large, 2 = extra large. The saved level
    // is applied before first paint by partials/head-assets as html[data-font]; CSS scales the root size.
    Eftkad.cycleFontSize = function () {
        var cur = parseInt(document.documentElement.getAttribute('data-font') || '0', 10) || 0;
        var next = (cur + 1) % 3;
        Eftkad.applyFontSize(next);
        // Save to the account (so other devices pick it up) and keep the cached user in step.
        var u = Eftkad.user();
        if (u) { u.font_size = next; try { localStorage.setItem(Eftkad.USER_KEY, JSON.stringify(u)); } catch (e) {} }
        Eftkad.api('/user/font-size', { method: 'PATCH', body: { font_size: next } }).catch(function () {});
        var levels = UI_TEXT.fg.font_levels || [];
        if (Eftkad.toast) Eftkad.toast(UI_TEXT.fg.font_size + ': ' + (levels[next] || ''));
    };

    // The signed-in user's data (name, type, role, font size...) is cached in localStorage and re-read
    // from the server once each time the app is opened (once per tab / web view session, while the
    // splash screen is still up). Pages read Eftkad.user() and never fetch /user themselves.
    Eftkad.saveUser = function (u) {
        if (!u || !u.id) return;
        try { localStorage.setItem(Eftkad.USER_KEY, JSON.stringify(u)); } catch (e) {}
        if (typeof u.font_size === 'number') Eftkad.applyFontSize(u.font_size);
    };

    Eftkad.syncUser = function () {
        if (Eftkad._userSync) return Eftkad._userSync;
        var synced = false;
        try { synced = !!sessionStorage.getItem('eftkad_user_synced'); } catch (e) {}
        if (synced && Eftkad.user()) {
            Eftkad._userSync = Promise.resolve(Eftkad.user());
            return Eftkad._userSync;
        }
        Eftkad._userSync = Eftkad.api('/user').then(function (res) {
            var me = res && res.ok !== false && res.data && (res.data.data || res.data);
            if (me && me.id) {
                Eftkad.saveUser(me);
                try { sessionStorage.setItem('eftkad_user_synced', '1'); } catch (e) {}
            }
            return Eftkad.user();
        }).catch(function () { return Eftkad.user(); });
        return Eftkad._userSync;
    };

    // GET /eftkads/home, shared by the nav badge (layouts/app) and the home page itself, so the
    // home page doesn't run that query twice. A failed answer is not kept, so a retry refetches.
    Eftkad.homeData = function () {
        if (!Eftkad._home) {
            Eftkad._home = Eftkad.api('/eftkads/home').then(function (res) {
                if (!res || !res.ok) Eftkad._home = null;
                return res;
            });
        }
        return Eftkad._home;
    };

    // GET /regular-calls/summary, shared by the nav badge (layouts/app) and the home page card.
    Eftkad.callsSummary = function () {
        if (!Eftkad._calls) {
            Eftkad._calls = Eftkad.api('/regular-calls/summary').then(function (res) {
                if (!res || !res.ok) Eftkad._calls = null;
                return res;
            });
        }
        return Eftkad._calls;
    };

    // Wires the AR/EN pill and the theme button (used on every page that renders them).
    Eftkad.initChrome = function () {
        document.querySelectorAll('.language-toggle button').forEach(function (b) {
            b.classList.toggle('active', b.dataset.lang === Eftkad.locale());
            b.addEventListener('click', function () { Eftkad.setLocale(b.dataset.lang); });
        });
        var dark = document.documentElement.classList.contains('dark');
        document.querySelectorAll('[data-theme-icon]').forEach(function (el) {
            el.innerHTML = Eftkad.icon(dark ? 'sun' : 'moon');
        });
        document.querySelectorAll('[data-font-toggle]').forEach(function (b) {
            b.addEventListener('click', Eftkad.cycleFontSize);
        });
        document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
            b.addEventListener('click', Eftkad.toggleTheme);
        });
    };

    // Keep the server-visible cookie in sync with localStorage even when the
    // user didn't just click the toggle (e.g. first visit after an update).
    Eftkad.setLocaleCookie(Eftkad.locale());

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        Eftkad.deferredInstallPrompt = e;
    });

    // iOS app shell only: capacitor.config.json holds the splash screen until it is hidden, and on
    // Android MainActivity does that itself after its biometric/route check. Nothing native does it
    // on iOS, so hide it as soon as the page is ready (otherwise it waits for the 10 s timeout).
    document.addEventListener('DOMContentLoaded', function () {
        try {
            if (window.Capacitor && typeof Capacitor.getPlatform === 'function' && Capacitor.getPlatform() === 'ios'
                && Capacitor.Plugins && Capacitor.Plugins.SplashScreen) {
                Capacitor.Plugins.SplashScreen.hide();
            }
        } catch (e) {}
    });

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }
</script>
