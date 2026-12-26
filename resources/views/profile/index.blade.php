@extends('layouts.app')

@php($uiSections = ['common'])

@php($activeNav = 'profile')

@section('title', __('ui.fg.profile.title') . ' - Eftkad')

@section('content')
<div class="page-content form-page">
    <div class="page-heading">
        <div>
            <div class="eyebrow">{{ __('ui.fg.profile.eyebrow') }}</div>
            <div class="page-title">{{ __('ui.fg.profile.title') }}</div>
            <p>{{ __('ui.fg.profile.subtitle') }}</p>
        </div>
    </div>

    <div id="profile-loading" aria-label="Loading" aria-hidden="true">
        <div class="sk-card"><div class="sk-row"><span class="sk sk-avatar lg"></span><div class="sk-col"><span class="sk sk-line" style="width:45%;height:.9rem"></span><span class="sk sk-line" style="width:30%"></span></div></div><span class="sk sk-block"></span></div>
    </div>
    <div id="profile-error" class="state-note is-error hidden">{{ __('ui.fg.profile.error') }}</div>

    <div class="form-layout hidden" id="profile-content">
        <section class="form-section">
            <div class="modal-profile">
                <div class="person-avatar large" id="p-initials">··</div>
                <div><strong id="p-name">—</strong><span id="p-code">—</span></div>
            </div>
            <div class="form-section-heading">
                <span><x-icon name="user" :size="18" /></span>
                <div><strong>{{ __('ui.fg.profile.details') }}</strong></div>
            </div>
            <div id="p-details" class="status-grid"></div>
        </section>

        <section class="form-section">
            <div class="form-section-heading">
                <span><x-icon name="menu" :size="18" /></span>
                <div><strong>{{ __('ui.fg.profile.settings') }}</strong></div>
            </div>

            <div class="field-label">{{ __('ui.fg.profile.language') }}</div>
            <div class="chips form-chips" id="p-lang" style="margin-bottom: 1.1rem">
                <button type="button" class="chip" data-lang="ar"><span>العربية</span></button>
                <button type="button" class="chip" data-lang="en"><span>English</span></button>
            </div>

            <div class="field-label">{{ __('ui.fg.profile.theme') }}</div>
            <div class="chips form-chips" id="p-theme" style="margin-bottom: 1.1rem">
                <button type="button" class="chip" data-theme="light"><x-icon name="sun" :size="16" /><span>{{ __('ui.fg.profile.light') }}</span></button>
                <button type="button" class="chip" data-theme="dark"><x-icon name="moon" :size="16" /><span>{{ __('ui.fg.profile.dark') }}</span></button>
            </div>

            {{-- Admins and above: the app icon for everyone --}}
            <div id="p-icon-wrap" class="hidden" style="margin-bottom: 1.1rem">
                <div class="field-label">{{ __('ui.fg.profile.app_icon') }}</div>
                <div class="chips form-chips" id="p-icon">
                    <button type="button" class="chip" data-christmas="0"><span>{{ __('ui.fg.profile.icon_default') }}</span></button>
                    <button type="button" class="chip" data-christmas="1"><span>{{ __('ui.fg.profile.icon_christmas') }}</span></button>
                </div>
                <p style="color:var(--ink-faint)">{{ __('ui.fg.profile.icon_hint') }}</p>
            </div>

            <div id="p-version-wrap" class="hidden">
                <div class="field-label">{{ __('ui.fg.profile.version') }}</div>
                <div id="p-version" dir="ltr" style="color:var(--ink-faint)"></div>
            </div>
        </section>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const $ = function (id) { return document.getElementById(id); };
    const P = UI_TEXT.fg.profile;

    function row(label, value) {
        const shown = value ? Eftkad.esc(value) : '<span style="color:var(--ink-faint)">' + Eftkad.esc(P.not_set) + '</span>';
        return '<div class="status-item"><span>' + Eftkad.esc(label) + '</span><strong dir="auto">' + shown + '</strong></div>';
    }

    function renderProfile(u) {
        $('p-initials').textContent = Eftkad.initials(u.name);
        $('p-name').textContent = u.name || UI_TEXT.common.dash;
        $('p-code').textContent = u.membership_code || UI_TEXT.common.dash;
        $('p-details').innerHTML =
            row(P.name, u.name) +
            row(P.email, u.email) +
            row(P.phone, u.phone) +
            row(P.code, u.membership_code) +
            row(P.type, u.type && u.type.name) +
            row(P.role, u.role && u.role.name);
    }

    // Highlights the active language / theme chip.
    function markChoices() {
        const dark = document.documentElement.classList.contains('dark');
        document.querySelectorAll('#p-lang .chip').forEach(function (c) { c.classList.toggle('selected', c.dataset.lang === Eftkad.locale()); });
        document.querySelectorAll('#p-theme .chip').forEach(function (c) { c.classList.toggle('selected', (c.dataset.theme === 'dark') === dark); });
    }

    function markIcon(christmas) {
        document.querySelectorAll('#p-icon .chip').forEach(function (c) { c.classList.toggle('selected', (c.dataset.christmas === '1') === christmas); });
    }

    async function loadIconSwitch(u) {
        if (!u.role || ['admin', 'superadmin', 'owner'].indexOf(u.role.value) === -1) return;
        const res = await Eftkad.api('/settings/branding');
        if (!res.ok) return;
        markIcon(res.data.data.christmas_icon);
        $('p-icon-wrap').classList.remove('hidden');
    }

    async function setIcon(christmas) {
        const res = await Eftkad.api('/settings/branding', { method: 'PUT', body: { christmas_icon: christmas } });
        if (!res.ok) { Eftkad.toast(@json(__('ui.fg.profile.icon_failed'))); return; }
        markIcon(res.data.data.christmas_icon);
        // show the new logo on this page too (the address stays the same, so ask for it again)
        document.querySelectorAll('img[src^="/app-icon/"]').forEach(function (img) { img.src = img.getAttribute('src').split('?')[0] + '?t=' + Date.now(); });
        Eftkad.toast(@json(__('ui.fg.profile.icon_saved')));
    }

    // Shows the cached user straight away; the cache is refreshed once per app open (Eftkad.syncUser).
    async function loadProfile() {
        const u = await Eftkad.syncUser();
        $('profile-loading').classList.add('hidden');
        if (!u || !u.id) { $('profile-error').classList.remove('hidden'); return; }
        renderProfile(u);
        $('profile-content').classList.remove('hidden');
        loadIconSwitch(u);
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!Eftkad.requireAuth()) return;
        loadProfile();
        markChoices();

        // Installed app build (from the Android shell); a normal browser has no build number.
        let v = '';
        try { v = (window.EftkadNative && EftkadNative.appVersion && EftkadNative.appVersion()) || ''; } catch (e) {}
        if (v) {
            $('p-version').textContent = v;
            $('p-version-wrap').classList.remove('hidden');
        }

        $('p-lang').addEventListener('click', function (e) {
            const b = e.target.closest('[data-lang]');
            if (b) Eftkad.setLocale(b.dataset.lang); // reloads the page in the new language
        });
        $('p-icon').addEventListener('click', function (e) {
            const b = e.target.closest('[data-christmas]');
            if (b && !b.classList.contains('selected')) setIcon(b.dataset.christmas === '1');
        });
        $('p-theme').addEventListener('click', function (e) {
            const b = e.target.closest('[data-theme]');
            if (!b) return;
            const dark = document.documentElement.classList.contains('dark');
            if ((b.dataset.theme === 'dark') !== dark) Eftkad.toggleTheme();
            markChoices();
        });
        // The topbar theme button changes the theme too: keep the chips in step.
        document.querySelectorAll('[data-theme-toggle]').forEach(function (b) { b.addEventListener('click', markChoices); });
    });
</script>
@endsection
