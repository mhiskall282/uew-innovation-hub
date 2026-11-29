<?php

use App\Http\Controllers\Api\V2;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API version 2 (current)
|--------------------------------------------------------------------------
| Built for long-lived client apps:
|   - cursor pagination (`limit`, `cursor`): constant cost per page, stable
|     under inserts, no COUNT(*) on large tables
|   - `updated_since` on every list for incremental sync
|   - `sort` and `include` from per-endpoint whitelists
|   - string ids, money as { amount: "1000.00", currency: "GHS" }
|   - { "data", "meta", "links" } envelope and machine-readable error codes
|   - ETag / If-None-Match (304) on every successful response
|   - /deletions: records that left the API since a time (tombstones)
| See docs/06-api-reference/.
*/

Route::get('/', V2\IndexController::class)->name('index');
Route::get('/stats', V2\StatsController::class)->name('stats');
Route::get('/reference', V2\ReferenceController::class)->name('reference');

Route::get('/projects', [V2\ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/{project}', [V2\ProjectController::class, 'show'])->name('projects.show');
Route::get('/publications', [V2\PublicationController::class, 'index'])->name('publications.index');
Route::get('/publications/{publication}', [V2\PublicationController::class, 'show'])->name('publications.show');
Route::get('/news', [V2\NewsController::class, 'index'])->name('news.index');
Route::get('/news/{post}', [V2\NewsController::class, 'show'])->name('news.show');
Route::get('/partners', [V2\PartnerController::class, 'index'])->name('partners.index');
Route::get('/programmes', [V2\ProgrammeController::class, 'index'])->name('programmes.index');
Route::get('/programmes/{program}', [V2\ProgrammeController::class, 'show'])->name('programmes.show');
Route::get('/albums', [V2\AlbumController::class, 'index'])->name('albums.index');
Route::get('/albums/{album}', [V2\AlbumController::class, 'show'])->name('albums.show');
Route::get('/community', V2\CommunityController::class)->name('community');
Route::get('/deletions', V2\DeletionController::class)->name('deletions');

/*
| Authenticated: the token owner's own data. Send "Authorization: Bearer uewh_..."
| (tokens are created in account settings). Each route needs one ability.
*/
Route::prefix('me')->name('me.')->middleware('throttle:api-token')->group(function () {
    Route::get('/', [V2\MeController::class, 'profile'])->middleware('api.token:profile:read')->name('profile');
    Route::get('/notifications', [V2\MeController::class, 'notifications'])->middleware('api.token:notifications:read')->name('notifications');
    Route::get('/applications', [V2\MeController::class, 'applications'])->middleware('api.token:applications:read')->name('applications');
    Route::get('/projects', [V2\MeController::class, 'projects'])->middleware('api.token:projects:read')->name('projects');
});
