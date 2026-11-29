{{--
    Shared error page. Each errors/{code}.blade.php includes it with:
      code, title, message, icon, tone (gold|red|blue|slate), hint (optional), links (optional)
    Kept free of database calls so it still renders when the database is the failure.
--}}
@php
    use App\Support\RequestId;

    $user = auth()->user();
    $home = $user?->homeUrl() ?? url('/');
    $homeLabel = $user ? 'Go to my dashboard' : 'Go to the homepage';
    $previous = url()->previous();
    $canGoBack = $previous && $previous !== url()->current() && str_starts_with($previous, url('/'));
    $tones = [
        'gold' => ['bg-amber-100 text-amber-700 ring-amber-200', 'from-amber-400/20'],
        'red' => ['bg-red-100 text-red-700 ring-red-200', 'from-red-400/20'],
        'blue' => ['bg-blue-100 text-uew-royal ring-blue-200', 'from-blue-400/20'],
        'slate' => ['bg-slate-100 text-slate-600 ring-slate-200', 'from-slate-400/20'],
    ];
    [$badge, $glow] = $tones[$tone ?? 'blue'] ?? $tones['blue'];
    $links = $links ?? [
        ['Programmes', url('/programmes')],
        ['Projects', url('/projects')],
        ['News', url('/news')],
        ['Contact the Hub', url('/contact')],
    ];
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | UEW Innovation Hub</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="min-h-full bg-uew-canvas font-sans text-slate-800 antialiased">
    <div class="pointer-events-none fixed inset-x-0 top-0 h-80 bg-gradient-to-b {{ $glow }} to-transparent"></div>

    <header class="relative mx-auto flex max-w-5xl items-center justify-between px-6 py-6">
        <a href="{{ url('/') }}" class="flex items-center gap-3">
            <img src="{{ asset('images/innovation_hub_logo.jpg') }}" alt="" width="40" height="40" class="size-10 rounded-lg bg-white object-contain p-0.5 shadow-sm ring-1 ring-slate-200">
            <span class="text-sm leading-tight font-bold text-uew-navy">UEW Innovation Hub<br><span class="text-xs font-medium text-slate-500">University of Education, Winneba</span></span>
        </a>
        @if ($user)
            <span class="hidden text-xs text-slate-500 sm:block">Signed in as <strong class="text-slate-700">{{ $user->name }}</strong></span>
        @endif
    </header>

    <main id="main" class="relative mx-auto max-w-5xl px-6 pt-8 pb-16 sm:pt-16">
        <div class="grid items-center gap-12 lg:grid-cols-[1fr_20rem]">
            <section>
                <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 font-mono text-xs font-bold tracking-widest ring-1 {{ $badge }}">
                    <x-ui.icon :name="$icon ?? 'warning'" class="size-4" />
                    ERROR {{ $code }}
                </span>
                <h1 class="mt-5 text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl">{{ $title }}</h1>
                <p class="mt-4 max-w-xl text-lg leading-relaxed text-slate-600">{{ $message }}</p>
                @isset($hint)
                    <p class="mt-3 max-w-xl text-sm text-slate-500">{{ $hint }}</p>
                @endisset

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ $home }}" class="inline-flex items-center gap-2 rounded-lg bg-uew-navy px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-uew-navy-deep focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-uew-royal">
                        <x-ui.icon name="home" class="size-4" /> {{ $homeLabel }}
                    </a>
                    @if ($canGoBack)
                        <a href="{{ $previous }}" class="inline-flex items-center gap-2 rounded-lg bg-white px-5 py-3 text-sm font-semibold text-slate-700 ring-1 ring-slate-300 ring-inset hover:bg-slate-50">
                            <x-ui.icon name="arrow-left" class="size-4" /> Back to the previous page
                        </a>
                    @endif
                    @isset($action)
                        <a href="{{ $action[1] }}" class="inline-flex items-center gap-2 rounded-lg bg-white px-5 py-3 text-sm font-semibold text-uew-royal ring-1 ring-uew-royal/30 ring-inset hover:bg-blue-50">{{ $action[0] }}</a>
                    @endisset
                </div>

                @if (($showReference ?? false) || $code >= 500)
                    <p class="mt-8 inline-flex items-center gap-2 rounded-lg bg-white px-3 py-2 font-mono text-xs text-slate-600 ring-1 ring-slate-200">
                        Reference <strong class="text-slate-900">{{ RequestId::short() }}</strong>
                        <span class="text-slate-400">Quote this if you contact the Hub.</span>
                    </p>
                @endif
            </section>

            <nav aria-label="Helpful links" class="rounded-2xl border border-slate-200 bg-white/80 p-6 shadow-card backdrop-blur">
                <h2 class="text-xs font-semibold tracking-wider text-slate-500 uppercase">You might be looking for</h2>
                <ul class="mt-4 space-y-1">
                    @foreach ($links as [$label, $href])
                        <li>
                            <a href="{{ $href }}" class="flex items-center justify-between rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 hover:text-uew-royal">
                                {{ $label }} <x-ui.icon name="chevron-right" class="size-4 text-slate-400" />
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-5 border-t border-slate-100 pt-4 text-xs text-slate-500">
                    Still stuck? E-mail <a href="mailto:{{ config('hub.contact_email') }}" class="font-semibold text-uew-royal">{{ config('hub.contact_email') }}</a>
                </p>
            </nav>
        </div>
    </main>
</body>
</html>
