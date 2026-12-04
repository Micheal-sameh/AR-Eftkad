@props(['name', 'size' => 20])
<svg class="icon" width="{{ (int) $size }}" height="{{ (int) $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{{ \App\Support\Icon::paths((string) $name) }}</svg>
