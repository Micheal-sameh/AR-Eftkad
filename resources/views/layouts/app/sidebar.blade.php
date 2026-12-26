    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand compact">
                <div class="brand-mark"><img src="{{ \App\Support\Branding::url('icon-192.png') }}" alt="{{ __('ui.app_name') }}" /></div>
                <div>
                    <div class="brand-name">Eftkad <span>افتقاد</span></div>
                </div>
            </div>
        </div>
        <nav class="sidebar-nav">
            @foreach ($nav as $item)
                <a href="{{ $item['href'] }}" data-nav-key="{{ $item['key'] }}" class="{{ ($activeNav ?? '') === $item['key'] ? 'active' : '' }} {{ ! empty($item['managers']) ? 'hidden' : '' }}" @if(! empty($item['managers'])) data-managers-only @endif>
                    <x-icon :name="$item['icon']" />
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
        <div class="sidebar-bottom">
            <div class="church-card">
                <div class="church-icon"><x-icon name="cross" /></div>
                <div>
                    <strong>{{ app()->getLocale() === 'ar' ? 'افتقاد' : 'Eftkad' }}</strong>
                    <span>{{ __('ui.fg.subtitle') }}</span>
                </div>
            </div>
            <button type="button" class="signout-link" data-signout>
                <x-icon name="logout" />
                <span>{{ __('ui.fg.nav.sign_out') }}</span>
            </button>
        </div>
    </aside>
