{{--
    Download menu for an export route that accepts ?format=csv|xlsx|pdf.
    <x-ui.export-menu route="workspace.projects.export" :params="request()->query()" label="Export portfolio" />
--}}
@props([
    'route',
    'params' => [],
    'label' => 'Export',
    'formats' => \App\Enums\ExportFormat::cases(),
    'variant' => 'secondary',
    'size' => 'md',
])
@php
    $params = collect($params)->except(['format', 'page'])->all();
    $menuId = 'export-menu-' . Str::random(6);
@endphp
<div x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false" {{ $attributes->merge(['class' => 'relative inline-block text-left']) }}>
    <x-ui.button type="button" :variant="$variant" :size="$size" icon="download" icon-right="chevron-down"
        @click="open = ! open" ::aria-expanded="open" aria-haspopup="menu" :aria-controls="$menuId">{{ $label }}</x-ui.button>
    <div id="{{ $menuId }}" role="menu" x-show="open" x-cloak x-transition.origin.top.right
         class="absolute right-0 z-30 mt-2 w-72 overflow-hidden rounded-xl bg-white/95 p-1.5 shadow-xl ring-1 shadow-uew-navy/10 ring-slate-200 backdrop-blur">
        <p class="px-3 pt-1.5 pb-1 text-[10px] font-bold tracking-widest text-slate-400 uppercase">Download as</p>
        @foreach ($formats as $format)
            <a role="menuitem" href="{{ route($route, $params + ['format' => $format->value]) }}" @click="open = false"
               class="group flex items-start gap-3 rounded-lg px-3 py-2.5 transition hover:bg-uew-royal/5 focus-visible:bg-uew-royal/5 focus-visible:outline-none">
                <span @class([
                    'mt-0.5 grid size-8 shrink-0 place-items-center rounded-lg ring-1 ring-inset',
                    'bg-emerald-50 text-emerald-700 ring-emerald-200' => $format === \App\Enums\ExportFormat::Csv,
                    'bg-uew-royal/10 text-uew-royal ring-uew-royal/20' => $format === \App\Enums\ExportFormat::Xlsx,
                    'bg-red-50 text-red-700 ring-red-200' => $format === \App\Enums\ExportFormat::Pdf,
                ])><x-ui.icon :name="$format->icon()" class="size-4" /></span>
                <span class="min-w-0">
                    <span class="block text-sm font-semibold text-slate-900 group-hover:text-uew-navy">{{ $format->label() }}</span>
                    <span class="block text-xs text-slate-500">{{ $format->hint() }}</span>
                </span>
            </a>
        @endforeach
    </div>
</div>
