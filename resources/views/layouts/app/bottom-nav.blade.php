    <nav class="bottom-nav">
        @foreach ($bottomNav as $item)
            @php($active = ($activeNav ?? '') === $item['key'])
            <a href="{{ $item['href'] }}" data-nav-key="{{ $item['key'] }}" class="{{ $active ? 'active' : '' }} {{ $item['key'] === 'create' ? 'new-action' : '' }} {{ ! empty($item['managers']) ? 'hidden' : '' }}" @if(! empty($item['managers'])) data-managers-only @endif @if($active) aria-current="page" @endif>
                <span class="bottom-icon"><x-icon :name="$item['icon']" /></span>
                <small>{{ $item['label'] }}</small>
            </a>
        @endforeach
        <button type="button" class="more-tab {{ $moreActive ? 'active' : '' }}" id="more-toggle" aria-haspopup="dialog" aria-controls="more-sheet" aria-expanded="false" @if($moreActive) aria-current="page" @endif>
            <span class="bottom-icon"><x-icon name="menu" /></span>
            <small>{{ __('ui.fg.nav.more') }}</small>
        </button>
    </nav>
