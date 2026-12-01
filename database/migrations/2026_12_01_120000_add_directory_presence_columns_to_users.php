<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staff list presence without LDAP sync (#1027): last successful directory
 * sign-in/session check, and a non-suspension inactive marker for leavers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('last_directory_seen_at')->nullable()->after('ldap_groups');
            $table->timestamp('staff_directory_inactive_at')->nullable()->after('last_directory_seen_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['last_directory_seen_at', 'staff_directory_inactive_at']);
        });
    }
};
