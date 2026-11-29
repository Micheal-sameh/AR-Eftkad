{{--
    DEV quick user-switcher (local development only). layouts/app.blade.php includes this only when
    config('app.dev_switcher') is on, so outside local dev none of this markup, CSS, JS or the API
    paths reach the browser. The user list is fetched from a gated endpoint when the menu opens.
--}}
<style>
    .dev-switcher { position: relative; }
    .dev-pill { display: inline-flex; align-items: center; gap: .4rem; height: 2.1rem; padding: 0 .7rem; border: 1.5px dashed #d97706; border-radius: 999px; background: color-mix(in srgb, #f59e0b 12%, transparent); color: #b45309; font-size: .72rem; font-weight: 800; letter-spacing: .08em; cursor: pointer; }
    .dev-pill:hover, .dev-pill[aria-expanded="true"] { background: color-mix(in srgb, #f59e0b 22%, transparent); }
    .dev-pill .icon { transform: rotate(90deg); transition: transform .15s; }
    .dev-pill[aria-expanded="true"] .icon { transform: rotate(-90deg); }
    .dev-dot { position: relative; width: .45rem; height: .45rem; border-radius: 50%; background: #f59e0b; }
    .dev-dot::after { content: ""; position: absolute; inset: 0; border-radius: 50%; background: #f59e0b; animation: dev-pulse 1.6s ease-out infinite; }
    @keyframes dev-pulse { from { transform: scale(1); opacity: .7; } to { transform: scale(2.6); opacity: 0; } }
    .dev-pop { width: min(21rem, calc(100vw - 2rem)); padding: .5rem; gap: .4rem; border-color: color-mix(in srgb, #f59e0b 45%, var(--border)); }
    .dev-pop .search-bar { min-height: 2.5rem; box-shadow: none; }
    .dev-list { max-height: min(22rem, 60vh); overflow-y: auto; display: flex; flex-direction: column; gap: .1rem; }
    .dev-pop .dev-user { display: grid; grid-template-columns: auto 1fr; align-items: center; gap: .65rem; padding: .5rem .6rem; }
    .dev-user.is-current { background: color-mix(in srgb, #f59e0b 12%, transparent); }
    .dev-user-text { min-width: 0; display: flex; flex-direction: column; gap: .1rem; }
    .dev-user-text strong { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .82rem; }
    .dev-user-text small { color: var(--ink-faint); font-size: .68rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .dev-empty { padding: .9rem; text-align: center; color: var(--ink-faint); font-size: .78rem; }
    .dev-pop .icon { pointer-events: none; }
    @media (prefers-reduced-motion: reduce) { .dev-dot::after { animation: none; } }
</style>

<div class="dev-switcher">
    <button type="button" class="dev-pill" id="dev-switch-toggle" aria-haspopup="listbox" aria-expanded="false" title="Switch user (local dev only)">
        <span class="dev-dot"></span>DEV<x-icon name="chevron" :size="14" />
    </button>
    <div class="menu-pop dev-pop hidden" id="dev-switch-pop">
        <div class="search-bar">
            <x-icon name="search" :size="17" />
            <input id="dev-switch-search" type="search" placeholder="Search name, email or code…" aria-label="Search users" autocomplete="off" />
        </div>
        <div class="dev-list" id="dev-switch-list" role="listbox" aria-label="Users"></div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var toggle = document.getElementById('dev-switch-toggle');
        var pop = document.getElementById('dev-switch-pop');
        var search = document.getElementById('dev-switch-search');
        var list = document.getElementById('dev-switch-list');
        var users = null;
        var loading = null;

        function setOpen(open) {
            pop.classList.toggle('hidden', !open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (!open) return;
            search.value = '';
            search.focus();
            load().then(render);
        }

        function load() {
            if (users) return Promise.resolve();
            if (!loading) {
                list.innerHTML = '<div class="dev-empty">Loading…</div>';
                loading = Eftkad.api('/auth/dev-switcher/users').then(function (res) {
                    if (res && res.ok && res.data) users = res.data.data || [];
                    else list.innerHTML = '<div class="dev-empty">Could not load users.</div>';
                }).finally(function () { loading = null; });
            }
            return loading;
        }

        function render() {
            if (!users) return;
            var q = search.value.trim().toLowerCase();
            var me = Eftkad.user();
            var shown = users.filter(function (u) {
                return !q || [u.name, u.email, u.membership_code].some(function (v) { return (v || '').toLowerCase().indexOf(q) !== -1; });
            });
            if (!shown.length) { list.innerHTML = '<div class="dev-empty">No users found</div>'; return; }
            list.innerHTML = shown.map(function (u) {
                var current = me && String(me.id) === String(u.id);
                return '<button type="button" role="option" class="dev-user' + (current ? ' is-current' : '') + '" data-id="' + u.id + '"' + (current ? ' aria-selected="true"' : '') + '>'
                    + '<span class="person-avatar small">' + Eftkad.esc(Eftkad.initials(u.name)) + '</span>'
                    + '<span class="dev-user-text"><strong>' + Eftkad.esc(u.name || '—') + '</strong>'
                    + '<small>' + Eftkad.esc(u.role_label) + (u.membership_code ? ' · <span dir="ltr">' + Eftkad.esc(u.membership_code) + '</span>' : '') + '</small></span>'
                    + '</button>';
            }).join('');
        }

        async function switchTo(id) {
            list.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
            var res = await Eftkad.api('/auth/dev-switcher/switch', { method: 'POST', body: { user_id: id } });
            var d = res && res.ok && res.data && res.data.data;
            if (!d || !d.token) {
                list.querySelectorAll('button').forEach(function (b) { b.disabled = false; });
                if (Eftkad.toast) Eftkad.toast('Could not switch user');
                return;
            }
            // Drop the previous user's cached data, then sign in as the new one (already fresh: no /user refetch).
            Eftkad.clearAuth();
            Eftkad.setAuth(d.token, d.user);
            try { sessionStorage.setItem('eftkad_user_synced', '1'); } catch (e) {}
            window.location.href = '/visits';
        }

        toggle.addEventListener('click', function (e) { e.stopPropagation(); setOpen(pop.classList.contains('hidden')); });
        pop.addEventListener('click', function (e) {
            e.stopPropagation();
            var row = e.target.closest('.dev-user');
            if (row && !row.disabled) switchTo(parseInt(row.dataset.id, 10));
        });
        search.addEventListener('input', render);
        document.addEventListener('click', function () { setOpen(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pop.classList.contains('hidden')) { setOpen(false); toggle.focus(); } });
    });
</script>
