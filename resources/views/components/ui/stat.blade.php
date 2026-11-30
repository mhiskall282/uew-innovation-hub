{{--
    Key figure card. Optional: a trend badge (:trend="12" means +12% against the
    previous period) and a slot for a sparkline or progress bar.
--}}
@props(['label', 'value', 'hint' => null, 'icon' => 'chart', 'tone' => 'navy', 'href' => null, 'trend' => null, 'trendLabel' => 'vs previous period'])
@php
    $tones = [
        'navy' => ['icon' => 'bg-uew-navy/10 text-uew-navy', 'accent' => 'from-uew-navy to-uew-royal', 'glow' => 'bg-uew-navy/10'],
        'royal' => ['icon' => 'bg-blue-50 text-uew-royal', 'accent' => 'from-uew-royal to-uew-royal-light', 'glow' => 'bg-uew-royal/10'],
        'gold' => ['icon' => 'bg-amber-50 text-uew-gold-dark', 'accent' => 'from-uew-gold to-uew-gold-light', 'glow' => 'bg-uew-gold/15'],
        'green' => ['icon' => 'bg-emerald-50 text-emerald-600', 'accent' => 'from-emerald-500 to-emerald-400', 'glow' => 'bg-emerald-500/10'],
        'purple' => ['icon' => 'bg-violet-50 text-uew-purple', 'accent' => 'from-uew-purple to-uew-purple-light', 'glow' => 'bg-uew-purple/10'],
    ];
    $t = $tones[$tone] ?? $tones['navy'];
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'group relative block overflow-hidden rounded-xl border border-slate-200/80 bg-white p-5 shadow-card transition-all duration-200' . ($href ? ' hover:-translate-y-0.5 hover:shadow-card-hover' : '')]) }}>
    <span class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r {{ $t['accent'] }} opacity-80" aria-hidden="true"></span>
    <span class="pointer-events-none absolute -top-10 -right-10 size-28 rounded-full blur-2xl {{ $t['glow'] }}" aria-hidden="true"></span>
    <div class="relative flex items-start justify-between gap-3">
        <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase">{{ $label }}</p>
        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg ring-1 ring-black/5 {{ $t['icon'] }}">
            <x-ui.icon :name="$icon" class="size-[18px]" />
        </span>
    </div>
    <div class="relative mt-2 flex items-baseline gap-2">
        <p class="font-mono text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]">{{ $value }}</p>
        @if ($trend !== null)
            <span title="{{ $trendLabel }}" @class([
                'inline-flex items-center rounded-full px-1.5 py-0.5 font-mono text-[11px] font-semibold ring-1 ring-inset',
                'bg-emerald-50 text-emerald-700 ring-emerald-200' => $trend > 0,
                'bg-red-50 text-red-700 ring-red-200' => $trend < 0,
                'bg-slate-50 text-slate-600 ring-slate-200' => $trend == 0,
            ])>{{ $trend > 0 ? '▲' : ($trend < 0 ? '▼' : '•') }} {{ abs($trend) }}%<span class="sr-only"> {{ $trendLabel }}</span></span>
        @endif
    </div>
    @if ($hint)
        <p class="relative mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    <div class="relative">{{ $slot }}</div>
</{{ $tag }}>
