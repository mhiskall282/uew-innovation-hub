@use('App\Support\Format')
<x-layouts.partner title="Overview" :heading="'Welcome, '.auth()->user()->firstName()" description="The projects your organisation supports with the UEW Innovation Hub: their progress, reach, reports and latest updates.">
    <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Key figures">
        <x-ui.stat label="Projects you support" :value="number_format($summary['projects'])" icon="folder" :hint="$summary['active'].' active now'" />
        <x-ui.stat label="People reached" :value="Format::compact($summary['beneficiaries_reached'])" icon="users" :hint="'of '.Format::compact($summary['beneficiaries_target']).' targeted'" tone="purple" />
        <x-ui.stat label="Funding in these projects" :value="Format::moneyCompact($summary['funding'])" icon="banknotes" tone="gold" />
        <x-ui.stat label="Overall progress" :value="($summary['beneficiaries_target'] > 0 ? min(100, (int) round($summary['beneficiaries_reached'] / $summary['beneficiaries_target'] * 100)) : 0).'%'" icon="chart" hint="People reached against target" />
    </section>

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <x-ui.card title="Your projects" class="lg:col-span-2" padding="p-0">
            @forelse ($projects as $project)
                <a href="{{ route('partner.projects.show', $project) }}" class="flex items-center gap-4 border-b border-slate-100 px-5 py-4 last:border-0 hover:bg-slate-50/60">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-slate-900">{{ $project->title }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $project->category }} · {{ $project->start_date?->format('M Y') ?? 'No start date' }}</p>
                        <div class="mt-2 max-w-sm"><x-ui.progress :value="$project->progress" /></div>
                    </div>
                    <x-ui.badge :tone="$project->status->tone()" dot>{{ $project->status->label() }}</x-ui.badge>
                </a>
            @empty
                <x-ui.empty title="No projects linked yet" icon="folder">When the Hub links your organisation to a project, it appears here and you are notified.</x-ui.empty>
            @endforelse
            @if ($summary['projects'] > $projects->count())
                <div class="border-t border-slate-100 px-5 py-3 text-right">
                    <a href="{{ route('partner.projects.index') }}" class="text-sm font-semibold text-uew-royal">All {{ $summary['projects'] }} projects</a>
                </div>
            @endif
        </x-ui.card>

        <div class="space-y-6">
            <x-ui.card title="Latest updates">
                @forelse ($activity as $entry)
                    <div class="flex gap-3 border-b border-slate-100 py-2.5 text-sm first:pt-0 last:border-0 last:pb-0">
                        <x-ui.icon name="clock" class="mt-0.5 size-4 shrink-0 text-slate-400" />
                        <div class="min-w-0">
                            <p class="text-slate-700">{{ $entry->description }}</p>
                            <p class="text-xs text-slate-400">{{ $entry->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No updates yet.</p>
                @endforelse
            </x-ui.card>

            <x-ui.card title="People from {{ $organization->name }}">
                <ul class="space-y-2 text-sm">
                    @foreach ($team as $person)
                        <li class="flex justify-between gap-2"><span class="truncate font-medium text-slate-800">{{ $person->name }}</span><span class="text-xs text-slate-400">{{ $person->last_login_at?->diffForHumans() ?? 'not signed in yet' }}</span></li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>
    </div>

    @if ($publications->isNotEmpty())
        <x-ui.card title="Publications from your projects" class="mt-6">
            <ul class="divide-y divide-slate-100">
                @foreach ($publications as $publication)
                    <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                        <span class="min-w-0"><span class="block truncate font-medium text-slate-900">{{ $publication->title }}</span><span class="text-xs text-slate-500">{{ $publication->type }} · {{ $publication->publish_date?->format('j M Y') }}</span></span>
                        @if ($publication->pdf_file_path)
                            <x-ui.button :href="route('site.documents.publication', $publication)" variant="secondary" size="xs" icon="download">PDF</x-ui.button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif
</x-layouts.partner>
