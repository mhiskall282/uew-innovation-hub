@props(['title' => 'Partner portal', 'heading' => null, 'description' => null])
{{-- Partner portal: the public site chrome plus a partner sub-navigation. --}}
@php
    $organization = auth()->user()->organization;
    $tabs = [
        ['Overview', 'partner.dashboard', 'partner.dashboard', 'chart'],
        ['Projects', 'partner.projects.*', 'partner.projects.index', 'folder'],
        ['Notifications', 'notifications.*', 'notifications.index', 'bell'],
        ['Organisation & access', 'partner.account*', 'partner.account', 'shield'],
    ];
@endphp
<x-layouts.site :title="$title">
    <section class="border-b border-slate-200 bg-uew-canvas">
        <div class="mx-auto max-w-7xl px-6 pt-10">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="inline-flex items-center gap-2 text-xs font-bold tracking-widest text-uew-gold-dark uppercase">
                        <x-ui.icon name="building" class="size-4" /> Partner portal · {{ $organization?->name }}
                    </p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $heading ?? $title }}</h1>
                    @if ($description)<p class="mt-1.5 max-w-2xl text-sm text-slate-600">{{ $description }}</p>@endif
                </div>
                @isset($actions)<div class="flex flex-wrap gap-2">{{ $actions }}</div>@endisset
            </div>
            <nav class="-mb-px mt-8 flex gap-6 overflow-x-auto" aria-label="Partner portal">
                @foreach ($tabs as [$label, $match, $route, $icon])
                    <a href="{{ route($route) }}"
                       @class(['inline-flex shrink-0 items-center gap-2 border-b-2 px-1 pb-3 text-sm font-semibold', 'border-uew-navy text-uew-navy' => request()->routeIs($match), 'border-transparent text-slate-500 hover:text-slate-800' => ! request()->routeIs($match)])>
                        <x-ui.icon :name="$icon" class="size-4" /> {{ $label }}
                    </a>
                @endforeach
            </nav>
        </div>
    </section>
    <div class="mx-auto max-w-7xl px-6 py-10">
        {{ $slot }}
    </div>
</x-layouts.site>
