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
