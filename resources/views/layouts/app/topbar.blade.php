        <header class="topbar">
            <div class="topbar-brand" aria-hidden="true"><img class="brand-logo" src="{{ \App\Support\Branding::url('icon-192.png') }}" alt="" width="40" height="40" />{{ app()->getLocale() === 'ar' ? 'افتقاد' : 'Eftkad' }}</div>
            <div class="topbar-title">
                <span class="topbar-kicker" id="topbar-greeting">{{ __('ui.fg.greeting_anon') }}</span>
                <strong>{{ __('ui.fg.welcome') }}</strong>
            </div>
            <div class="topbar-actions">
                {{-- Local development only: rendered server-side behind the gate, never just hidden with CSS. --}}
                @if (config('app.dev_switcher') && app()->isLocal())
                    @include('partials.dev-switcher')
                @endif
                {{-- Phones only, while the app isn't installed (see setupInstallButton). --}}
                <button type="button" class="icon-button install-button hidden" id="install-button" aria-label="{{ __('ui.fg.install.title') }}" title="{{ __('ui.fg.install.title') }}"><x-icon name="download" /></button>
                <button type="button" class="icon-button font-size-button" data-font-toggle aria-label="{{ __('ui.fg.font_size') }}" title="{{ __('ui.fg.font_size') }}">Aa</button>
                {{-- Language and theme live on the profile page. --}}
                <div class="profile-menu">
                    <button type="button" class="profile-button" id="profile-toggle" aria-haspopup="menu" aria-expanded="false" aria-label="{{ __('ui.fg.profile.title') }}" title="{{ __('ui.fg.profile.title') }}">
                        <span id="profile-initials"><x-icon name="user" :size="20" /></span>
                        <div class="desktop-only">
                            <strong id="profile-name">&nbsp;</strong>
                            <small id="profile-type">&nbsp;</small>
                        </div>
                    </button>
                    <div class="menu-pop hidden" id="profile-pop" role="menu">
                        <a href="/profile" role="menuitem"><x-icon name="user" :size="18" /><span>{{ __('ui.fg.profile.title') }}</span></a>
                        <button type="button" role="menuitem" class="danger" data-signout><x-icon name="logout" :size="18" /><span>{{ __('ui.fg.nav.sign_out') }}</span></button>
                    </div>
                </div>
            </div>
        </header>
