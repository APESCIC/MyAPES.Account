<?php

use App\Services\Forms\DefaultFormInstaller;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Custom form fields and submissions (#1153).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_form_fields', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('custom_form_id')->constrained('custom_forms')->cascadeOnDelete();
            $table->string('type', 32);
            $table->string('label', 160);
            $table->string('name', 80);
            $table->string('help_text', 500)->nullable();
            $table->boolean('required')->default(false);
            $table->json('options')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['custom_form_id', 'name']);
            $table->index(['custom_form_id', 'sort_order']);
        });

        Schema::create('custom_form_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('custom_form_id')->constrained('custom_forms')->cascadeOnDelete();
            $table->json('answers');
            $table->string('submitter_email', 255)->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->index(['custom_form_id', 'submitted_at']);
        });

        app(DefaultFormInstaller::class)->install();
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_form_submissions');
        Schema::dropIfExists('custom_form_fields');
    }
};
