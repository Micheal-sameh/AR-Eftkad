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
