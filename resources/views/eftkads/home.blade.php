@extends('layouts.app')

@php($uiSections = ['common', 'visits'])

@php($activeNav = 'home')

@section('title', __('ui.fg.home.title') . ' - Eftkad')

@section('content')
<div class="page-content">
    <div class="page-heading">
        <div>
            <div class="eyebrow">{{ __('ui.fg.home.eyebrow') }}</div>
            <div class="page-title">{{ __('ui.fg.home.title') }}</div>
            <p>{{ __('ui.fg.home.subtitle') }}</p>
        </div>
        <div class="home-heading-end">
            <a href="/visits/create" class="button button-primary desktop-only-flex">
                <x-icon name="plus" :size="18" />
                <span>{{ __('ui.fg.visits.new_visit') }}</span>
            </a>
            <button type="button" class="home-icon-btn" id="home-icon-open" aria-label="{{ __('ui.fg.home.icon_alt') }}">
                <img class="home-icon" src="/images/theotokos.jpg" width="553" height="553" alt="" />
            </button>
        </div>
    </div>

    {{-- Tapping the icon shows it full size; tap anywhere or press Escape to close. --}}
    <div class="icon-zoom hidden" id="icon-zoom" role="dialog" aria-modal="true" aria-label="{{ __('ui.fg.home.icon_alt') }}">
        <img src="/images/theotokos.jpg" width="553" height="553" alt="{{ __('ui.fg.home.icon_alt') }}" />
    </div>

    <div class="feed-error hidden" id="home-error" role="alert">
        <span><x-icon name="alert" :size="19" /></span>
        <div>
            <strong>{{ __('ui.fg.visits.error_title') }}</strong>
            <small>{{ __('ui.fg.visits.error_hint') }}</small>
        </div>
        <button type="button" class="button button-secondary" id="home-retry"><span>{{ __('ui.fg.visits.retry') }}</span></button>
    </div>

    <div id="home-loading" aria-label="Loading">
        <span class="sk sk-heading"></span>
        <div class="visits-grid">@include('partials.skeleton-cards', ['count' => 2])</div>
        <span class="sk sk-heading"></span>
        <div class="visits-grid">@include('partials.skeleton-cards', ['count' => 4])</div>
    </div>

    {{-- Regular calls: shown only when there is something for this person (calls due, or a leader with families waiting). --}}
    <a href="/calls" class="calls-card hidden" id="calls-card">
        <strong><x-icon name="phone" :size="18" />{{ __('ui.fg.calls.home_title') }}</strong>
        <span class="calls-card-stats" id="calls-card-stats"></span>
        <span class="section-link">{{ __('ui.fg.calls.home_open') }}</span>
    </a>

    <div id="home-content" class="hidden">
        <div class="list-heading">
            <strong>{{ __('ui.fg.home.new_heading') }}</strong>
            <span id="new-count"></span>
        </div>
        <div class="visits-grid compact" id="new-grid"></div>
        <div class="empty-state compact hidden" id="new-empty">
            <div class="empty-icon"><x-icon name="check" :size="16" /></div>
            <strong>{{ __('ui.fg.home.new_empty') }}</strong>
        </div>

        <div class="list-heading" style="margin-top: 1.6rem">
            <strong>{{ __('ui.fg.home.recent_heading') }}</strong>
            <a href="/visits/all" class="section-link">{{ __('ui.fg.home.see_all') }}</a>
        </div>
        <div class="visits-grid" id="recent-grid"></div>
        <div class="empty-state hidden" id="recent-empty">
            <div class="empty-icon"><x-icon name="calendar" :size="30" /></div>
            <strong>{{ __('ui.fg.visits.empty_title') }}</strong>
            <span>{{ __('ui.fg.visits.empty_text') }}</span>
            <a href="/visits/create" class="button button-primary">
                <x-icon name="plus" :size="18" />
                <span>{{ __('ui.fg.visits.new_visit') }}</span>
            </a>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@include('eftkads.partials.share-sheet')
