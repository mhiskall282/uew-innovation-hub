<x-layouts.workspace title="System health">
    <x-ui.page-header title="System health" description="Live checks of the database, queue, scheduler and storage, settings that need attention, and every server error with how often it happened. Refresh the page to check again." />

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3" aria-label="Dependency checks">
        @foreach ($checks as $check)
            <div class="flex items-start gap-3 rounded-xl border bg-white p-4 shadow-card {{ $check['ok'] ? 'border-slate-200' : 'border-red-300' }}">
                <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full {{ $check['ok'] ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600' }}">
                    <x-ui.icon :name="$check['ok'] ? 'check-circle' : 'warning'" class="size-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-900">{{ $check['name'] }}
                        <span class="ml-1 font-mono text-[11px] font-bold {{ $check['ok'] ? 'text-emerald-600' : 'text-red-600' }}">{{ $check['ok'] ? 'OK' : 'FAILING' }}</span>
                    </p>
                    <p class="mt-0.5 text-xs break-words text-slate-600">{{ $check['detail'] }}</p>
                </div>
            </div>
        @endforeach
    </section>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card title="Settings that need attention" class="lg:col-span-2">
            @if ($risks === [])
                <x-ui.empty title="No configuration risks found" icon="shield" />
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($risks as $risk)
                        <li class="py-3 first:pt-0 last:pb-0">
                            <div class="flex items-center gap-2">
                                <x-ui.badge :tone="['critical' => 'red', 'warning' => 'gold', 'info' => 'slate'][$risk['level']] ?? 'slate'" size="xs">{{ ucfirst($risk['level']) }}</x-ui.badge>
                                <span class="font-mono text-xs font-semibold text-slate-800">{{ $risk['key'] }}</span>
                            </div>
                            <p class="mt-1 text-sm text-slate-700">{{ $risk['message'] }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">Fix: {{ $risk['fix'] }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card title="Environment">
            <dl class="space-y-2 text-sm">
                @foreach ($environment as $label => $value)
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ $label }}</dt><dd class="truncate font-mono text-xs font-medium text-slate-900">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </x-ui.card>
    </div>

    <x-ui.card :title="'Server errors ('.$serverErrors->total().' open, '.$resolvedCount.' resolved)'" padding="p-0">
        @if ($serverErrors->isEmpty())
            <x-ui.empty title="No open server errors" icon="check-circle" />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-5 py-3">Error</th>
                            <th scope="col" class="px-3 py-3">Where</th>
                            <th scope="col" class="px-3 py-3 text-right">Times</th>
                            <th scope="col" class="px-3 py-3">Last seen</th>
                            <th scope="col" class="px-5 py-3 text-right"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($serverErrors as $error)
                            <tr class="align-top hover:bg-slate-50/60">
                                <td class="max-w-md px-5 py-3">
                                    <p class="font-mono text-xs font-semibold text-red-700">{{ $error->shortException() }}</p>
                                    <p class="mt-1 text-xs break-words text-slate-700">{{ \Illuminate\Support\Str::limit($error->message, 220) }}</p>
                                    <p class="mt-1 font-mono text-[11px] text-slate-400">{{ $error->file }}:{{ $error->line }}</p>
                                </td>
                                <td class="px-3 py-3 font-mono text-[11px] text-slate-600">
                                    {{ $error->method }} {{ $error->path }}
                                    @if ($error->route)<br><span class="text-slate-400">{{ $error->route }}</span>@endif
                                    @if ($error->user)<br><span class="text-slate-500">{{ $error->user->name }}</span>@endif
                                </td>
                                <td class="px-3 py-3 text-right font-mono text-sm font-semibold text-slate-900">{{ number_format($error->occurrences) }}</td>
                                <td class="px-3 py-3 text-xs whitespace-nowrap text-slate-600">
                                    <time datetime="{{ $error->last_seen_at->toIso8601String() }}">{{ $error->last_seen_at->diffForHumans() }}</time>
                                    <br><span class="font-mono text-[11px] text-slate-400" title="Reference shown to the user">ref {{ substr((string) $error->request_id, 0, 8) }}</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <form method="POST" action="{{ route('workspace.health.errors.resolve', $error) }}">
                                        @csrf
                                        <x-ui.button type="submit" size="xs" variant="secondary" icon="check">Resolved</x-ui.button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $serverErrors->links() }}</div>
        @endif
    </x-ui.card>

    <x-ui.card :title="'Failed background jobs ('.$failedJobs->count().')'" description="E-mails and broadcasts that could not be sent. Retry once the cause (for example SMTP settings) is fixed." padding="p-0">
        @if ($failedJobs->isEmpty())
            <x-ui.empty title="No failed jobs" icon="check-circle" />
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($failedJobs as $job)
                    @php($payload = json_decode($job->payload, true) ?: [])
                    <li class="flex flex-wrap items-start justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ class_basename($payload['displayName'] ?? 'Job') }} <span class="font-mono text-[11px] font-normal text-slate-400">{{ $job->queue }}</span></p>
                            <p class="mt-1 text-xs break-words text-slate-600">{{ \Illuminate\Support\Str::limit(strtok($job->exception, "\n"), 240) }}</p>
                            <p class="mt-1 text-[11px] text-slate-400">Failed {{ \Illuminate\Support\Carbon::parse($job->failed_at)->diffForHumans() }}</p>
                        </div>
                        <div class="flex gap-2">
                            <form method="POST" action="{{ route('workspace.health.jobs.retry', $job->uuid) }}">@csrf<x-ui.button type="submit" size="xs" icon="send">Retry</x-ui.button></form>
                            <x-ui.confirm-form :action="route('workspace.health.jobs.forget', $job->uuid)" method="DELETE" message="Discard this failed job? It will not be sent." label="Discard" size="xs" />
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</x-layouts.workspace>
