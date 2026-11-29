<x-layouts.workspace title="Website content">
    <x-ui.page-header title="Website content" description="Edit the headings and text on every public page. Leave a box empty to use the standard wording shown underneath it. Changes go live as soon as you save, and every change is recorded in the audit log." />

    <div class="grid gap-6 lg:grid-cols-[14rem_1fr]">
        <nav aria-label="Pages" class="lg:sticky lg:top-6 lg:self-start">
            <ul class="flex gap-1 overflow-x-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-card lg:flex-col">
                @foreach ($pages as $key => $info)
                    <li>
                        <a href="{{ route('workspace.content.edit', ['page' => $key]) }}"
                           @if ($key === $page) aria-current="page" @endif
                           class="block rounded-lg px-3 py-2 text-sm font-medium whitespace-nowrap {{ $key === $page ? 'bg-uew-navy text-white' : 'text-slate-700 hover:bg-slate-50' }}">
                            {{ $info['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="mt-3 hidden text-xs text-slate-500 lg:block">Longer pages such as About, FAQ, Privacy and Terms are edited under <a href="{{ route('workspace.pages.index') }}" class="font-semibold text-uew-royal">Pages</a>.</p>
        </nav>

        <x-ui.card :title="$pages[$page]['label']" :description="$pages[$page]['description']">
            <form method="POST" action="{{ route('workspace.content.update') }}" class="space-y-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="page" value="{{ $page }}">

                @foreach ($fields as $key => $field)
                    @php
                        $name = 'content__'.str_replace(['.', ' '], ['__', '_'], $key);
                        $stored = $values[$key] ?? null;
                        $current = old($name, $stored === $field['default'] ? '' : $stored);
                    @endphp
                    <div>
                        <label for="{{ $name }}" class="block text-sm font-semibold text-slate-800">{{ $field['label'] }}</label>
                        @if ($field['type'] === \App\Support\SiteContent::TEXTAREA)
                            <textarea id="{{ $name }}" name="{{ $name }}" rows="3" maxlength="{{ $field['max'] }}" placeholder="{{ $field['default'] }}"
                                      class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-uew-royal focus:ring-uew-royal/20">{{ $current }}</textarea>
                        @else
                            <input id="{{ $name }}" name="{{ $name }}" type="text" value="{{ $current }}" maxlength="{{ $field['max'] }}" placeholder="{{ $field['default'] }}"
                                   class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-uew-royal focus:ring-uew-royal/20">
                        @endif
                        <p class="mt-1 text-xs text-slate-500">Standard wording: <span class="italic">{{ \Illuminate\Support\Str::limit($field['default'], 140) }}</span></p>
                        @error($name)<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    </div>
                @endforeach

                <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                    <x-ui.button :href="url('/')" variant="secondary" icon="external" target="_blank">View the site</x-ui.button>
                    <x-ui.button type="submit" icon="check">Save {{ strtolower($pages[$page]['label']) }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.workspace>
