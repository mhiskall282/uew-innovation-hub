{{--
    Semicircle progress gauge (0 to 100) rendered as SVG on the server.
    <x-chart.gauge :value="64" label="of target reached" />
--}}
@props(['value' => 0, 'label' => null, 'color' => '#f59e0b', 'track' => '#e2e8f0'])
@php
    $value = max(0, min(100, (int) $value));
    $arc = M_PI * 80; // half the circumference of r = 80
@endphp
<div {{ $attributes->merge(['class' => 'relative mx-auto w-full max-w-[220px]']) }}>
    <svg viewBox="0 0 200 112" class="w-full" role="img" aria-label="{{ $value }}% {{ $label }}">
        <path d="M 20 100 A 80 80 0 0 1 180 100" fill="none" stroke="{{ $track }}" stroke-width="16" stroke-linecap="round" />
        <path d="M 20 100 A 80 80 0 0 1 180 100" fill="none" stroke="{{ $color }}" stroke-width="16" stroke-linecap="round"
              stroke-dasharray="{{ round($arc * $value / 100, 2) }} {{ round($arc, 2) }}" />
    </svg>
    <div class="absolute inset-x-0 bottom-0 text-center">
        <p class="font-mono text-3xl font-bold text-uew-navy">{{ $value }}<span class="text-lg text-slate-400">%</span></p>
        @if ($label)<p class="text-[11px] font-medium tracking-wide text-slate-500 uppercase">{{ $label }}</p>@endif
    </div>
</div>
