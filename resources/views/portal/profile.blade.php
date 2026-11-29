<x-layouts.portal title="Profile & settings" description="Keep your details up to date. Reviewers see them with your applications.">
    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('portal.profile.update') }}" class="space-y-6 lg:col-span-2">
            @csrf
            @method('PUT')
            @if ($errors->hasAny(['name', 'phone', 'affiliation', 'institution', 'department', 'bio', 'interests']))
                <x-ui.alert tone="danger">Please check the highlighted fields.</x-ui.alert>
            @endif
            @include('portal.partials.profile-fields')
            <div class="flex justify-end"><x-ui.button type="submit" size="lg" icon="check">Save profile</x-ui.button></div>
        </form>

        <div class="space-y-6">
            <x-ui.card title="Account">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">E-mail</dt><dd class="truncate font-medium text-slate-900">{{ $user->email }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Verified</dt><dd class="font-medium text-emerald-700">{{ $user->email_verified_at?->format('j M Y') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Member since</dt><dd class="font-medium text-slate-900">{{ $user->created_at->format('j M Y') }}</dd></div>
                </dl>
                <div class="mt-5"><p class="mb-1 text-xs font-semibold text-slate-600">Profile completeness</p><x-ui.progress :value="$user->profileCompleteness()" :label="null" /></div>
            </x-ui.card>

            <x-ui.card title="Change password">
                <form method="POST" action="{{ route('portal.profile.password') }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <x-ui.input name="current_password" type="password" label="Current password" required autocomplete="current-password" />
                    <x-ui.input name="password" type="password" label="New password" required autocomplete="new-password" />
                    <x-ui.input name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
                    <x-ui.button type="submit" icon="lock" class="w-full">Update password</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="E-mail address" id="email">
                @if ($user->pending_email)
                    <p class="text-sm text-slate-600">Enter the 6-digit code we sent to <strong class="text-slate-900">{{ $user->pending_email }}</strong>. Until then you keep using {{ $user->email }}.</p>
                    <form method="POST" action="{{ route('portal.profile.email.confirm') }}" class="mt-4 space-y-4">
                        @csrf
                        <x-ui.input name="code" label="Code" required inputmode="numeric" autocomplete="one-time-code" />
                        <x-ui.button type="submit" icon="check" class="w-full">Confirm new address</x-ui.button>
                    </form>
                @else
                    <form method="POST" action="{{ route('portal.profile.email') }}" class="space-y-4">
                        @csrf
                        <x-ui.input name="email" type="email" label="New e-mail address" required autocomplete="email" hint="We send a code to the new address to prove it is yours." />
                        <x-ui.input name="current_password" type="password" label="Current password" required autocomplete="current-password" />
                        <x-ui.button type="submit" variant="secondary" icon="mail" class="w-full">Send code</x-ui.button>
                    </form>
                @endif
            </x-ui.card>
            <x-ui.card title="Your data">
                <p class="text-sm text-slate-600">Download a copy of your profile, applications, messages, reports and badges as a JSON file.</p>
                <x-ui.button :href="route('portal.profile.export')" variant="secondary" icon="download" class="mt-4 w-full">Download my data</x-ui.button>
            </x-ui.card>
            <x-ui.card title="Delete account">
                <p class="text-sm text-slate-600">Your profile is erased and you are signed out. Submitted applications stay in the programme records without your name or contact details. Drafts are deleted. This cannot be undone.</p>
                <form method="POST" action="{{ route('portal.profile.destroy') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('DELETE')
                    <x-ui.input name="current_password" type="password" label="Current password" required autocomplete="current-password" id="delete_current_password" />
                    <x-ui.input name="confirm" label="Type DELETE to confirm" required autocomplete="off" />
                    <x-ui.button type="submit" variant="danger" icon="trash" class="w-full">Delete my account</x-ui.button>
                </form>
            </x-ui.card>        </div>
    </div>
    <div class="mt-6"><x-account.api-tokens :user="auth()->user()" /></div>
</x-layouts.portal>
