<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive: accounts can be required to choose a new password at next
 * sign-in (EnsurePasswordIsCurrent), and members can change their e-mail
 * address with proof of the new one. Existing accounts are not affected.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('password');
            // A new address waiting for its confirmation code (MemberDataService).
            $table->string('pending_email')->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['must_change_password', 'pending_email']);
        });
    }
};
