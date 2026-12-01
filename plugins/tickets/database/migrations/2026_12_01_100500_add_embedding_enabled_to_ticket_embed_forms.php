<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Make embeddable switch, separate from pause (#1005).
 * Existing copies stay enabled so live forms keep accepting submissions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_embed_forms', function (Blueprint $table): void {
            $table->boolean('embedding_enabled')->default(true)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('ticket_embed_forms', function (Blueprint $table): void {
            $table->dropColumn('embedding_enabled');
        });
    }
};
