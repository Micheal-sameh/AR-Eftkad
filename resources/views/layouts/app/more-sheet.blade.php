{{-- Phone "More" sheet: the pages that don't fit in the bottom bar. --}}
<div class="sheet-wrap" id="more-sheet" role="dialog" aria-modal="true" aria-labelledby="more-title">
    <div class="sheet-backdrop" data-more-close></div>
    <div class="sheet">
        <div class="sheet-handle"></div>
        <div class="section-header">
            <div class="section-title" id="more-title">{{ __('ui.fg.nav.more') }}</div>
            <button type="button" class="icon-button" data-more-close aria-label="Close"><x-icon name="close" /></button>
        </div>
        <nav class="more-links">
            @foreach ($moreNav as $item)
                @php($active = ($activeNav ?? '') === $item['key'])
                <a href="{{ $item['href'] }}" data-nav-key="{{ $item['key'] }}" class="{{ $active ? 'active' : '' }} {{ ! empty($item['managers']) ? 'hidden' : '' }}" @if(! empty($item['managers'])) data-managers-only @endif @if($active) aria-current="page" @endif>
                    <span class="more-icon"><x-icon :name="$item['icon']" :size="20" /></span>
                    <span>{{ $item['label'] }}</span>
                    <x-icon name="chevron" :size="16" />
                </a>
            @endforeach
        </nav>
    </div>
</div>
