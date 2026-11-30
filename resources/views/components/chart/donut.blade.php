{{--
    Donut chart rendered as SVG on the server (no JavaScript).
    <x-chart.donut :segments="[['label' => 'Active', 'value' => 12, 'color' => '#3157d5'], ...]" center-label="projects" />
--}}
@props(['segments' => [], 'centerValue' => null, 'centerLabel' => null, 'size' => 168, 'thickness' => 22, 'title' => 'Breakdown'])
@php
    $segments = collect($segments)->filter(fn ($s) => ($s['value'] ?? 0) > 0)->values();
    $total = $segments->sum('value');
    $radius = ($size - $thickness) / 2;
    $circumference = 2 * M_PI * $radius;
    $offset = 0;
@endphp
<div {{ $attributes->merge(['class' => 'flex flex-col items-center gap-5']) }}>
    <div class="relative shrink-0" style="width: {{ $size }}px; height: {{ $size }}px">
        <svg viewBox="0 0 {{ $size }} {{ $size }}" class="size-full -rotate-90" role="img" aria-label="{{ $title }}">
            <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $radius }}" fill="none" stroke="#e2e8f0" stroke-width="{{ $thickness }}" />
            @foreach ($segments as $segment)
                @php $length = $total > 0 ? $segment['value'] / $total * $circumference : 0; @endphp
                <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $radius }}" fill="none" stroke="{{ $segment['color'] }}" stroke-width="{{ $thickness }}"
                        stroke-dasharray="{{ max(0, $length - ($segments->count() > 1 ? 2 : 0)) }} {{ $circumference }}" stroke-dashoffset="{{ -$offset }}" stroke-linecap="butt"
                        class="origin-center transition-opacity hover:opacity-80">
                    <title>{{ $segment['label'] }}: {{ number_format($segment['value']) }} ({{ round($segment['value'] / $total * 100) }}%)</title>
                </circle>
                @php $offset += $length; @endphp
            @endforeach
        </svg>
        <div class="pointer-events-none absolute inset-0 grid place-items-center text-center">
            <div>
                <p class="font-mono text-2xl font-bold text-uew-navy">{{ $centerValue ?? number_format($total) }}</p>
                @if ($centerLabel)<p class="text-[11px] font-medium tracking-wide text-slate-500 uppercase">{{ $centerLabel }}</p>@endif
            </div>
        </div>
    </div>
    <ul class="w-full min-w-0 space-y-2 text-sm">
        @forelse ($segments as $segment)
            <li class="flex items-center gap-2.5">
                <span class="size-2.5 shrink-0 rounded-full" style="background: {{ $segment['color'] }}"></span>
                @if (! empty($segment['href']))
                    <a href="{{ $segment['href'] }}" class="min-w-0 flex-1 truncate text-slate-700 hover:text-uew-royal">{{ $segment['label'] }}</a>
                @else
                    <span class="min-w-0 flex-1 truncate text-slate-700">{{ $segment['label'] }}</span>
                @endif
                <span class="font-mono text-xs font-semibold text-slate-900">{{ number_format($segment['value']) }}</span>
                <span class="w-10 text-right font-mono text-[11px] text-slate-500">{{ round($segment['value'] / $total * 100) }}%</span>
            </li>
        @empty
            <li class="text-sm text-slate-500">Nothing to show yet.</li>
        @endforelse
    </ul>
</div>
