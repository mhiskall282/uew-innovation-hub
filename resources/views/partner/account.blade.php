<x-layouts.partner title="Organisation & access" description="Your organisation's contact details, your own account, and exactly what partner accounts can and cannot do.">
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="What partner accounts can do" description="Partner access is read-only and limited to your own organisation. The Hub manages projects, partners and accounts.">
                <ul class="space-y-2 text-sm">
                    @foreach ([
                        [true, 'See every project your organisation is linked to, including ones that are not public'],
                        [true, 'See progress, reach and funding figures for those projects'],
                        [true, 'Download project reports and publications'],
                        [true, 'Get notified when a project changes status or a new report is uploaded'],
                        [true, 'Update your organisation website and contact e-mail'],
                        [false, 'See projects your organisation is not linked to, or other partners\' data'],
                        [false, 'Edit projects, applications or anything in the staff workspace'],
                        [false, 'Add or remove people from your organisation (ask the Hub)'],
                    ] as [$allowed, $text])
                        <li class="flex items-start gap-2.5">
                            <x-ui.icon :name="$allowed ? 'check-circle' : 'x'" class="mt-0.5 size-4 shrink-0 {{ $allowed ? 'text-emerald-600' : 'text-slate-400' }}" />
                            <span class="{{ $allowed ? 'text-slate-800' : 'text-slate-500' }}">{{ $text }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>

            <x-ui.card :title="$organization->name">
                <form method="POST" action="{{ route('partner.account.organization') }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <x-ui.input name="website" type="url" label="Website" :value="old('website', $organization->website)" hint="Shown on the Hub's partners page." />
                    <x-ui.input name="contact_email" type="email" label="Contact e-mail for the Hub" :value="old('contact_email', $organization->contact_email)" hint="Only Hub staff see this." />
                    <div class="flex justify-end"><x-ui.button type="submit" icon="check">Save organisation details</x-ui.button></div>
                </form>
            </x-ui.card>

            <x-ui.card title="People from {{ $organization->name }}" padding="p-0">
                <ul class="divide-y divide-slate-100">
                    @foreach ($team as $person)
                        <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                            <span class="min-w-0"><span class="block truncate font-medium text-slate-900">{{ $person->name }}</span><span class="block truncate text-xs text-slate-500">{{ $person->email }}</span></span>
                            <x-ui.badge :tone="$person->is_active ? 'green' : 'slate'" size="xs">{{ $person->is_active ? 'Active' : 'Deactivated' }}</x-ui.badge>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Your name">
                <form method="POST" action="{{ route('partner.account.profile') }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <x-ui.input name="name" label="Full name" :value="old('name', $user->name)" required />
                    <p class="text-xs text-slate-500">Signed in as {{ $user->email }}</p>
                    <x-ui.button type="submit" variant="secondary" icon="check" class="w-full">Save name</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Change password">
                <form method="POST" action="{{ route('partner.account.password') }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <x-ui.input name="current_password" type="password" label="Current password" required autocomplete="current-password" />
                    <x-ui.input name="password" type="password" label="New password" required autocomplete="new-password" />
                    <x-ui.input name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
                    <x-ui.button type="submit" icon="lock" class="w-full">Update password</x-ui.button>
                </form>
            </x-ui.card>
        </div>
    </div>
    <div class="mt-6"><x-account.api-tokens :user="$user" /></div>
</x-layouts.partner>
