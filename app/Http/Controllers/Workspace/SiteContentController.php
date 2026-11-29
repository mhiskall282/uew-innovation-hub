<?php

declare(strict_types=1);

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use App\Support\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Workspace > Website content: edit the text of every public page, one page at a time. */
class SiteContentController extends Controller
{
    public function edit(Request $request, SettingsService $settings): View
    {
        $page = $this->page($request->query('page'));

        return view('workspace.content.edit', [
            'pages' => SiteContent::pages(),
            'page' => $page,
            'fields' => $this->fieldsFor($page),
            'values' => $settings->all(),
        ]);
    }

    public function update(Request $request, SettingsService $settings): RedirectResponse
    {
        $page = $this->page($request->input('page'));
        $fields = $this->fieldsFor($page);

        $validated = $request->validate(
            collect($fields)->mapWithKeys(fn (array $field, string $key) => [
                $this->inputName($key) => ['nullable', 'string', 'max:'.$field['max']],
            ])->all() + ['page' => ['required', Rule::in(array_keys(SiteContent::pages()))]],
            [],
            collect($fields)->mapWithKeys(fn (array $field, string $key) => [$this->inputName($key) => $field['label']])->all(),
        );

        // Empty means "use the default", so the stored value is cleared rather than set to the default text.
        $values = collect($fields)->mapWithKeys(fn (array $field, string $key) => [
            $key => trim((string) ($validated[$this->inputName($key)] ?? '')) ?: null,
        ])->all();

        $settings->update($values);

        return redirect()->route('workspace.content.edit', ['page' => $page])
            ->with('status', SiteContent::pages()[$page]['label'].' saved. The public site shows the change straight away.');
    }

    private function page(mixed $requested): string
    {
        return is_string($requested) && array_key_exists($requested, SiteContent::pages()) ? $requested : 'home';
    }

    /** @return array<string, array{page: string, label: string, type: string, default: string, max: int}> */
    private function fieldsFor(string $page): array
    {
        return array_filter(SiteContent::fields(), fn (array $field) => $field['page'] === $page);
    }

    /** Dots in keys would be read as nested arrays by the validator, so form names use double underscores. */
    private function inputName(string $key): string
    {
        return 'content__'.str_replace(['.', ' '], ['__', '_'], $key);
    }
}
