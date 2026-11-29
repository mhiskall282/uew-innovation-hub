<?php

declare(strict_types=1);

namespace App\Http\Requests\Workspace;

use App\Enums\Permission;
use App\Models\PermissionGroup;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PermissionGroupRequest extends FormRequest
{
    private const NAME_MAX = 80;

    private const DESCRIPTION_MAX = 300;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('users.manage');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var PermissionGroup|null $group */
        $group = $this->route('group');

        return [
            'name' => ['required', 'string', 'max:'.self::NAME_MAX, Rule::unique('permission_groups', 'name')->ignore($group?->id)],
            'description' => ['nullable', 'string', 'max:'.self::DESCRIPTION_MAX],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::enum(Permission::class)],
            'members' => ['nullable', 'array'],
            'members.*' => ['integer', 'exists:users,id'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['permissions.required' => 'Tick at least one permission.'];
    }
}
