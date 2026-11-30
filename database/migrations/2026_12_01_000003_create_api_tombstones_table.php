<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * API v2 deletions feed: one row each time a publicly visible record stops
 * being visible (deleted, unpublished or made internal). Clients that sync
 * with `updated_since` read GET /api/v2/deletions to drop their copies.
 * Rows are pruned after config('api.v2.tombstone_days').
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_tombstones', function (Blueprint $table) {
            $table->id();
            $table->string('resource', 30);      // projects, news, programmes, ...
            $table->string('resource_id', 255);  // the public API id (slug or numeric id)
            $table->string('reason', 20);        // deleted | unpublished | renamed
            $table->timestamps();

            $table->index('updated_at');
            $table->index(['resource', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tombstones');
    }
};
