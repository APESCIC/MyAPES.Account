<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Live / Paused / Draft status and privacy fields on embed copies (#994 / #995).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_embed_forms', function (Blueprint $table): void {
            $table->string('status', 16)->default('live')->after('is_active');
            $table->boolean('honeypot_enabled')->default(true)->after('spam_score_threshold');
            $table->boolean('min_fill_enabled')->default(true)->after('honeypot_enabled');
            $table->text('consent_text')->nullable()->after('confirmation_text');
            $table->string('privacy_notice_url', 500)->nullable()->after('consent_text');
            $table->string('policy_version', 32)->nullable()->after('privacy_notice_url');
        });

        DB::table('ticket_embed_forms')
            ->where('is_active', false)
            ->update(['status' => 'paused']);
    }

    public function down(): void
    {
        Schema::table('ticket_embed_forms', function (Blueprint $table): void {
            $table->dropColumn([
                'status',
                'honeypot_enabled',
                'min_fill_enabled',
                'consent_text',
                'privacy_notice_url',
                'policy_version',
            ]);
        });
    }
};