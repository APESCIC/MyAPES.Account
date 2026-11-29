<?php

use App\Support\AuthorizationCompatibilityDatabaseGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('linked_into_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });

        // Schema::table rebuilds users on SQLite and drops authorization
        // compatibility triggers; reinstall them like other users-altering migrations.
        app(AuthorizationCompatibilityDatabaseGuard::class)->upgrade();

        Schema::create('profile_match_suggestions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('account_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('profile_user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('score');
            $table->string('strength', 16);
            $table->json('matched_fields');
            $table->string('status', 16)->default('suggested');
            $table->text('reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['account_user_id', 'profile_user_id']);
        });

        Schema::create('profile_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('account_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('profile_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('linked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('linked_at');
            $table->json('snapshot');
            $table->timestamp('unlinked_at')->nullable();
            $table->text('unlink_reason')->nullable();
            $table->foreignId('unlinked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('linked_at');
        });

        Schema::create('profile_match_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('account_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('ip_hash', 64);
            $table->string('outcome', 32);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['account_user_id', 'created_at']);
            $table->index(['ip_hash', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_match_attempts');
        Schema::dropIfExists('profile_links');
        Schema::dropIfExists('profile_match_suggestions');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('linked_into_user_id');
        });

        app(AuthorizationCompatibilityDatabaseGuard::class)->upgrade();
    }
};
