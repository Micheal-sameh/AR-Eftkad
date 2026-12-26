{{-- iOS install steps: Safari has no install API, so the install icon opens this guide instead. --}}
<div class="sheet-wrap" id="ios-install-sheet" role="dialog" aria-modal="true" aria-labelledby="ios-install-title">
    <div class="sheet-backdrop" data-ios-install-close></div>
    <div class="sheet">
        <div class="sheet-handle"></div>
        <div class="section-header">
            <div class="section-title" id="ios-install-title">{{ __('ui.fg.install.ios_title') }}</div>
            <button type="button" class="icon-button" data-ios-install-close aria-label="Close"><x-icon name="close" /></button>
        </div>
        <ol class="install-steps">
            <li><span class="install-step-icon"><x-icon name="ios-share" :size="22" /></span><span>{{ __('ui.fg.install.ios_step1') }}</span></li>
            <li><span class="install-step-icon"><x-icon name="add-square" :size="22" /></span><span>{{ __('ui.fg.install.ios_step2') }}</span></li>
            <li><span class="install-step-icon"><img src="{{ \App\Support\Branding::url('icon-192.png') }}" alt="" /></span><span>{{ __('ui.fg.install.ios_step3') }}</span></li>
        </ol>
        <p class="install-note">{{ __('ui.fg.install.ios_note') }}</p>
        <button type="button" class="button button-primary wide" data-ios-install-close>{{ __('ui.fg.install.ios_done') }}</button>
    </div>
</div>
