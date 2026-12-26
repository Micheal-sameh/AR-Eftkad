        <div class="install-banner hidden" id="install-banner">
            <div class="install-icon"><img src="{{ \App\Support\Branding::url('icon-192.png') }}" alt="" /></div>
            <div class="install-copy">
                <strong>{{ __('ui.fg.install.title') }}</strong>
                <span id="install-text">{{ __('ui.fg.install.text') }}</span>
            </div>
            <button type="button" class="button button-secondary" id="install-confirm"><span>{{ __('ui.fg.install.action') }}</span></button>
            <button type="button" class="icon-button" id="install-dismiss" aria-label="Close"><x-icon name="close" /></button>
        </div>
