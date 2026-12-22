<?php

use App\Services\Forms\DefaultFormInstaller;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Always-on embedding for ticket and custom forms (#1154).
 * The old embedding_enabled column stays; live forms ignore it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ticket_embed_forms') && ! Schema::hasColumn('ticket_embed_forms', 'hub_form_key')) {
            Schema::table('ticket_embed_forms', function (Blueprint $table): void {
                $table->string('hub_form_key', 64)->nullable()->unique()->after('name');
            });
        }

        if (Schema::hasTable('custom_forms')) {
            Schema::table('custom_forms', function (Blueprint $table): void {
                if (! Schema::hasColumn('custom_forms', 'allowed_origins')) {
                    $table->json('allowed_origins')->nullable();
                }
                if (! Schema::hasColumn('custom_forms', 'theme_skin')) {
                    $table->string('theme_skin', 32)->nullable();
                }
                if (! Schema::hasColumn('custom_forms', 'theme_mode')) {
                    $table->string('theme_mode', 16)->nullable();
                }
                if (! Schema::hasColumn('custom_forms', 'spam_score_threshold')) {
                    $table->decimal('spam_score_threshold', 3, 2)->nullable();
                }
                if (! Schema::hasColumn('custom_forms', 'honeypot_enabled')) {
                    $table->boolean('honeypot_enabled')->default(true);
                }
                if (! Schema::hasColumn('custom_forms', 'min_fill_enabled')) {
                    $table->boolean('min_fill_enabled')->default(true);
                }
                if (! Schema::hasColumn('custom_forms', 'privacy_notice_url')) {
                    $table->string('privacy_notice_url', 500)->nullable();
                }
                if (! Schema::hasColumn('custom_forms', 'policy_version')) {
                    $table->string('policy_version', 32)->nullable();
                }
            });
        }

        app(DefaultFormInstaller::class)->install();
    }

    public function down(): void
    {
        if (Schema::hasTable('ticket_embed_forms') && Schema::hasColumn('ticket_embed_forms', 'hub_form_key')) {
            Schema::table('ticket_embed_forms', function (Blueprint $table): void {
                $table->dropUnique(['hub_form_key']);
                $table->dropColumn('hub_form_key');
            });
        }
    }
};
