@props(['user'])
{{--
    Bell with the unread count and the latest notifications. Rendered on the
    server, then kept up to date by the liveNotifications Alpine component
    (resources/js/live-notifications.js), which polls notifications.feed.
--}}
@php
    use App\Http\Controllers\NotificationController;

    // A missing table (migration not yet run) must never take a page down.
    try {
        $unread = $user->unreadNotifications()->count();
        $latest = $user->notifications()->take(NotificationController::FEED_SIZE)->get();
    } catch (\Illuminate\Database\QueryException $e) {
        report($e);
        $unread = 0;
        $latest = collect();
    }

    $initial = [
        'unread' => $unread,
        'items' => $latest->map(fn ($n) => [
            'id' => $n->id,
            'title' => (string) ($n->data['title'] ?? 'Notification'),
            'body' => (string) ($n->data['body'] ?? ''),
            'unread' => $n->read_at === null,
            'time' => $n->created_at?->diffForHumans(),
            'url' => route('notifications.open', $n->id),
        ])->values()->all(),
        'feedUrl' => route('notifications.feed'),
        'pollSeconds' => NotificationController::POLL_SECONDS,
    ];
@endphp
<div class="relative" x-data="liveNotifications(@js($initial))" @click.outside="open = false" @keydown.escape="open = false">
    <button type="button" @click="open = ! open" :aria-expanded="open" aria-haspopup="true"
            class="relative inline-flex size-10 items-center justify-center rounded-full text-slate-600 ring-1 ring-slate-200 ring-inset transition hover:bg-slate-50 hover:text-uew-navy focus-visible:outline-2 focus-visible:outline-uew-royal">
        <x-ui.icon name="bell" class="size-5" />
        <span class="sr-only">Notifications<span x-show="unread > 0">, <span x-text="unread">{{ $unread }}</span> unread</span></span>
        <span x-show="unread > 0" @if (! $unread) x-cloak @endif x-text="badge"
              class="absolute -top-0.5 -right-0.5 flex min-w-5 items-center justify-center rounded-full bg-red-500 px-1 font-mono text-[10px] leading-5 font-bold text-white ring-2 ring-white" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>
    </button>
    <span class="sr-only" role="status" aria-live="polite" x-text="announcement"></span>

    <div x-show="open" x-cloak x-transition.origin.top.right
         class="absolute right-0 z-50 mt-2 w-[22rem] max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-card-hover">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <p class="text-sm font-bold text-slate-900">Notifications <span class="ml-1 inline-flex size-1.5 rounded-full bg-emerald-500 align-middle" title="Updates automatically"></span></p>
            <form method="POST" action="{{ route('notifications.read-all') }}" x-show="unread > 0">
                @csrf
                <button type="submit" class="text-xs font-semibold text-uew-royal hover:underline">Mark all read</button>
            </form>
        </div>
        <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
            <template x-for="item in items" :key="item.id">
                <li>
                    <a :href="item.url" class="flex gap-3 px-4 py-3 hover:bg-slate-50" :class="item.unread && 'bg-blue-50/40'">
                        <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full" :class="item.unread ? 'bg-uew-navy text-white' : 'bg-slate-100 text-slate-500'">
                            <x-ui.icon name="bell" class="size-4" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-[13px] font-semibold text-slate-900" x-text="item.title"></span>
                            <span class="mt-0.5 line-clamp-2 block text-xs text-slate-600" x-text="item.body"></span>
                            <span class="mt-1 block text-[11px] text-slate-500" x-text="item.time"></span>
                        </span>
                    </a>
                </li>
            </template>
            <li x-show="items.length === 0" class="px-4 py-8 text-center text-sm text-slate-500">You're all caught up.</li>
        </ul>
        <a href="{{ route('notifications.index') }}" class="block border-t border-slate-100 bg-slate-50/60 px-4 py-2.5 text-center text-xs font-semibold text-uew-navy hover:bg-slate-100">See all notifications</a>
    </div>
</div>
