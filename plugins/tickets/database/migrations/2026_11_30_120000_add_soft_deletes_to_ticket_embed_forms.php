<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keep embed-form tickets labelled after a copy is deleted (#993).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_embed_forms', function (Blueprint $table): void {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_embed_forms', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};