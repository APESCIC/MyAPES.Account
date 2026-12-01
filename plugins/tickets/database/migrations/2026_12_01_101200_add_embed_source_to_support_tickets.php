<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Host website recorded with each embedded submission (#1012, #1014).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->string('embed_source_origin', 255)->nullable()->after('guest_consented_at');
            $table->string('embed_source_website', 255)->nullable()->after('embed_source_origin');
            $table->index('embed_source_website');
        });
    }

    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->dropIndex(['embed_source_website']);
            $table->dropColumn(['embed_source_origin', 'embed_source_website']);
        });
    }
};
