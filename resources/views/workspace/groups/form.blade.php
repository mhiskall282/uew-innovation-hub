<x-layouts.workspace :title="$group->exists ? 'Edit permission group' : 'New permission group'">
    <x-ui.page-header :title="$group->exists ? 'Edit '.$group->name : 'New permission group'" description="Tick the permissions this group adds, then choose who is in it. Members keep everything their role already allows." />

    <form method="POST" action="{{ $group->exists ? route('workspace.groups.update', $group) : route('workspace.groups.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if ($group->exists) @method('PUT') @endif

        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="About the group">
                <div class="space-y-4">
                    <x-ui.input name="name" label="Group name" :value="old('name', $group->name)" required maxlength="80" hint="For example: Gallery publishers, Finance reviewers." />
                    <x-ui.textarea name="description" label="What is it for?" :value="old('description', $group->description)" rows="2" maxlength="300" />
                </div>
            </x-ui.card>

            <x-ui.card title="Permissions" description="Gold permissions let people change access, settings or delete records. Give them only to people you trust with the whole platform.">
                @error('permissions')<x-ui.alert tone="danger" class="mb-4">{{ $message }}</x-ui.alert>@enderror
                <div class="space-y-6">
                    @foreach ($permissionsByGroup as $area => $permissions)
                        <fieldset>
                            <legend class="text-xs font-semibold tracking-wider text-slate-500 uppercase">{{ $area }}</legend>
                            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                @foreach ($permissions as $permission)
                                    @php($isSensitive = in_array($permission->value, $sensitive, true))
                                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border px-3 py-2.5 text-sm has-[:checked]:bg-blue-50/60 {{ $isSensitive ? 'border-amber-300 has-[:checked]:border-amber-500' : 'border-slate-200 has-[:checked]:border-uew-royal' }}">
                                        <input type="checkbox" name="permissions[]" value="{{ $permission->value }}" @checked(in_array($permission->value, old('permissions', $selected), true))
                                               class="mt-0.5 size-4 rounded border-slate-300 text-uew-navy focus:ring-uew-royal">
                                        <span>
                                            <span class="block font-medium text-slate-900">{{ $permission->label() }}</span>
                                            <span class="font-mono text-[11px] text-slate-400">{{ $permission->value }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Members" description="Active staff only. Members of the public and partners cannot be added.">
                <div class="max-h-[28rem] space-y-1 overflow-y-auto">
                    @forelse ($staff as $person)
                        <label class="flex cursor-pointer items-center gap-3 rounded-lg px-2 py-2 text-sm hover:bg-slate-50">
                            <input type="checkbox" name="members[]" value="{{ $person->id }}" @checked(in_array($person->id, array_map('intval', old('members', $memberIds)), true))
                                   class="size-4 rounded border-slate-300 text-uew-navy focus:ring-uew-royal">
                            <span class="min-w-0">
                                <span class="block truncate font-medium text-slate-900">{{ $person->name }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $person->role->label() }} · {{ $person->email }}</span>
                            </span>
                        </label>
                    @empty
                        <x-ui.empty title="No active staff" icon="users" />
                    @endforelse
                </div>
            </x-ui.card>
            <div class="flex justify-end gap-3">
                <x-ui.button :href="route('workspace.groups.index')" variant="secondary">Cancel</x-ui.button>
                <x-ui.button type="submit" icon="check">{{ $group->exists ? 'Save group' : 'Create group' }}</x-ui.button>
            </div>
        </div>
    </form>
</x-layouts.workspace>
