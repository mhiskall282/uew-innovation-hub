@use('App\Support\Format')
<x-layouts.partner :title="$project->title" :description="$role ? 'Your organisation is the '.strtolower($role).' on this project.' : null">
    <x-slot:actions>
        <x-ui.button :href="route('partner.projects.index')" variant="secondary" icon="arrow-left">All projects</x-ui.button>
        @if ($project->report_file_path)
            <x-ui.button :href="route('partner.projects.report', $project)" icon="download">Download report</x-ui.button>
        @endif
    </x-slot:actions>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="About the project">
                <p class="text-sm leading-relaxed whitespace-pre-line text-slate-700">{{ $project->summary }}</p>
            </x-ui.card>
            <x-ui.card title="Progress">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div><p class="text-xs text-slate-500">People reached</p><p class="font-mono text-2xl font-bold text-slate-900">{{ number_format($project->beneficiaries_reached) }}</p></div>
                    <div><p class="text-xs text-slate-500">Target</p><p class="font-mono text-2xl font-bold text-slate-900">{{ number_format($project->beneficiaries_target) }}</p></div>
                    <div><p class="text-xs text-slate-500">Funding</p><p class="font-mono text-2xl font-bold text-slate-900">{{ Format::moneyCompact($project->grant_amount) }}</p></div>
                </div>
                <div class="mt-5"><x-ui.progress :value="$project->progress" label="Reach against target" /></div>
            </x-ui.card>
            @if ($publications->isNotEmpty())
                <x-ui.card title="Publications">
                    <ul class="divide-y divide-slate-100">
                        @foreach ($publications as $publication)
                            <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                                <span class="font-medium text-slate-900">{{ $publication->title }}</span>
                                @if ($publication->pdf_file_path)<x-ui.button :href="route('site.documents.publication', $publication)" variant="secondary" size="xs" icon="download">PDF</x-ui.button>@endif
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </div>
        <x-ui.card title="Details">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Status</dt><dd><x-ui.badge :tone="$project->status->tone()" dot>{{ $project->status->label() }}</x-ui.badge></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Focus area</dt><dd class="font-medium text-slate-900">{{ $project->category }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Lead researcher</dt><dd class="font-medium text-slate-900">{{ $project->lead_researcher ?: '—' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Dates</dt><dd class="font-medium text-slate-900">{{ $project->start_date?->format('M Y') ?? '?' }} to {{ $project->end_date?->format('M Y') ?? 'ongoing' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">On public site</dt><dd class="font-medium text-slate-900">{{ $project->is_public ? 'Yes' : 'No' }}</dd></div>
            </dl>
            <h3 class="mt-6 text-xs font-semibold tracking-wider text-slate-500 uppercase">Partners</h3>
            <ul class="mt-2 space-y-1 text-sm">
                @foreach ($project->organizations as $organization)
                    <li class="flex justify-between gap-2"><span class="text-slate-800">{{ $organization->name }}</span><span class="text-xs text-slate-500">{{ $organization->pivot->role }}</span></li>
                @endforeach
            </ul>
        </x-ui.card>
    </div>
</x-layouts.partner>
