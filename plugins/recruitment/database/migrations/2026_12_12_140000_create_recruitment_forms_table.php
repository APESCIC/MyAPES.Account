<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hub-managed volunteer forms (#1102). Questions stay on the role.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recruitment_forms', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('kind', 32)->default('volunteer');
            $table->string('public_key', 64)->unique();
            $table->text('signing_secret');
            $table->string('status', 16)->default('draft');
            $table->boolean('embedding_enabled')->default(false);
            $table->json('allowed_origins')->nullable();
            $table->decimal('spam_score_threshold', 3, 2)->nullable();
            $table->boolean('honeypot_enabled')->default(true);
            $table->boolean('min_fill_enabled')->default(true);
            $table->text('consent_text')->nullable();
            $table->string('privacy_notice_url', 500)->nullable();
            $table->string('policy_version', 32)->nullable();
            $table->text('confirmation_text')->nullable();
            $table->string('theme_skin', 32)->default('glassy');
            $table->string('theme_mode', 16)->default('match');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recruitment_role_id')->nullable()->constrained('recruitment_roles')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('status');
            $table->index('kind');
        });

        Schema::table('recruitment_applications', function (Blueprint $table): void {
            $table->foreignId('recruitment_form_id')->nullable()->after('recruitment_role_id')
                ->constrained('recruitment_forms')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('recruitment_applications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('recruitment_form_id');
        });

        Schema::dropIfExists('recruitment_forms');
    }
};
