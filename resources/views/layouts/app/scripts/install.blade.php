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
