<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\Permission;
use App\Models\GrantApplication;
use App\Models\Post;
use App\Models\Program;
use App\Models\Project;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * The soft-deleted record types staff can restore, and who may restore each.
 * Restoring needs the same permission as deleting, so nobody gains a power
 * they did not already have. Add a type here (and a SoftDeletes model) to make
 * it recoverable; the workspace page and routes pick it up automatically.
 */
final class RecycleBin
{
    /**
     * @return array<string, array{model: class-string<Model>, label: string, permission: Permission, title: string, audit: string}>
     */
    public static function types(): array
    {
        return [
            'projects' => ['model' => Project::class, 'label' => 'Projects', 'permission' => Permission::ProjectsDelete, 'title' => 'title', 'audit' => 'project'],
            'programmes' => ['model' => Program::class, 'label' => 'Programmes', 'permission' => Permission::ProgramsManage, 'title' => 'title', 'audit' => 'program'],
            'posts' => ['model' => Post::class, 'label' => 'News & posts', 'permission' => Permission::ContentPublish, 'title' => 'title', 'audit' => 'post'],
            'publications' => ['model' => Publication::class, 'label' => 'Publications', 'permission' => Permission::PublicationsManage, 'title' => 'title', 'audit' => 'publication'],
            'grants' => ['model' => GrantApplication::class, 'label' => 'Legacy grant applications', 'permission' => Permission::GrantsReview, 'title' => 'project_title', 'audit' => 'grant'],
        ];
    }

    /** @return array<string, array{model: class-string<Model>, label: string, permission: Permission, title: string, audit: string}> */
    public static function typesFor(User $user): array
    {
        return array_filter(self::types(), fn (array $type) => $user->hasPermission($type['permission']));
    }
}
