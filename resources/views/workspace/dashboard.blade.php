@use('App\Support\Format')
<x-layouts.workspace title="Dashboard">
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $maxCategory = max(1, collect($stats['by_category'])->max('projects') ?? 1);
        $maxYear = max(1, collect($stats['by_year'])->max('projects') ?? 1);
        $p = $stats['projects'];
        $suspended = max(0, $p['total'] - $p['active'] - $p['completed'] - $p['pending']);
        $statusSegments = [
            ['label' => 'Active', 'value' => $p['active'], 'color' => '#3157d5', 'href' => route('workspace.projects.index', ['status' => 'active'])],
            ['label' => 'Completed', 'value' => $p['completed'], 'color' => '#059669', 'href' => route('workspace.projects.index', ['status' => 'completed'])],
            ['label' => 'Pending', 'value' => $p['pending'], 'color' => '#f59e0b', 'href' => route('workspace.projects.index', ['status' => 'pending'])],
            ['label' => 'Suspended', 'value' => $suspended, 'color' => '#dc2626', 'href' => route('workspace.projects.index', ['status' => 'suspended'])],
        ];
        $grantColors = ['submitted' => '#94a3b8', 'under_review' => '#3157d5', 'shortlisted' => '#6d28d9', 'approved' => '#059669', 'rejected' => '#dc2626'];
        $grantTotal = max(1, $stats['grants']['total']);
        // Last 6 months against the 6 before, as a whole-number percentage (null when there is no baseline).
        $change = function (array $values): ?int {
            $recent = array_sum(array_slice($values, -6));
            $before = array_sum(array_slice($values, 0, max(0, count($values) - 6)));
            return $before > 0 ? (int) round(($recent - $before) / $before * 100) : null;
        };
        $monthLabels = collect($trend['months'])->map(fn ($m) => \Illuminate\Support\Carbon::createFromFormat('!Y-m', $m)->format('M'))->all();
    @endphp

    @if ($configurationRisks)
        <x-ui.alert :tone="collect($configurationRisks)->contains('level', 'critical') ? 'danger' : 'warning'" title="Site configuration needs attention">
            <ul class="mt-1 list-disc space-y-1 pl-4">
                @foreach ($configurationRisks as $risk)
                    <li><span class="font-mono text-xs font-semibold">{{ $risk['key'] }}</span>: {{ $risk['message'] }} <span class="text-slate-600">{{ $risk['fix'] }}</span></li>
                @endforeach
            </ul>
            <p class="mt-2 text-xs">Only you see this. Operators can run <span class="font-mono">php artisan hub:doctor</span> for the same check.</p>
        </x-ui.alert>
    @endif
    {{-- Command bar: greeting, live telemetry and actions --}}
    <section class="relative mb-6 overflow-hidden rounded-2xl bg-gradient-to-br from-uew-ink via-uew-navy-deep to-uew-navy p-6 text-white shadow-xl shadow-uew-navy/20 sm:p-7">
        <div class="pointer-events-none absolute -top-24 -right-16 size-72 rounded-full bg-uew-purple/30 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-28 left-1/3 size-72 rounded-full bg-uew-royal/25 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute inset-0 opacity-[0.07] [background-image:linear-gradient(to_right,#fff_1px,transparent_1px),linear-gradient(to_bottom,#fff_1px,transparent_1px)] [background-size:28px_28px]" aria-hidden="true"></div>
        <div class="relative flex flex-wrap items-start justify-between gap-5">
            <div class="min-w-0">
                <p class="font-mono text-[11px] font-semibold tracking-[0.2em] text-uew-gold-light uppercase">{{ now()->format('l, j F Y') }}</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{{ $greeting . ', ' . Str::before(auth()->user()->name, ' ') }}</h1>
                <p class="mt-1.5 max-w-xl text-sm text-slate-300">Here is where the Hub's portfolio, funding pipeline and content stand today.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('reports.view')
                    <x-ui.button :href="route('workspace.reports.index')" variant="light" icon="chart">Reports</x-ui.button>
                @endcan
                @can('reports.export')
                    <x-ui.export-menu route="workspace.projects.export" label="Export portfolio" variant="gold" />
                @endcan
            </div>
        </div>
        <dl class="relative mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach (array_filter([
                ['Active projects', number_format($p['active']), 'bg-uew-royal-light'],
                ['Open programmes', number_format($openProgramCount), 'bg-uew-gold'],
                auth()->user()->can('applications.review') ? ['Awaiting review', number_format($openApplicationCount), 'bg-uew-purple-light'] : ['Partners', number_format($stats['partners']), 'bg-uew-purple-light'],
                ['Grant requests open', number_format($stats['grants']['open']), 'bg-emerald-400'],
            ]) as [$label, $value, $dot])
                <div class="rounded-xl bg-white/[0.06] px-4 py-3 ring-1 ring-white/10 backdrop-blur-sm">
                    <dt class="flex items-center gap-2 text-[11px] font-medium tracking-wide text-slate-300 uppercase">
                        <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full {{ $dot }} opacity-60"></span><span class="relative inline-flex size-2 rounded-full {{ $dot }}"></span></span>
                        {{ $label }}
                    </dt>
                    <dd class="mt-1 font-mono text-xl font-bold">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- Key figures --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Projects" :value="number_format($p['total'])" icon="folder" tone="navy" :href="route('workspace.projects.index')"
            :trend="$change($trend['projects'])" trend-label="projects started, last 6 months vs the 6 before"
            :hint="$p['active'] . ' active · ' . $p['completed'] . ' completed · ' . $p['pending'] . ' pending'">
            <x-chart.sparkline class="mt-3 h-8 w-full" :values="$trend['projects']" color="#102a72" label="Projects started per month" />
        </x-ui.stat>
        <x-ui.stat label="Beneficiaries" :value="Format::compact($stats['beneficiaries']['reached'])" icon="users" tone="green"
            :hint="$stats['beneficiaries']['progress'] . '% of ' . number_format($stats['beneficiaries']['target']) . ' target'">
            <x-ui.progress class="mt-3" :value="$stats['beneficiaries']['progress']" tone="green" />
        </x-ui.stat>
        <x-ui.stat label="Funding managed" :value="Format::moneyCompact($stats['funding'])" icon="banknotes" tone="gold"
            :hint="$p['total'] > 0 ? Format::moneyCompact($stats['funding'] / $p['total']) . ' average per project' : 'Across all projects'" />
        @can('applications.review')
            <x-ui.stat label="Applications" :value="number_format(array_sum($trend['applications']))" icon="inbox" tone="purple" :href="route('workspace.applications.index')"
                :trend="$change($trend['applications'])" trend-label="last 6 months vs the 6 before"
                :hint="'Last 12 months · ' . number_format($openApplicationCount) . ' to review'">
                <x-chart.sparkline class="mt-3 h-8 w-full" :values="$trend['applications']" color="#6d28d9" label="Applications per month" />
            </x-ui.stat>
        @else
            <x-ui.stat label="Partners" :value="number_format($stats['partners'])" icon="building" tone="purple" :href="route('workspace.organizations.index')"
                :hint="number_format($stats['publications']) . ' publications'" />
        @endcan
    </div>

    {{-- Trend and status mix --}}
    <div class="mb-6 grid gap-6 xl:grid-cols-3">
        <x-ui.card title="Activity, last 12 months" description="Applications submitted, members who joined and projects started each month" class="xl:col-span-2">
            <x-chart.area title="Hub activity per month" :labels="$monthLabels" :series="[
                ['label' => 'Applications', 'values' => $trend['applications'], 'color' => '#3157d5'],
                ['label' => 'New members', 'values' => $trend['members'], 'color' => '#f59e0b'],
                ['label' => 'Projects started', 'values' => $trend['projects'], 'color' => '#6d28d9'],
            ]" />
        </x-ui.card>
        <x-ui.card title="Project status" description="Every project in the portfolio">
            @if ($p['total'] === 0)
                <x-ui.empty title="No projects yet" icon="folder" />
            @else
                <x-chart.donut title="Projects by status" :segments="$statusSegments" center-label="projects" />
            @endif
        </x-ui.card>
    </div>

    <div class="mb-6 grid gap-6 xl:grid-cols-3">
        {{-- Focus areas --}}
        <x-ui.card title="Projects by focus area" description="Number of projects and people reached" class="xl:col-span-2">
            @if (empty($stats['by_category']))
                <x-ui.empty title="No projects yet" icon="folder" />
            @else
                <ul class="space-y-4">
                    @foreach ($stats['by_category'] as $i => $row)
                        <li>
                            <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                                <a href="{{ route('workspace.projects.index', ['category' => $row['category']]) }}" class="flex min-w-0 items-center gap-2 font-medium text-slate-700 hover:text-uew-royal">
                                    <span class="grid size-5 shrink-0 place-items-center rounded bg-slate-100 font-mono text-[10px] font-bold text-slate-500">{{ $i + 1 }}</span>
                                    <span class="truncate">{{ $row['category'] }}</span>
                                </a>
                                <span class="shrink-0 font-mono text-xs text-slate-500"><span class="font-semibold text-slate-900">{{ $row['projects'] }}</span> projects · {{ Format::compact($row['reached']) }} reached</span>
                            </div>
                            <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-gradient-to-r from-uew-navy via-uew-royal to-uew-purple-light" style="width: {{ round($row['projects'] / $maxCategory * 100) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        {{-- Impact gauge and grant pipeline --}}
        <x-ui.card title="Impact and funding pipeline">
            <x-chart.gauge :value="$stats['beneficiaries']['progress']" label="of beneficiary target" />
            <p class="mt-2 text-center font-mono text-xs text-slate-500">{{ number_format($stats['beneficiaries']['reached']) }} of {{ number_format($stats['beneficiaries']['target']) }} people</p>
            <div class="mt-6 border-t border-slate-100 pt-5">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold tracking-wider text-slate-500 uppercase">Grant requests</span>
                    <span class="font-mono font-semibold text-slate-900">{{ number_format($stats['grants']['total']) }}</span>
                </div>
                <div class="mt-2 flex h-3 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="Grant requests by status">
                    @foreach ($stats['grants']['by_status'] as $status => $count)
                        @if ($count > 0)
                            <span style="width: {{ $count / $grantTotal * 100 }}%; background: {{ $grantColors[$status] ?? '#94a3b8' }}" title="{{ \App\Enums\GrantStatus::from($status)->label() }}: {{ $count }}"></span>
                        @endif
                    @endforeach
                </div>
                <ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs">
                    @foreach ($stats['grants']['by_status'] as $status => $count)
                        <li class="flex items-center gap-2">
                            <span class="size-2 shrink-0 rounded-full" style="background: {{ $grantColors[$status] ?? '#94a3b8' }}"></span>
                            <span class="min-w-0 flex-1 truncate text-slate-600">{{ \App\Enums\GrantStatus::from($status)->label() }}</span>
                            <span class="font-mono font-semibold text-slate-900">{{ $count }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </x-ui.card>
    </div>

    {{-- Projects started per year --}}
    @if (! empty($stats['by_year']))
        <x-ui.card title="Projects started per year" class="mb-6">
            <div class="flex h-44 items-end gap-2 sm:gap-3">
                @foreach ($stats['by_year'] as $row)
                    <a href="{{ route('workspace.projects.index', ['year' => $row['year']]) }}" class="group flex flex-1 flex-col items-center gap-2" title="{{ $row['projects'] }} projects started in {{ $row['year'] }}">
                        <span class="font-mono text-xs font-semibold text-slate-900">{{ $row['projects'] }}</span>
                        <span class="w-full max-w-14 rounded-t-md bg-gradient-to-t from-uew-navy via-uew-royal to-uew-royal-light transition group-hover:from-uew-purple group-hover:to-uew-purple-light" style="height: {{ max(6, round($row['projects'] / $maxYear * 130)) }}px"></span>
                        <span class="font-mono text-[11px] text-slate-500 group-hover:text-uew-royal">{{ $row['year'] }}</span>
                    </a>
                @endforeach
            </div>
        </x-ui.card>
    @endif


    <div class="grid gap-6 xl:grid-cols-3">
        {{-- Recently updated projects --}}
        <x-ui.card title="Recently updated projects" padding="p-0" class="xl:col-span-2">
            <x-slot:actions>
                <x-ui.button :href="route('workspace.projects.index')" variant="ghost" size="xs" icon-right="arrow-right">All projects</x-ui.button>
            </x-slot:actions>
            @if ($recentProjects->isEmpty())
                <x-ui.empty title="No projects yet" icon="folder">
                    @can('projects.manage')
                        <x-slot:action>
                            <x-ui.button :href="route('workspace.projects.create')" icon="plus" size="sm">Add the first project</x-ui.button>
                        </x-slot:action>
                    @endcan
                </x-ui.empty>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($recentProjects as $project)
                        <li class="flex items-center gap-4 px-5 py-3.5">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('workspace.projects.show', $project) }}" class="block truncate text-sm font-semibold text-slate-900 hover:text-uew-royal">{{ $project->title }}</a>
                                <p class="truncate text-xs text-slate-500">{{ $project->category }} · {{ $project->lead_researcher ?? 'No lead set' }}</p>
                            </div>
                            <div class="hidden w-32 sm:block"><x-ui.progress :value="$project->progress" /></div>
                            <x-ui.badge :tone="$project->status->tone()" dot>{{ $project->status->label() }}</x-ui.badge>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <div class="space-y-6">
            @can('programs.manage')
                <x-ui.card title="Open programmes" padding="p-0">
                    <x-slot:actions>
                        <x-ui.button :href="route('workspace.programs.create')" variant="ghost" size="xs" icon="plus">New</x-ui.button>
                    </x-slot:actions>
                    @if ($openPrograms->isEmpty())
                        <x-ui.empty title="Nothing open right now" icon="sparkles" class="py-8" />
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($openPrograms as $program)
                                <li class="flex items-center justify-between gap-3 px-5 py-3">
                                    <div class="min-w-0">
                                        <a href="{{ route('workspace.programs.show', $program) }}" class="block truncate text-sm font-semibold text-slate-900 hover:text-uew-royal">{{ $program->title }}</a>
                                        <p class="text-xs text-slate-500">{{ $program->closes_at ? 'Closes '.$program->closes_at->diffForHumans() : 'Rolling deadline' }}</p>
                                    </div>
                                    <span class="shrink-0 font-mono text-sm font-bold text-uew-navy">{{ $program->submitted_count }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            @endcan

            @can('applications.review')
                <x-ui.card title="Waiting for review" padding="p-0">
                    <x-slot:actions>
                        <x-ui.button :href="route('workspace.applications.index')" variant="ghost" size="xs" icon-right="arrow-right">Queue</x-ui.button>
                    </x-slot:actions>
                    @if ($waiting->isEmpty())
                        <x-ui.empty title="No applications waiting" icon="check-circle" class="py-8" />
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($waiting as $application)
                                <li class="px-5 py-3">
                                    <a href="{{ route('workspace.applications.show', $application) }}" class="block truncate text-sm font-semibold text-slate-900 hover:text-uew-royal">{{ $application->applicant?->name ?? 'Applicant' }}</a>
                                    <div class="mt-1 flex items-center justify-between gap-2 text-xs text-slate-500">
                                        <span class="truncate">{{ $application->program?->title }} · {{ $application->submitted_at?->diffForHumans() }}</span>
                                        <x-ui.badge :tone="$application->status->tone()" size="xs">{{ $application->status->label() }}</x-ui.badge>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            @endcan

            @can('content.draft')
                <x-ui.card title="My drafts" padding="p-0">
                    <x-slot:actions>
                        <x-ui.button :href="route('workspace.posts.create')" variant="ghost" size="xs" icon="plus">New post</x-ui.button>
                    </x-slot:actions>
                    @if ($myDrafts->isEmpty())
                        <x-ui.empty title="No drafts in progress" icon="newspaper" class="py-8" />
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($myDrafts as $draft)
                                <li class="px-5 py-3">
                                    <a href="{{ route('workspace.posts.edit', $draft) }}" class="block truncate text-sm font-semibold text-slate-900 hover:text-uew-royal">{{ $draft->title }}</a>
                                    <p class="text-xs text-slate-500">Edited {{ $draft->updated_at->diffForHumans() }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            @endcan

            @can('audit.view')
                <x-ui.card title="Recent activity" padding="p-0">
                    <x-slot:actions>
                        <x-ui.button :href="route('workspace.audit.index')" variant="ghost" size="xs" icon-right="arrow-right">Audit log</x-ui.button>
                    </x-slot:actions>
                    <ul class="divide-y divide-slate-100">
                        @forelse ($recentActivity as $log)
                            <li class="flex gap-3 px-5 py-3">
                                <x-ui.badge :tone="$log->tone()" size="xs" class="mt-0.5 shrink-0">{{ $log->area() }}</x-ui.badge>
                                <div class="min-w-0">
                                    <p class="truncate text-xs text-slate-700">{{ $log->description }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $log->user?->name ?? 'Public' }} · {{ $log->created_at->diffForHumans() }}</p>
                                </div>
                            </li>
                        @empty
                            <li><x-ui.empty title="No activity yet" icon="clock" class="py-8" /></li>
                        @endforelse
                    </ul>
                </x-ui.card>
            @endcan
        </div>
    </div>
</x-layouts.workspace>
