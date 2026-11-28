<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive: indexes for the API v2 access patterns and member lookups, and a
 * least-privilege default for users.role.
 *
 * - updated_at on every v2 list table, for `?updated_since=` incremental sync.
 * - posts (published_at, id), the v2 news cursor ordering.
 * - program_applications (user_id, status), the member portal "my applications"
 *   query; the existing unique (program_id, user_id) cannot serve it.
 * - users.role defaulted to 'officer' at database level while the model uses
 *   'viewer'. A row inserted outside Eloquent now gets the least privilege.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $syncTables = ['projects', 'publications', 'posts', 'organizations', 'programs', 'albums'];

    public function up(): void
    {
        foreach ($this->syncTables as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->index('updated_at'));
        }

        Schema::table('posts', fn (Blueprint $t) => $t->index(['published_at', 'id']));
        Schema::table('program_applications', fn (Blueprint $t) => $t->index(['user_id', 'status']));
        Schema::table('users', fn (Blueprint $t) => $t->string('role')->default('viewer')->change());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('role')->default('officer')->change());
        Schema::table('program_applications', fn (Blueprint $t) => $t->dropIndex(['user_id', 'status']));
        Schema::table('posts', fn (Blueprint $t) => $t->dropIndex(['published_at', 'id']));

        foreach ($this->syncTables as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropIndex(['updated_at']));
        }
    }
};
