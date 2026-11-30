<x-layouts.partner title="Projects" description="Every project your organisation is linked to, including ones that are not shown on the public website.">
    @if ($projects->isNotEmpty())
        <x-slot:actions>
            <x-ui.export-menu route="partner.projects.export" label="Download" :formats="[\App\Enums\ExportFormat::Xlsx, \App\Enums\ExportFormat::Csv]" />
        </x-slot:actions>
    @endif
    @if ($projects->isEmpty())
        <x-ui.card><x-ui.empty title="No projects linked yet" icon="folder">When the Hub links your organisation to a project, it appears here.</x-ui.empty></x-ui.card>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($projects as $project)
                <a href="{{ route('partner.projects.show', $project) }}" class="group flex flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-card transition hover:border-uew-royal/40 hover:shadow-card-hover">
                    <div class="flex items-start justify-between gap-3">
                        <x-ui.badge :tone="$project->status->tone()" dot>{{ $project->status->label() }}</x-ui.badge>
                        @unless ($project->is_public)<x-ui.badge tone="slate" size="xs">Not public</x-ui.badge>@endunless
                    </div>
                    <h2 class="mt-3 font-bold text-slate-900 group-hover:text-uew-royal">{{ $project->title }}</h2>
                    <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $project->summary }}</p>
                    <div class="mt-auto pt-4"><x-ui.progress :value="$project->progress" label="People reached" /></div>
                </a>
            @endforeach
        </div>
        <div class="mt-6">{{ $projects->links() }}</div>
    @endif
</x-layouts.partner>
