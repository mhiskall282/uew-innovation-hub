<x-layouts.workspace title="Deleted items">
    <x-ui.page-header title="Deleted items" description="Records that were archived or deleted. Restore one to put it back exactly as it was. You only see the types you are allowed to delete, and every restore is recorded in the audit log." />

    @foreach ($sections as $section)
        <x-ui.card :title="$section['label'].' ('.$section['total'].')'" padding="p-0">
            @if ($section['items']->isEmpty())
                <x-ui.empty title="Nothing deleted" icon="archive" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50/80 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                            <tr>
                                <th scope="col" class="px-5 py-3">Title</th>
                                <th scope="col" class="px-3 py-3">Deleted</th>
                                <th scope="col" class="px-5 py-3 text-right"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($section['items'] as $item)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-5 py-3 font-medium text-slate-900">{{ $item->getAttribute($section['title']) }}</td>
                                    <td class="px-3 py-3 font-mono text-[11px] whitespace-nowrap text-slate-500">
                                        <time datetime="{{ $item->deleted_at->toIso8601String() }}">{{ $item->deleted_at->format('d M Y, H:i') }}</time>
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <form method="POST" action="{{ route('workspace.recycle-bin.restore', ['type' => $section['key'], 'id' => $item->id]) }}">
                                            @csrf
                                            <x-ui.button type="submit" size="xs" variant="secondary" icon="archive">Restore</x-ui.button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($section['total'] > $perType)
                    <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">Showing the {{ $perType }} most recently deleted.</p>
                @endif
            @endif
        </x-ui.card>
    @endforeach
</x-layouts.workspace>
