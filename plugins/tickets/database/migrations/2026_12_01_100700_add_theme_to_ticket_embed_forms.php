<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-form embed theme (#1007). Default is Glassy, matching the visitor's device.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_embed_forms', function (Blueprint $table): void {
            $table->string('theme_skin', 32)->default('glassy')->after('embedding_enabled');
            $table->string('theme_mode', 16)->default('match')->after('theme_skin');
        });
    }

    public function down(): void
    {
        Schema::table('ticket_embed_forms', function (Blueprint $table): void {
            $table->dropColumn(['theme_skin', 'theme_mode']);
        });
    }
};
