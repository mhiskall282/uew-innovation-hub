{{--
    Multi-series area/line chart rendered as SVG on the server.
    <x-chart.area :labels="['Jan', 'Feb']" :series="[['label' => 'Applications', 'values' => [3, 5], 'color' => '#3157d5']]" />
    Hovering a point shows its value; a screen-reader table carries the same data.
--}}
@props(['labels' => [], 'series' => [], 'height' => 220, 'title' => 'Trend'])
@php
    $width = 640;
    $padL = 34; $padR = 12; $padT = 14; $padB = 26;
    $count = max(1, count($labels));
    $max = max(1, collect($series)->flatMap(fn ($s) => $s['values'])->max() ?? 1);
    // Four grid steps of a tidy size (1, 2 or 5 × 10^n, never below 1) so every label is a whole number.
    $rawStep = max(1, $max / 4);
    $magnitude = 10 ** floor(log10($rawStep));
    $step = collect([1, 2, 5, 10])->map(fn ($m) => $m * $magnitude)->first(fn ($v) => $v >= $rawStep);
    $niceMax = max(1, (int) ceil($step) * 4);
    $x = fn (int $i) => $padL + ($count > 1 ? $i / ($count - 1) : 0.5) * ($width - $padL - $padR);
    $y = fn (float $v) => $padT + (1 - $v / $niceMax) * ($height - $padT - $padB);
    $gradientId = 'area-' . Str::random(6);
@endphp
<div {{ $attributes->merge(['class' => 'w-full']) }}>
    @if (count($labels) < 2)
        {{-- A line needs two points: show one period as bars instead. --}}
        <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase">{{ $labels[0] ?? 'This period' }}</p>
        <ul class="mt-3 space-y-3">
            @foreach ($series as $s)
                @php $v = (int) ($s['values'][0] ?? 0); @endphp
                <li>
                    <div class="mb-1 flex justify-between text-sm"><span class="text-slate-700">{{ $s['label'] }}</span><span class="font-mono font-semibold text-slate-900">{{ number_format($v) }}</span></div>
                    <div class="h-2.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full" style="width: {{ round($v / $max * 100) }}%; background: {{ $s['color'] }}"></div></div>
                </li>
            @endforeach
        </ul>
    @else
    <svg viewBox="0 0 {{ $width }} {{ $height }}" class="h-auto w-full overflow-visible" role="img" aria-label="{{ $title }}">
        <defs>
            @foreach ($series as $i => $s)
                <linearGradient id="{{ $gradientId }}-{{ $i }}" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0%" stop-color="{{ $s['color'] }}" stop-opacity="0.28" />
                    <stop offset="100%" stop-color="{{ $s['color'] }}" stop-opacity="0" />
                </linearGradient>
            @endforeach
        </defs>
        @foreach ([0, 0.25, 0.5, 0.75, 1] as $step)
            @php $gy = $y($niceMax * $step); @endphp
            <line x1="{{ $padL }}" x2="{{ $width - $padR }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#e2e8f0" stroke-dasharray="{{ $step === 0 ? '' : '3 4' }}" />
            <text x="{{ $padL - 6 }}" y="{{ $gy + 3 }}" text-anchor="end" class="fill-slate-400 font-mono" style="font-size: 10px">{{ \App\Support\Format::compact($niceMax * $step) }}</text>
        @endforeach
        @foreach ($labels as $i => $label)
            @if ($count <= 12 || $i % 2 === 0)
                <text x="{{ $x($i) }}" y="{{ $height - 8 }}" text-anchor="middle" class="fill-slate-500" style="font-size: 10px">{{ $label }}</text>
            @endif
        @endforeach
        @foreach ($series as $i => $s)
            @php
                $points = collect($s['values'])->values()->map(fn ($v, $j) => round($x($j), 1) . ',' . round($y((float) $v), 1));
                $baseline = $height - $padB;
            @endphp
            <path d="M {{ $x(0) }},{{ $baseline }} L {{ $points->join(' L ') }} L {{ $x($count - 1) }},{{ $baseline }} Z" fill="url(#{{ $gradientId }}-{{ $i }})" />
            <polyline points="{{ $points->join(' ') }}" fill="none" stroke="{{ $s['color'] }}" stroke-width="2.25" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
            @foreach ($s['values'] as $j => $v)
                <circle cx="{{ $x($j) }}" cy="{{ $y((float) $v) }}" r="3.5" fill="#fff" stroke="{{ $s['color'] }}" stroke-width="2">
                    <title>{{ $s['label'] }}, {{ $labels[$j] ?? '' }}: {{ number_format($v) }}</title>
                </circle>
            @endforeach
        @endforeach
    </svg>
    <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1.5">
        @foreach ($series as $s)
            <span class="inline-flex items-center gap-2 text-xs text-slate-600">
                <span class="h-1 w-4 rounded-full" style="background: {{ $s['color'] }}"></span>
                {{ $s['label'] }} <span class="font-mono font-semibold text-slate-900">{{ number_format(array_sum($s['values'])) }}</span>
            </span>
        @endforeach
    </div>
    @endif
    {{-- A table ignores sr-only's 1px width, so the wrapper clips it instead. --}}
    <div class="sr-only"><table>
        <caption>{{ $title }}</caption>
        <thead><tr><th scope="col">Month</th>@foreach ($series as $s)<th scope="col">{{ $s['label'] }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($labels as $j => $label)
                <tr><th scope="row">{{ $label }}</th>@foreach ($series as $s)<td>{{ $s['values'][$j] ?? 0 }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table></div>
</div>
