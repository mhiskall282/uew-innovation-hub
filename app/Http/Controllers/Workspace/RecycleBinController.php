<?php

declare(strict_types=1);

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\GrantApplication;
use App\Models\Post;
use App\Models\Program;
use App\Models\Project;
use App\Models\Publication;
use App\Services\AuditLogger;
use App\Support\RecycleBin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * "Deleted items": lists soft-deleted records the user is allowed to delete,
 * and restores them. Every restore is audited. Nothing here deletes
 * permanently, so a mistake is always one click from undone.
 */
class RecycleBinController extends Controller
{
    private const PER_TYPE = 50;

    public function index(Request $request): View
    {
        $types = RecycleBin::typesFor($request->user());
        abort_if($types === [], 403);

        $sections = collect($types)->map(function (array $type, string $key) {
            /** @var class-string<Project|Program|Post|Publication|GrantApplication> $model */
            $model = $type['model'];

            return [
                'key' => $key,
                'label' => $type['label'],
                'title' => $type['title'],
                'total' => $model::onlyTrashed()->count(),
                'items' => $model::onlyTrashed()
                    ->latest('deleted_at')
                    ->take(self::PER_TYPE)
                    ->get(['id', $type['title'], 'deleted_at']),
            ];
        })->values();

        return view('workspace.recycle-bin.index', ['sections' => $sections, 'perType' => self::PER_TYPE]);
    }

    public function restore(Request $request, string $type, int $id, AuditLogger $audit): RedirectResponse
    {
        $config = RecycleBin::typesFor($request->user())[$type] ?? null;
        abort_if($config === null, 404);

        /** @var class-string<Project|Program|Post|Publication|GrantApplication> $model */
        $model = $config['model'];
        $record = $model::onlyTrashed()->findOrFail($id);
        $title = (string) $record->getAttribute($config['title']);

        DB::transaction(function () use ($record, $audit, $config, $title) {
            $record->restore();
            $audit->record("{$config['audit']}.restored", "Restored \"{$title}\" from deleted items", $record);
        });

        return back()->with('status', "\"{$title}\" was restored.");
    }
}
