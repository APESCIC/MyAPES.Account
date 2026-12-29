<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Encrypted profile details held until an embedded ticket's email is confirmed (#1157).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_embed_verifications', function (Blueprint $table): void {
            $table->text('pending_profile')->nullable()->after('token_hash');
        });
    }

    public function down(): void
    {
        Schema::table('ticket_embed_verifications', function (Blueprint $table): void {
            $table->dropColumn('pending_profile');
        });
    }
};
