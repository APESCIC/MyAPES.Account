<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-form hub settings for Core-owned forms (#994 / #995).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_hub_settings', function (Blueprint $table): void {
            $table->string('form_key', 80)->primary();
            $table->string('status', 16)->default('live');
            $table->decimal('spam_score_threshold', 3, 2)->nullable();
            $table->boolean('honeypot_enabled')->default(true);
            $table->boolean('min_fill_enabled')->default(true);
            $table->text('consent_text')->nullable();
            $table->string('privacy_notice_url', 500)->nullable();
            $table->string('policy_version', 32)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_hub_settings');
    }
};