<script>
    const TYPE_TONE = { 1: 'gold', 2: 'blue' }; // 1=Call, 2=Home
    const memberNames = {};
    const $ = function (id) { return document.getElementById(id); };

    function personName(code) {
        if (!code) return UI_TEXT.common.dash;
        return memberNames[code] || code;
    }

    function renderCard(v) {
        const e = Eftkad.esc;
        const tone = TYPE_TONE[(v.type || {}).value] || 'blue';
        const needs = (v.needs || []).map(function (n) { return n.name; }).join(' • ');
        const place = v.location || v.correspondence_address || '';
        const reason = v.new_reason
            ? `<span class="badge badge-green">${e(v.new_reason === 'shared' ? UI_TEXT.fg.home.reason_shared : UI_TEXT.fg.home.reason_assigned)}</span>`
            : '';
        return `
        <a href="/visits/${v.id}" class="visit-card">
            <div class="visit-card-top">
                <div class="member-avatar">${e((v.membership_code || '?').replace(/[^A-Za-z0-9؀-ۿ]/g, '').slice(0, 2).toUpperCase())}</div>
                <div class="visit-title">
                    <strong>${e(v.membership_code)}</strong>
                    ${place ? `<span dir="auto">${e(place)}</span>` : ''}
                </div>
                ${reason}${v.type ? `<span class="badge badge-${tone}">${e(v.type.name)}</span>` : ''}
                <button type="button" class="icon-button" data-share="${v.id}" aria-label="${e(UI_TEXT.fg.visits.share)}">${Eftkad.icon('share', 18)}</button>
            </div>
            <div class="visit-meta">
                <span>${Eftkad.icon('calendar', 16)}${e(v.date)}</span>
                <span>${Eftkad.icon('cross', 16)}${e(personName(v.father_membership_code))}</span>
                <span>${Eftkad.icon('user', 16)}${e(personName(v.servant_membership_code))}</span>
            </div>
            <div class="needs-line ${needs ? '' : 'muted'}">
                <span class="needs-dot"></span>
                <span>${e(needs || UI_TEXT.visits.no_needs_noted)}</span>
                ${Eftkad.icon('chevron', 18)}
            </div>
        </a>`;
    }

    async function loadHome() {
        $('home-error').classList.add('hidden');
        $('home-loading').classList.remove('hidden');

        // Both requests run in parallel; cards are still rendered only once the names are known.
        const [dir, res] = await Promise.all([Eftkad.cachedApi('/settings/filters'), Eftkad.homeData()]);
        if (dir.ok && dir.data) {
            const d = dir.data.data || {};
            (d.former || []).concat(d.fathers || [], d.servants || []).forEach(function (p) { memberNames[p.membership_code] = p.name; });
        }

        $('home-loading').classList.add('hidden');
        if (!res.ok || !res.data || !res.data.data) {
            $('home-error').classList.remove('hidden');
            return;
        }

        const fresh = res.data.data.new || [];
        const recent = res.data.data.recent || [];
        $('new-grid').innerHTML = fresh.map(renderCard).join('');
        $('new-count').textContent = fresh.length ? UI_TEXT.fg.visits.count.replace(':n', fresh.length) : '';
        $('new-empty').classList.toggle('hidden', fresh.length > 0);
        $('recent-grid').innerHTML = recent.map(renderCard).join('');
        $('recent-empty').classList.toggle('hidden', recent.length > 0);
        $('home-content').classList.remove('hidden');
    }

    // Regular calls card: due calls for everyone; leaders also see families waiting for a servant or needing help.
    async function loadCallsCard() {
        const res = await Eftkad.callsSummary();
        const s = res.ok && res.data && res.data.data;
        if (!s) return;
        const T = UI_TEXT.fg.calls;
        const stats = [];
        if (s.mine_due) stats.push(['rose', T.home_due, s.mine_due]);
        if (s.mine && !s.mine_due) stats.push(['blue', T.home_mine, s.mine]);
        if (s.attention) stats.push(['rose', T.home_attention, s.attention]);
        if (s.unassigned) stats.push(['gold', T.home_unassigned, s.unassigned]);
        if (!stats.length) return;
        $('calls-card-stats').innerHTML = stats.map(function (x) {
            return '<span class="badge badge-' + x[0] + '">' + Eftkad.esc(x[1]) + ': ' + x[2] + '</span>';
        }).join('');
        $('calls-card').classList.remove('hidden');
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!Eftkad.requireAuth()) return;
        loadHome();
        loadCallsCard();
        $('home-retry').addEventListener('click', loadHome);

        function setIconZoom(open) {
            $('icon-zoom').classList.toggle('hidden', !open);
            if (!open) $('home-icon-open').focus();
        }
        $('home-icon-open').addEventListener('click', function () { setIconZoom(true); });
        $('icon-zoom').addEventListener('click', function () { setIconZoom(false); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !$('icon-zoom').classList.contains('hidden')) setIconZoom(false);
        });
        // The share button sits inside the card link: open the popup instead of the visit.
        $('home-content').addEventListener('click', function (ev) {
            const b = ev.target.closest('[data-share]');
            if (!b) return;
            ev.preventDefault();
            ShareSheet.open(b.getAttribute('data-share'));
        });
    });
</script>
@endsection
