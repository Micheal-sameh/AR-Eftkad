@props(['name', 'size' => 20])
@php($paths = include resource_path('icons.php'))
{{-- Raw output is safe: the markup is a lookup in the fixed icons.php registry; an unknown name renders nothing. --}}
<svg class="icon" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] ?? '' !!}</svg>
