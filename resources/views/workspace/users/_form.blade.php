{{-- Expects $user, $roles --}}
@php
    $selectedRole = old('role', $user->role?->value ?? 'viewer');
    $isSelf = $user->exists && auth()->user()?->is($user);
@endphp
<div class="grid gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        <x-ui.card title="Profile">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="name" label="Full name" :value="$user->name" required />
                <x-ui.input name="email" type="email" label="Email address" :value="$user->email" required hint="Used to sign in." />
                <x-ui.input name="department" label="Department or office" :value="$user->department" wrap="sm:col-span-2" />
            </div>
        </x-ui.card>

        <x-ui.card title="Role" description="Choose the least access this person needs.">
            <fieldset class="grid gap-3 sm:grid-cols-2">
                <legend class="sr-only">Role</legend>
                @if ($isSelf)<p class="sm:col-span-2 rounded-lg bg-amber-50 px-3 py-2 text-xs font-medium text-amber-900 ring-1 ring-amber-200 ring-inset">You can't change your own role. Another Hub Director can.</p>@endif
                @foreach ($roles as $role)
                    <label class="flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-4 has-[:checked]:border-uew-royal has-[:checked]:bg-blue-50/50">
                        <input type="radio" name="role" value="{{ $role->value }}" @checked($selectedRole === $role->value) @disabled($isSelf && $selectedRole !== $role->value) class="mt-0.5 size-4 border-slate-300 text-uew-navy focus:ring-uew-royal">
                        <span>
                            <x-ui.badge :tone="$role->tone()">{{ $role->label() }}</x-ui.badge>
                            <span class="mt-1.5 block text-xs leading-relaxed text-slate-500">{{ $role->description() }}</span>
                        </span>
                    </label>
                @endforeach
            </fieldset>
            @error('role')<p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
        </x-ui.card>
    </div>

    <div class="space-y-6">
        <x-ui.card :title="$user->exists ? 'Reset password' : 'Sign-in details'">
            @unless ($user->exists)
                <p class="mb-4 flex gap-2 rounded-lg bg-blue-50 px-3 py-2.5 text-xs leading-relaxed text-slate-700 ring-1 ring-blue-200 ring-inset"><x-ui.icon name="mail" class="mt-0.5 size-4 shrink-0 text-uew-royal" /> We e-mail an invitation with their role, what it allows, where to sign in and a button to choose their own password (valid {{ \App\Services\VerificationService::INVITATION_HOURS }} hours). No password is ever e-mailed.</p>
            @endunless
            <div class="space-y-4">
                <x-ui.input name="password" type="password" :label="$user->exists ? 'New password' : 'Temporary password (optional)'" :required="false" autocomplete="new-password"
                    :hint="$user->exists ? 'Leave blank to keep the current password. Changing it signs the person out of other devices.' : 'Optional. Leave blank so only they ever know their password. If you set one, share it in person; they must change it when they first sign in.'" />
                <x-ui.input name="password_confirmation" type="password" label="Confirm password" :required="false" autocomplete="new-password" />
            </div>
        </x-ui.card>

        <div class="flex flex-col gap-2">
            <x-ui.button type="submit" size="lg" icon="check">{{ $user->exists ? 'Save changes' : 'Create account and send invitation' }}</x-ui.button>
            <x-ui.button :href="route('workspace.users.index')" variant="ghost">Cancel</x-ui.button>
        </div>
    </div>
</div>
