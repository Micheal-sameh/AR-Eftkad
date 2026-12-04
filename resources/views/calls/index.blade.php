@extends('layouts.app')

@php($uiSections = ['common'])

@php($activeNav = 'calls')

@section('title', __('ui.fg.calls.title') . ' - Eftkad')

@section('content')
<div class="page-content">
    <div class="page-heading">
        <div>
            <div class="eyebrow">{{ __('ui.fg.calls.eyebrow') }}</div>
            <div class="page-title">{{ __('ui.fg.calls.title') }}</div>
            <p>{{ __('ui.fg.calls.subtitle') }}</p>
        </div>
    </div>

    {{-- Leaders (fathers and admins) also get the "All families" tab; servants only see their own calls. --}}
    <div class="tabs hidden" id="calls-tabs">
        <button type="button" class="active" data-scope="mine">{{ __('ui.fg.calls.tab_mine') }}<span id="count-mine">0</span></button>
        <button type="button" data-scope="all">{{ __('ui.fg.calls.tab_all') }}<span id="count-all">0</span></button>
    </div>

    <div class="chips hidden" id="calls-filters" style="margin-bottom: 1rem">
        @foreach (['active', 'unassigned', 'due', 'attention', 'closed'] as $f)
            <button type="button" class="chip {{ $f === 'active' ? 'selected' : '' }}" data-filter="{{ $f }}"><span>{{ __('ui.fg.calls.filter_'.$f) }}</span></button>
        @endforeach
    </div>

    <div class="visits-grid" id="calls-loading" aria-label="Loading">@include('partials.skeleton-cards', ['count' => 4])</div>
    <div class="feed-error hidden" id="calls-error" role="alert">
        <span><x-icon name="alert" :size="19" /></span>
        <div><strong>{{ __('ui.fg.calls.error') }}</strong></div>
        <button type="button" class="button button-secondary" id="calls-retry"><span>{{ __('ui.fg.calls.retry') }}</span></button>
    </div>
    <div class="empty-state hidden" id="calls-empty">
        <div class="empty-icon"><x-icon name="phone" :size="30" /></div>
        <strong id="calls-empty-text"></strong>
    </div>
    <div class="visits-grid" id="calls-grid"></div>

    {{-- Assign a servant and how often to call. --}}
    <div class="modal-wrap hidden" id="assign-modal" role="dialog" aria-modal="true" aria-labelledby="assign-title">
        <div class="modal-backdrop" data-close></div>
        <div class="modal">
            <div class="section-header">
                <div class="section-title" id="assign-title">{{ __('ui.fg.calls.assign_title') }}</div>
                <button type="button" class="icon-button" data-close aria-label="Close"><x-icon name="close" /></button>
            </div>
            <div class="inline-error hidden" id="assign-error" style="margin-bottom:.85rem"><x-icon name="alert" :size="16" /><span></span></div>
            <div class="sheet-fields">
                <label class="field">
                    <span class="field-label">{{ __('ui.fg.calls.servant') }} *</span>
                    <span class="input-shell"><select id="assign-servant"></select><x-icon name="chevron" :size="16" /></span>
                </label>
                <div class="field">
                    <span class="field-label">{{ __('ui.fg.calls.frequency') }} *</span>
                    <div class="chips" id="assign-frequency">
                        <button type="button" class="chip" data-days="3"><span>{{ __('ui.fg.calls.every_3') }}</span></button>
                        <button type="button" class="chip" data-days="7"><span>{{ __('ui.fg.calls.every_7') }}</span></button>
                    </div>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="button button-ghost" data-close><span>{{ __('ui.fg.calls.cancel') }}</span></button>
                <button type="button" class="button button-primary" id="assign-save"><x-icon name="check" :size="18" /><span>{{ __('ui.fg.calls.save') }}</span></button>
            </div>
        </div>
    </div>

    {{-- Log a call: how it went and an optional note. --}}
    <div class="modal-wrap hidden" id="log-modal" role="dialog" aria-modal="true" aria-labelledby="log-title">
        <div class="modal-backdrop" data-close></div>
        <div class="modal">
            <div class="section-header">
                <div class="section-title" id="log-title">{{ __('ui.fg.calls.log_title') }}</div>
                <button type="button" class="icon-button" data-close aria-label="Close"><x-icon name="close" /></button>
            </div>
            <div class="inline-error hidden" id="log-error" style="margin-bottom:.85rem"><x-icon name="alert" :size="16" /><span></span></div>
            <div class="sheet-fields">
                <div class="chips" id="log-outcome">
                    <button type="button" class="chip" data-outcome="answered"><span>{{ __('ui.fg.calls.outcome_answered') }}</span></button>
                    <button type="button" class="chip" data-outcome="no_answer"><span>{{ __('ui.fg.calls.outcome_no_answer') }}</span></button>
                    <button type="button" class="chip" data-outcome="needs_help"><span>{{ __('ui.fg.calls.outcome_needs_help') }}</span></button>
                </div>
                <label class="field">
                    <span class="field-label">{{ __('ui.fg.calls.note') }}</span>
                    <textarea id="log-note" class="textarea" rows="3" maxlength="2000" placeholder="{{ __('ui.fg.calls.note_placeholder') }}"></textarea>
                </label>
            </div>
            <div class="modal-actions">
                <button type="button" class="button button-ghost" data-close><span>{{ __('ui.fg.calls.cancel') }}</span></button>
                <button type="button" class="button button-primary" id="log-save"><x-icon name="check" :size="18" /><span>{{ __('ui.fg.calls.save') }}</span></button>
            </div>
        </div>
    </div>

    <div class="modal-wrap hidden" id="history-modal" role="dialog" aria-modal="true" aria-labelledby="history-title">
        <div class="modal-backdrop" data-close></div>
        <div class="modal">
            <div class="section-header">
                <div class="section-title" id="history-title">{{ __('ui.fg.calls.history_title') }}</div>
                <button type="button" class="icon-button" data-close aria-label="Close"><x-icon name="close" /></button>
            </div>
            <div class="call-history" id="history-list"></div>
        </div>
    </div>

    <div class="modal-wrap hidden" id="close-modal" role="alertdialog" aria-modal="true" aria-labelledby="close-title">
        <div class="modal-backdrop" data-close></div>
        <div class="modal signout-modal">
            <div class="signout-icon"><x-icon name="phone" :size="24" /></div>
            <div class="section-title" id="close-title">{{ __('ui.fg.calls.close_title') }}</div>
            <p class="signout-text">{{ __('ui.fg.calls.close_text') }}</p>
            <div class="modal-actions">
                <button type="button" class="button button-ghost" data-close><span>{{ __('ui.fg.calls.cancel') }}</span></button>
                <button type="button" class="button button-danger" id="close-confirm"><span>{{ __('ui.fg.calls.close') }}</span></button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const T = UI_TEXT.fg.calls;
    const $ = function (id) { return document.getElementById(id); };
    const e = Eftkad.esc;
    const names = {};
    let servants = [];
    let isLeader = false;
    let scope = 'mine';
    let filter = 'active';
    let calls = [];
    let current = null; // the call a modal is open for

    function personName(code) { return names[code] || code; }
    function findCall(id) { return calls.find(function (c) { return String(c.id) === String(id); }); }

    function dueBadge(c) {
        if (c.status === 'closed') return `<span class="badge badge-neutral">${e(T.closed)}</span>`;
        if (!c.servant_membership_code) return `<span class="badge badge-gold">${e(T.unassigned)}</span>`;
        if (c.days_overdue === null) return '';
        if (c.days_overdue > 0) return `<span class="badge badge-rose">${e(T.overdue.replace(':n', c.days_overdue))}</span>`;
        if (c.days_overdue === 0) return `<span class="badge badge-gold">${e(T.due_today)}</span>`;
        return '';
    }

    function renderCard(c) {
        const active = c.status === 'active';
        const mine = c.servant_membership_code && c.servant_membership_code === (Eftkad.user() || {}).membership_code;
        const canLog = active && c.servant_membership_code && (mine || isLeader);
        const freq = c.frequency_days === 3 ? T.every_3 : (c.frequency_days === 7 ? T.every_7 : '');
        const last = c.last_log;
        const lastText = last ? (T['outcome_' + last.outcome] || last.outcome) + (last.note ? ' — ' + last.note : '') : '';

        const actions = [];
        if (canLog) actions.push(`<button type="button" class="button button-primary" data-act="log" data-id="${c.id}">${Eftkad.icon('phone', 16)}<span>${e(T.log)}</span></button>`);
        if (isLeader && active) actions.push(`<button type="button" class="button button-secondary" data-act="assign" data-id="${c.id}">${Eftkad.icon('user', 16)}<span>${e(c.servant_membership_code ? T.reassign : T.assign)}</span></button>`);
        if (isLeader && c.needs_attention) actions.push(`<button type="button" class="button button-secondary" data-act="handled" data-id="${c.id}">${Eftkad.icon('check', 16)}<span>${e(T.mark_handled)}</span></button>`);
        actions.push(`<button type="button" class="button button-ghost" data-act="history" data-id="${c.id}">${Eftkad.icon('clock', 16)}<span>${e(T.history)}</span></button>`);
        if (c.eftkad_id) actions.push(`<a class="button button-ghost" href="/visits/${c.eftkad_id}">${Eftkad.icon('external', 16)}<span>${e(T.open_visit)}</span></a>`);
        if (Eftkad.safeUrl(c.location_url)) actions.push(`<a class="button button-ghost" href="${e(Eftkad.safeUrl(c.location_url))}" target="_blank" rel="noopener">${Eftkad.icon('map', 16)}<span>${e(T.map)}</span></a>`);
        if (isLeader) actions.push(`<button type="button" class="button button-ghost" data-act="${active ? 'close' : 'reopen'}" data-id="${c.id}"><span>${e(active ? T.close : T.reopen)}</span></button>`);

        return `
        <div class="visit-card call-card ${c.needs_attention ? 'needs-attention' : ''}">
            <div class="visit-card-top">
                <div class="member-avatar">${Eftkad.icon('phone', 18)}</div>
                <div class="visit-title">
                    <strong>${e(c.membership_code)}</strong>
                    ${c.address ? `<span dir="auto">${e(c.address)}</span>` : ''}
                </div>
                ${c.needs_attention ? `<span class="badge badge-rose">${e(T.needs_help)}</span>` : ''}
                ${dueBadge(c)}
            </div>
            <div class="visit-meta">
                <span>${Eftkad.icon('user', 16)}${e(c.servant_membership_code ? personName(c.servant_membership_code) : T.unassigned)}</span>
                ${freq ? `<span>${Eftkad.icon('clock', 16)}${e(freq)}</span>` : ''}
                <span>${Eftkad.icon('calendar', 16)}${e(c.next_call_at ? T.due_on.replace(':date', c.next_call_at) : T.not_scheduled)}</span>
            </div>
            <div class="needs-line ${last ? '' : 'muted'}">
                <span class="needs-dot"></span>
                <span dir="auto">${e(last ? T.last_called.replace(':date', c.last_called_at || '') + ' · ' + lastText : T.never_called)}</span>
            </div>
            <div class="call-actions">${actions.join('')}</div>
        </div>`;
    }

    function render() {
        $('calls-grid').innerHTML = calls.map(renderCard).join('');
        $('calls-empty-text').textContent = scope === 'mine' ? T.empty_mine : T.empty_all;
        $('calls-empty').classList.toggle('hidden', calls.length > 0);
    }

    async function load() {
        $('calls-error').classList.add('hidden');
        $('calls-empty').classList.add('hidden');
        $('calls-grid').innerHTML = '';
        $('calls-loading').classList.remove('hidden');
        const qs = scope === 'all' ? '?scope=all&filter=' + filter : '';
        const res = await Eftkad.api('/regular-calls' + qs);
        $('calls-loading').classList.add('hidden');
        if (!res.ok || !res.data) { $('calls-error').classList.remove('hidden'); return; }
        calls = res.data.data || [];
        render();
    }

    async function loadSummary() {
        const res = await Eftkad.api('/regular-calls/summary');
        const s = res.ok && res.data && res.data.data;
        if (!s) return;
        isLeader = !!s.is_leader;
        $('count-mine').textContent = s.mine || 0;
        if (isLeader) {
            $('calls-tabs').classList.remove('hidden');
            $('count-all').textContent = s.unassigned || 0;
            // A leader with nobody assigned to them starts on "All families".
            if (!s.mine && scope === 'mine') setScope('all', false);
        }
    }

    function setScope(next, reload) {
        scope = next;
        document.querySelectorAll('#calls-tabs [data-scope]').forEach(function (b) { b.classList.toggle('active', b.dataset.scope === scope); });
        $('calls-filters').classList.toggle('hidden', scope !== 'all');
        if (reload !== false) load();
    }

    function openModal(id) { $(id).classList.remove('hidden'); }
    function closeModals() { document.querySelectorAll('.modal-wrap').forEach(function (m) { m.classList.add('hidden'); }); }
    function showError(id, res) {
        const box = $(id);
        box.querySelector('span').textContent = (res && res.data && res.data.message) || T.save_error;
        box.classList.remove('hidden');
    }
    function pick(container, attr, value) {
        container.querySelectorAll('.chip').forEach(function (c) { c.classList.toggle('selected', c.getAttribute(attr) === String(value)); });
    }
    function picked(container, attr) {
        const c = container.querySelector('.chip.selected');
        return c ? c.getAttribute(attr) : null;
    }

    // Reload the list and the tab counts: the call may have moved to another filter.
    async function afterSave() {
        closeModals();
        Eftkad.toast(T.saved);
        await Promise.all([load(), loadSummary()]);
    }

    function openAssign(c) {
        current = c;
        $('assign-error').classList.add('hidden');
        $('assign-servant').innerHTML = `<option value="">${e(T.choose_servant)}</option>` + servants.map(function (p) {
            return `<option value="${e(p.membership_code)}" ${p.membership_code === c.servant_membership_code ? 'selected' : ''}>${e(p.name || p.membership_code)}</option>`;
        }).join('');
        pick($('assign-frequency'), 'data-days', c.frequency_days || 7);
        openModal('assign-modal');
    }

    function openLog(c) {
        current = c;
        $('log-error').classList.add('hidden');
        $('log-note').value = '';
        pick($('log-outcome'), 'data-outcome', '');
        openModal('log-modal');
    }

    async function openHistory(c) {
        $('history-list').innerHTML = '<div class="state-note">…</div>';
        openModal('history-modal');
        const res = await Eftkad.api('/regular-calls/' + c.id + '/logs');
        const logs = (res.ok && res.data && res.data.data) || [];
        $('history-list').innerHTML = logs.length ? logs.map(function (l) {
            return `<div class="call-history-item">
                <div><strong>${e(T['outcome_' + l.outcome] || l.outcome)}</strong><small>${e(l.called_at)} · ${e(personName(l.called_by))}</small></div>
                ${l.note ? `<p dir="auto">${e(l.note)}</p>` : ''}
            </div>`;
        }).join('') : `<div class="state-note">${e(T.history_empty)}</div>`;
    }

    async function send(path, method, body, errorBox, btn) {
        if (btn) btn.disabled = true;
        const res = await Eftkad.api(path, { method: method, body: body });
        if (btn) btn.disabled = false;
        if (!res.ok) {
            if (errorBox) showError(errorBox, res); else Eftkad.toast(T.save_error);
            return;
        }
        await afterSave();
    }

    document.addEventListener('DOMContentLoaded', async function () {
        if (!Eftkad.requireAuth()) return;

        document.querySelectorAll('#calls-tabs [data-scope]').forEach(function (b) {
            b.addEventListener('click', function () { if (b.dataset.scope !== scope) setScope(b.dataset.scope); });
        });
        document.querySelectorAll('#calls-filters [data-filter]').forEach(function (b) {
            b.addEventListener('click', function () { filter = b.dataset.filter; pick($('calls-filters'), 'data-filter', filter); load(); });
        });
        ['assign-frequency', 'log-outcome'].forEach(function (id) {
            $(id).addEventListener('click', function (ev) {
                const chip = ev.target.closest('.chip');
                if (chip) pick($(id), id === 'log-outcome' ? 'data-outcome' : 'data-days', chip.getAttribute(id === 'log-outcome' ? 'data-outcome' : 'data-days'));
            });
        });
        document.querySelectorAll('[data-close]').forEach(function (el) { el.addEventListener('click', closeModals); });
        document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') closeModals(); });
        $('calls-retry').addEventListener('click', load);

        $('calls-grid').addEventListener('click', function (ev) {
            const b = ev.target.closest('[data-act]');
            if (!b) return;
            const c = findCall(b.dataset.id);
            if (!c) return;
            current = c;
            ({
                log: function () { openLog(c); },
                assign: function () { openAssign(c); },
                history: function () { openHistory(c); },
                handled: function () { send('/regular-calls/' + c.id + '/attention', 'DELETE', null, null, b); },
                close: function () { openModal('close-modal'); },
                reopen: function () { send('/regular-calls/' + c.id + '/reopen', 'POST', null, null, b); },
            })[b.dataset.act]();
        });

        $('assign-save').addEventListener('click', function () {
            const servant = $('assign-servant').value;
            const days = picked($('assign-frequency'), 'data-days');
            if (!servant || !days) { showError('assign-error', { data: { message: T.choose_servant } }); return; }
            send('/regular-calls/' + current.id + '/assign', 'PUT', { servant_membership_code: servant, frequency_days: parseInt(days, 10) }, 'assign-error', this);
        });
        $('log-save').addEventListener('click', function () {
            const outcome = picked($('log-outcome'), 'data-outcome');
            if (!outcome) { showError('log-error', { data: { message: T.choose_outcome } }); return; }
            send('/regular-calls/' + current.id + '/logs', 'POST', { outcome: outcome, note: $('log-note').value.trim() || null }, 'log-error', this);
        });
        $('close-confirm').addEventListener('click', function () {
            send('/regular-calls/' + current.id + '/close', 'POST', null, null, this);
        });

        // Names for servant codes and the servant picker (sorted by name), from the cached directory.
        const dir = await Eftkad.cachedApi('/settings/filters');
        if (dir.ok && dir.data) {
            const d = dir.data.data || {};
            (d.former || []).concat(d.fathers || [], d.servants || []).forEach(function (p) { names[p.membership_code] = p.name; });
            servants = (d.servants || []).slice().sort(function (a, b) { return String(a.name || '').localeCompare(String(b.name || ''), Eftkad.locale()); });
        }

        await loadSummary();
        load();
    });
</script>
@endsection
