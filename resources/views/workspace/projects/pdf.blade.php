@php
    // Images are embedded as data URIs: remote loading is disabled in the renderer.
    $img = fn (string $path) => is_file(public_path($path)) ? 'data:image/' . pathinfo($path, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents(public_path($path))) : null;
    $uew = $img('images/uew/uew-logo.png');
    $hub = $img('images/innovation_hub_logo.jpg');
    $n = fn ($v) => number_format((float) $v);
    $statusMax = max(1, $byStatus->max());
    $colors = ['Pending' => '#f59e0b', 'Active' => '#3157d5', 'Completed' => '#047857', 'Suspended' => '#dc2626'];
    $reachPct = $target > 0 ? min(100, (int) round($reached / $target * 100)) : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>UEW Innovation Hub project portfolio · {{ $generatedAt->format('j M Y') }}</title>
<style>
    @page { margin: 24mm 12mm 16mm 12mm; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 8pt; color: #1e293b; line-height: 1.4; }
    header { position: fixed; top: -18mm; left: 0; right: 0; height: 13mm; border-bottom: 2px solid #102a72; }
    header td { vertical-align: middle; }
    footer { position: fixed; bottom: -11mm; left: 0; right: 0; height: 7mm; border-top: 1px solid #e2e8f0; font-size: 7pt; color: #64748b; }
    .pagenum:before { content: counter(page); }
    h1 { font-size: 18pt; margin: 0; }
    h2 { font-size: 11pt; color: #102a72; margin: 6mm 0 2.5mm; padding-bottom: 1.2mm; border-bottom: 1px solid #fbbf24; }
    .muted { color: #64748b; }
    .mono { font-family: 'DejaVu Sans Mono', monospace; }
    .cover { background: #0a1128; color: #fff; padding: 6mm 7mm; border-bottom: 3px solid #f59e0b; }
    .cover .eyebrow { color: #fbbf24; font-size: 7pt; letter-spacing: 2px; text-transform: uppercase; font-weight: bold; }
    .cover .meta { color: #cbd5e1; font-size: 8pt; margin-top: 1.5mm; }
    table { width: 100%; border-collapse: collapse; }
    .kpis td { width: 25%; padding: 3mm; border: 1px solid #e2e8f0; background: #f8fafc; vertical-align: top; }
    .kpis .v { font-family: 'DejaVu Sans Mono', monospace; font-size: 15pt; font-weight: bold; color: #102a72; }
    .kpis .l { font-size: 6.5pt; text-transform: uppercase; letter-spacing: .5px; color: #64748b; }
    .kpis .h { font-size: 7pt; color: #64748b; }
    .bar { height: 2.2mm; background: #e2e8f0; border-radius: 1mm; overflow: hidden; }
    .bar span { display: block; height: 2.2mm; border-radius: 1mm; }
    table.data th { background: #102a72; color: #fff; font-size: 6.5pt; text-transform: uppercase; letter-spacing: .4px; text-align: left; padding: 1.8mm 2mm; }
    table.data td { padding: 1.8mm 2mm; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    table.data tr:nth-child(even) td { background: #f8fafc; }
    table.data tr { page-break-inside: avoid; }
    thead { display: table-header-group; }
    .r { text-align: right; }
    .pill { display: inline-block; padding: .4mm 1.6mm; border-radius: 2mm; font-size: 6.5pt; font-weight: bold; color: #fff; }
    .note { font-size: 7pt; color: #64748b; margin-top: 2mm; }
</style>
</head>
<body>
<header>
    <table>
        <tr>
            <td style="width: 12mm">@if ($uew)<img src="{{ $uew }}" style="height: 10mm" alt="UEW crest">@endif</td>
            <td style="width: 12mm">@if ($hub)<img src="{{ $hub }}" style="height: 10mm" alt="Innovation Hub crest">@endif</td>
            <td>
                <div style="font-weight: bold; color: #102a72; font-size: 10pt">UEW Innovation Hub</div>
                <div class="muted" style="font-size: 7pt">University of Education, Winneba</div>
            </td>
            <td class="r muted" style="font-size: 7pt">Project portfolio<br>{{ $generatedAt->format('j F Y') }}</td>
        </tr>
    </table>
</header>
<footer>
    <table>
        <tr>
            <td>Confidential · for UEW and its partners · Includes internal projects</td>
            <td class="r">Page <span class="pagenum"></span></td>
        </tr>
    </table>
</footer>

<div class="cover">
    <div class="eyebrow">Project portfolio</div>
    <h1>{{ $n($total) }} {{ Str::plural('project', $total) }}</h1>
    <div class="meta">
        Generated {{ $generatedAt->format('j F Y, H:i') }} by {{ $preparedBy->name }} ({{ $preparedBy->role->label() }})<br>
        Filters: {{ $filters ? collect($filters)->map(fn ($v, $k) => Str::headline($k) . ': ' . $v)->join(' · ') : 'none (whole portfolio)' }}
    </div>
</div>

<h2>Summary</h2>
<table class="kpis">
    <tr>
        <td><div class="l">Projects</div><div class="v">{{ $n($total) }}</div><div class="h">{{ $n($byStatus['Active'] ?? 0) }} active now</div></td>
        <td><div class="l">Grant funding</div><div class="v">{{ $n($funding) }}</div><div class="h">GH₵ committed</div></td>
        <td><div class="l">Beneficiaries reached</div><div class="v">{{ $n($reached) }}</div><div class="h">of {{ $n($target) }} targeted</div></td>
        <td>
            <div class="l">Target reached</div><div class="v">{{ $reachPct !== null ? $reachPct . '%' : '—' }}</div>
            <div class="bar" style="margin-top: 1.5mm"><span style="width: {{ $reachPct ?? 0 }}%; background: #f59e0b"></span></div>
        </td>
    </tr>
</table>

<table style="margin-top: 3mm">
    <tr>
        @foreach ($byStatus as $status => $count)
            <td style="width: 25%; padding-right: 3mm">
                <div style="font-size: 7pt"><strong>{{ $status }}</strong> <span class="mono muted">{{ $count }}</span></div>
                <div class="bar"><span style="width: {{ round($count / $statusMax * 100) }}%; background: {{ $colors[$status] ?? '#3157d5' }}"></span></div>
            </td>
        @endforeach
    </tr>
</table>

<h2>Projects</h2>
<table class="data">
    <thead>
        <tr>
            <th style="width: 23%">Project</th><th>Status</th><th>Lead researcher</th><th>Dates</th>
            <th class="r">Reached / target</th><th style="width: 9%">Progress</th><th class="r">Grant (GH₵)</th><th style="width: 18%">Partners</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($projects as $project)
            <tr>
                <td><strong>{{ $project->title }}</strong><br><span class="muted">{{ $project->category }}{{ $project->is_public ? '' : ' · internal' }}</span></td>
                <td><span class="pill" style="background: {{ $colors[$project->status->label()] ?? '#64748b' }}">{{ $project->status->label() }}</span></td>
                <td>{{ $project->lead_researcher ?: '—' }}@if ($project->department)<br><span class="muted">{{ $project->department }}</span>@endif</td>
                <td class="mono">{{ $project->start_date?->format('M Y') ?? '—' }}<br><span class="muted">{{ $project->end_date?->format('M Y') ?? '' }}</span></td>
                <td class="r mono">{{ $n($project->beneficiaries_reached) }} / {{ $n($project->beneficiaries_target) }}</td>
                <td><div class="mono" style="font-size: 7pt">{{ $project->progress }}%</div><div class="bar"><span style="width: {{ min(100, $project->progress) }}%; background: #3157d5"></span></div></td>
                <td class="r mono">{{ $n($project->grant_amount) }}</td>
                <td>{{ $project->organizations->pluck('name')->join(', ') ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">No projects match these filters.</td></tr>
        @endforelse
    </tbody>
</table>
@if ($total > $projects->count())
    <p class="note">This PDF lists the {{ $n($projects->count()) }} most recent of {{ $n($total) }} projects; the summary covers all of them. Download CSV or Excel for the full list.</p>
@endif
</body>
</html>
