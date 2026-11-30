{{--
    Tiny trend line for a stat card. <x-chart.sparkline :values="[1, 4, 2, 6]" color="#3157d5" />
--}}
@props(['values' => [], 'color' => '#3157d5', 'label' => 'Trend'])
@php
    $values = array_values($values);
    $n = count($values);
    $max = max(1, max($values ?: [0]));
    $points = collect($values)->map(fn ($v, $i) => round(($n > 1 ? $i / ($n - 1) : 0.5) * 100, 2) . ',' . round(28 - $v / $max * 24, 2))->join(' ');
@endphp
@if ($n > 1)
    <svg viewBox="0 0 100 30" preserveAspectRatio="none" {{ $attributes->merge(['class' => 'h-8 w-full']) }} role="img" aria-label="{{ $label }}: {{ implode(', ', $values) }}">
        <polyline points="0,30 {{ $points }} 100,30" fill="{{ $color }}" fill-opacity="0.12" stroke="none" />
        <polyline points="{{ $points }}" fill="none" stroke="{{ $color }}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
    </svg>
@endif
