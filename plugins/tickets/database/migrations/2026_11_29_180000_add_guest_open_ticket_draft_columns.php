<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Draft guest open-a-ticket confirmations and unclaimed invited flags (#968, #972).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->foreignId('pending_owner_user_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('guest_confirm_token_hash', 64)->nullable()->after('guest_consented_at');
            $table->timestamp('guest_confirm_expires_at')->nullable()->after('guest_confirm_token_hash');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('invited_unclaimed_flagged_at')->nullable()->after('temporary_password_expires_at');
            $table->string('registration_consent_policy_version', 32)->nullable()->after('registration_consented_at');
        });
    }

    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pending_owner_user_id');
            $table->dropColumn(['guest_confirm_token_hash', 'guest_confirm_expires_at']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['invited_unclaimed_flagged_at', 'registration_consent_policy_version']);
        });
    }
};
