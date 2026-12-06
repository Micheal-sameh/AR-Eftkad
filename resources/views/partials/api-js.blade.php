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
        CACHE_VERSION: '{{ substr(hash('sha256', implode('', array_map('file_get_contents', glob(app_path('Enums/*.php')) ?: []))), 0, 8) }}',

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
                this.reportServerError();
                return { ok: false, status: 0, data: null, networkError: true };
            }

            if (res.status >= 500) {
                this.reportServerError();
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
            // Clear the local session first: it must not depend on the network, or closing the app while
            // the request is pending would leave the token behind. The request carries the saved token
            // (keepalive lets it finish after navigation) and is only waited on briefly.
            const token = this.token();
            this.clearAuth();
            if (token) {
                const request = fetch('/api/auth/logout', {
                    method: 'POST',
                    keepalive: true,
                    headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
                }).catch(function () {});
                await Promise.race([request, new Promise(function (resolve) { setTimeout(resolve, 1500); })]);
            }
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
    Eftkad.ICONS = @json(\App\Support\Icon::all());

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

    // Only http(s) links may become an href: escaping alone lets "javascript:" URLs through.
    Eftkad.safeUrl = function (url) {
        var s = String(url || '').trim();
        return /^https?:\/\//i.test(s) ? s : '';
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

    // ---- Server down / maintenance screen ----
    // The service worker serves the cached page shell while the server is down, so the page opens but
    // every API call fails and the screen stays empty. When an API call fails with a 5xx or cannot reach
    // the server while the phone is online, ask a public endpoint whether the server is up. One broken
    // endpoint must not take the whole app down, so the screen only shows when that check fails too.
    // It then checks again every 10 s and reloads the page once the server answers.
    Eftkad.serverDown = false;
    Eftkad._serverCheck = null;

    Eftkad.checkServer = function () {
        if (!Eftkad._serverCheck) {
            Eftkad._serverCheck = fetch('/api/about?_=' + Date.now(), {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            }).then(function (r) { return r.ok; }, function () { return false; })
                .then(function (up) { Eftkad._serverCheck = null; return up; });
        }
        return Eftkad._serverCheck;
    };

    Eftkad.reportServerError = function () {
        // No internet at all is a different problem: the app shell's offline page handles it.
        if (Eftkad.serverDown || navigator.onLine === false) return;
        Eftkad.checkServer().then(function (up) {
            if (!up && navigator.onLine !== false) Eftkad.showMaintenance();
        });
    };

    Eftkad.showMaintenance = function () {
        if (Eftkad.serverDown) return;
        Eftkad.serverDown = true;

        var ar = Eftkad.locale() === 'ar';
        var T = {
            title: ar ? 'الخدمة تحت الصيانة' : 'Under maintenance',
            body: ar ? 'نعمل حالياً على تحسين الخدمة، برجاء المحاولة مرة أخرى بعد قليل.'
                : 'We are working on the service. Please try again in a little while.',
            other: ar ? 'The service is under maintenance. Please try again shortly.'
                : 'الخدمة تحت الصيانة، برجاء المحاولة بعد قليل',
            auto: ar ? 'جاري إعادة المحاولة تلقائياً…' : 'Retrying automatically…',
            retry: ar ? 'إعادة المحاولة' : 'Retry',
            checking: ar ? 'جاري التحقق…' : 'Checking…',
            still: ar ? 'الخدمة ما زالت غير متاحة' : 'The service is still unavailable',
        };

        var dark = document.documentElement.classList.contains('dark');
        var bg = dark ? '#1c2428' : '#faf9f6';
        var fg = dark ? '#e6ebee' : '#263547';
        var muted = dark ? '#9aa7b0' : '#647080';

        var el = document.createElement('div');
        el.id = 'eftkad-maintenance';
        el.setAttribute('role', 'alertdialog');
        el.setAttribute('aria-live', 'assertive');
        el.dir = ar ? 'rtl' : 'ltr';
        el.style.cssText = 'position:fixed;inset:0;z-index:2147483647;display:flex;flex-direction:column;'
            + 'align-items:center;justify-content:center;gap:14px;padding:24px;box-sizing:border-box;'
            + 'text-align:center;font-family:inherit;background:' + bg + ';color:' + fg;
        el.innerHTML =
            '<div style="width:72px;height:72px;border-radius:50%;display:flex;align-items:center;justify-content:center;'
                + 'background:' + (dark ? '#2a363c' : '#e8eef1') + ';color:#3f5d6d">' + Eftkad.icon('alert', 36) + '</div>'
            + '<h1 style="margin:0;font-size:1.4rem;font-weight:700">' + T.title + '</h1>'
            + '<p style="margin:0;max-width:340px;line-height:1.7;font-size:1rem">' + T.body + '</p>'
            + '<p dir="' + (ar ? 'ltr' : 'rtl') + '" style="margin:0;max-width:340px;line-height:1.6;font-size:.85rem;color:' + muted + '">' + T.other + '</p>'
            + '<button type="button" style="margin-top:8px;background:#3f5d6d;color:#fff;border:0;border-radius:12px;'
                + 'padding:12px 32px;font-size:1rem;font-family:inherit;cursor:pointer">' + T.retry + '</button>'
            + '<p data-status style="margin:0;font-size:.85rem;color:' + muted + '">' + T.auto + '</p>';

        var btn = el.querySelector('button');
        var status = el.querySelector('[data-status]');

        function check(manual) {
            if (manual) {
                btn.disabled = true;
                btn.style.opacity = '.6';
                btn.textContent = T.checking;
            }
            Eftkad.checkServer().then(function (up) {
                if (up) { window.location.reload(); return; }
                btn.disabled = false;
                btn.style.opacity = '';
                btn.textContent = T.retry;
                if (manual) status.textContent = T.still;
            });
        }

        btn.addEventListener('click', function () { check(true); });
        setInterval(function () { if (navigator.onLine !== false) check(false); }, 10000);
        window.addEventListener('online', function () { check(false); });
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') check(false);
        });

        // Pages call the API on DOMContentLoaded, possibly before <body> exists in odd cases.
        if (document.body) document.body.appendChild(el);
        else document.addEventListener('DOMContentLoaded', function () { document.body.appendChild(el); });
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
