<x-layouts.workspace :title="'Edit ' . $organization->name">
    <x-ui.page-header title="Edit partner" :description="$organization->name" :back="route('workspace.organizations.index')" back-label="Partners" />

    <form method="POST" action="{{ route('workspace.organizations.update', $organization) }}">
        @csrf
        @method('PUT')
        @include('workspace.organizations._form')
    </form>

    <x-ui.card title="Partner portal accounts" class="max-w-3xl" description="People from {{ $organization->name }} who can sign in to see the projects this organisation is linked to: progress, reach, reports and updates. They cannot change anything in the workspace.">
        @error('partner')<x-ui.alert tone="danger" class="mb-4">{{ $message }}</x-ui.alert>@enderror
        @if ($partnerAccounts->isNotEmpty())
            <ul class="mb-5 divide-y divide-slate-100 rounded-lg border border-slate-200">
                @foreach ($partnerAccounts as $account)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                        <span class="min-w-0">
                            <span class="block truncate font-medium text-slate-900">{{ $account->name }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ $account->email }} · {{ $account->last_login_at ? 'last signed in '.$account->last_login_at->diffForHumans() : 'not signed in yet' }}</span>
                        </span>
                        <span class="flex items-center gap-2">
                            <x-ui.badge :tone="$account->is_active ? 'green' : 'slate'" size="xs">{{ $account->is_active ? 'Active' : 'Deactivated' }}</x-ui.badge>
                            @if ($account->is_active)
                                <form method="POST" action="{{ route('workspace.organizations.partners.resend', [$organization, $account]) }}">@csrf<x-ui.button type="submit" variant="ghost" size="xs" icon="mail">Resend invitation</x-ui.button></form>
                            @endif
                            <x-ui.confirm-form :action="route('workspace.organizations.partners.toggle', [$organization, $account])" method="PATCH"
                                :message="$account->is_active ? 'Deactivate '.e($account->name).'? They are signed out at once.' : 'Let '.e($account->name).' sign in again?'"
                                :label="$account->is_active ? 'Deactivate' : 'Reactivate'" :variant="$account->is_active ? 'danger-ghost' : 'ghost'" :icon="$account->is_active ? 'lock' : 'check'" size="xs" />
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
        @can('update', $organization)
            <form method="POST" action="{{ route('workspace.organizations.partners.store', $organization) }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                @csrf
                <x-ui.input name="name" label="Name" required />
                <x-ui.input name="email" type="email" label="E-mail" required />
                <x-ui.button type="submit" icon="send">Invite</x-ui.button>
            </form>
            <p class="mt-2 text-xs text-slate-500">They get an e-mail to choose their own password. You never see or set it.</p>
        @endcan
    </x-ui.card>

    @can('delete', $organization)
        <x-ui.card title="Remove partner" class="max-w-3xl">
            @if ($organization->projects_count > 0)
                <p class="text-sm text-slate-600">{{ $organization->name }} is linked to {{ $organization->projects_count }} {{ Str::plural('project', $organization->projects_count) }}. Remove it from those projects before deleting it.</p>
            @else
                <p class="text-sm text-slate-600">This partner is not linked to any project and can be removed.</p>
                <x-ui.confirm-form class="mt-4 block" :action="route('workspace.organizations.destroy', $organization)" :message="'Remove ' . $organization->name . '?'" label="Remove partner" variant="danger" />
            @endif
        </x-ui.card>
    @endcan
</x-layouts.workspace>
