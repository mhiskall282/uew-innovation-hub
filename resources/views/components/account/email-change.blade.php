{{--
    Change the signed-in person's e-mail address. Used on the member, staff and
    partner account pages; the routes are shared (account.email.*).
--}}
@props(['user'])
<x-ui.card title="E-mail address" id="email" {{ $attributes }}>
    <div class="flex items-center gap-3 rounded-lg bg-slate-50 px-3 py-2.5 ring-1 ring-slate-200">
        <x-ui.icon name="mail" class="size-4 shrink-0 text-uew-royal" />
        <span class="min-w-0 flex-1 truncate font-mono text-sm text-slate-800">{{ $user->email }}</span>
        @if ($user->email_verified_at)
            <x-ui.badge tone="green" dot>Verified</x-ui.badge>
        @else
            <x-ui.badge tone="gold">Not verified</x-ui.badge>
        @endif
    </div>

    @if ($user->pending_email)
        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50/60 p-3 text-sm text-slate-700">
            We sent a 6-digit code to <strong class="text-slate-900">{{ $user->pending_email }}</strong>. Enter it to finish. Until then you keep signing in with {{ $user->email }}.
        </div>
        <form method="POST" action="{{ route('account.email.confirm') }}" class="mt-4 space-y-4">
            @csrf
            <x-ui.input name="code" label="Code from the e-mail" required inputmode="numeric" autocomplete="one-time-code" maxlength="12" />
            <x-ui.button type="submit" icon="check" class="w-full">Confirm and verify new address</x-ui.button>
        </form>
        <div x-data="{ resend: false }" class="mt-3">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <p class="text-slate-500">No e-mail? Check spam, or
                    <button type="button" class="font-semibold text-uew-royal hover:underline" @click="resend = ! resend" :aria-expanded="resend">send a new code</button>
                </p>
                <form method="POST" action="{{ route('account.email.cancel') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="font-semibold text-slate-500 hover:text-red-600">Cancel the change</button>
                </form>
            </div>
            <form method="POST" action="{{ route('account.email') }}" x-show="resend" x-cloak class="mt-3 space-y-3">
                @csrf
                <input type="hidden" name="email" value="{{ $user->pending_email }}">
                <x-ui.input name="current_password" type="password" label="Current password" required autocomplete="current-password" id="resend_current_password" />
                <x-ui.button type="submit" variant="secondary" size="sm" icon="send" class="w-full">Send a new code</x-ui.button>
            </form>
        </div>
    @else
        <form method="POST" action="{{ route('account.email') }}" class="mt-4 space-y-4">
            @csrf
            <x-ui.input name="email" type="email" label="New e-mail address" required autocomplete="email" hint="We send a code to the new address to prove it is yours. Your old address is told about the change." />
            <x-ui.input name="current_password" type="password" label="Current password" required autocomplete="current-password" id="email_current_password" />
            <x-ui.button type="submit" variant="secondary" icon="mail" class="w-full">Send code</x-ui.button>
        </form>
    @endif
</x-ui.card>
