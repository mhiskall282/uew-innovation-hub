<x-layouts.workspace title="Permission groups">
    <x-ui.page-header title="Permission groups" description="Give chosen staff extra permissions on top of their role, without changing the role itself. For example, a Communications Intern in a &quot;Gallery publishers&quot; group can publish albums. Permissions add up: a person has everything their role allows plus everything their groups allow.">
        <x-slot:actions>
            <x-ui.button :href="route('workspace.groups.create')" icon="plus">New group</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($groups->isEmpty())
        <x-ui.card>
            <x-ui.empty title="No permission groups yet" icon="shield">Create a group when someone needs one or two extra permissions their role does not include.</x-ui.empty>
        </x-ui.card>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($groups as $group)
                <x-ui.card>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900">{{ $group->name }}</h2>
                            @if ($group->description)<p class="mt-1 text-sm text-slate-600">{{ $group->description }}</p>@endif
                        </div>
                        <x-ui.badge tone="blue" size="xs">{{ $group->users_count }} {{ \Illuminate\Support\Str::plural('member', $group->users_count) }}</x-ui.badge>
                    </div>
                    <ul class="mt-4 flex flex-wrap gap-1.5">
                        @foreach ($group->permissionList() as $permission)
                            <li><x-ui.badge :tone="in_array($permission, \App\Http\Controllers\Workspace\PermissionGroupController::SENSITIVE, true) ? 'gold' : 'slate'" size="xs">{{ $permission->label() }}</x-ui.badge></li>
                        @endforeach
                    </ul>
                    @if ($group->users->isNotEmpty())
                        <p class="mt-4 text-xs text-slate-500">Members: {{ $group->users->pluck('name')->join(', ') }}</p>
                    @endif
                    <div class="mt-5 flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <x-ui.button :href="route('workspace.groups.edit', $group)" variant="secondary" size="sm" icon="pencil">Edit</x-ui.button>
                        <x-ui.confirm-form :action="route('workspace.groups.destroy', $group)" :message="'Delete the group &quot;'.e($group->name).'&quot;? Its members lose these extra permissions straight away.'" label="Delete" />
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</x-layouts.workspace>
