@props(['user'])
{{-- Personal access tokens for the authenticated API, shared by the member, partner and staff account pages. --}}
@php
    $tokens = $user->apiTokens()->latest()->get();
    $abilities = \App\Enums\ApiAbility::forRole($user->role);
@endphp
<x-ui.card title="API tokens" description="Let an app or a spreadsheet read your own data through the Hub API (/api/v2/me). A token can only read what you choose, and it expires." id="api-tokens">
    @if (session('api_token_plain'))
        <x-ui.alert tone="warning" title="Copy your new token now" class="mb-4">
            <p>It is shown only once. Store it like a password.</p>
            <code class="mt-2 block rounded bg-white px-2 py-1.5 font-mono text-xs break-all text-slate-900 select-all ring-1 ring-amber-200">{{ session('api_token_plain') }}</code>
        </x-ui.alert>
    @endif

    @if ($tokens->isNotEmpty())
        <ul class="mb-5 divide-y divide-slate-100 rounded-lg border border-slate-200">
            @foreach ($tokens as $token)
                <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                    <span class="min-w-0">
                        <span class="block font-medium text-slate-900">{{ $token->name }}</span>
                        <span class="block text-xs text-slate-500">
                            {{ implode(', ', $token->abilities) }} ·
                            {{ $token->isExpired() ? 'expired' : 'expires '.$token->expires_at->format('j M Y') }} ·
                            {{ $token->last_used_at ? 'last used '.$token->last_used_at->diffForHumans() : 'never used' }}
                        </span>
                    </span>
                    <x-ui.confirm-form :action="route('account.tokens.destroy', $token)" :message="'Revoke &quot;'.e($token->name).'&quot;? Apps using it stop working.'" label="Revoke" size="xs" />
                </li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('account.tokens.store') }}#api-tokens" class="space-y-4">
        @csrf
        <x-ui.input name="name" label="Token name" required maxlength="80" hint="Where you will use it, for example: Board report spreadsheet." />
        <fieldset>
            <legend class="text-sm font-semibold text-slate-800">It may</legend>
            @error('abilities')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
            <div class="mt-2 space-y-1.5">
                @foreach ($abilities as $ability)
                    <label class="flex items-center gap-2.5 text-sm text-slate-700">
                        <input type="checkbox" name="abilities[]" value="{{ $ability->value }}" @checked(in_array($ability->value, old('abilities', []), true)) class="size-4 rounded border-slate-300 text-uew-navy focus:ring-uew-royal">
                        {{ $ability->label() }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <x-ui.select name="lifetime" label="Expires after" :options="collect(\App\Services\ApiTokenService::LIFETIMES)->mapWithKeys(fn ($d) => [$d => $d.' days'])->all()" :value="old('lifetime', 90)" />
        <x-ui.button type="submit" variant="secondary" icon="lock">Create token</x-ui.button>
    </form>
</x-ui.card>
