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
