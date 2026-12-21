<?php

use App\Services\Forms\DefaultFormInstaller;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Default starter forms and a minimal Custom form store (#1152).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_hub_settings', function (Blueprint $table): void {
            $table->boolean('is_default')->default(false)->after('status');
        });

        Schema::create('custom_forms', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('status', 16)->default('draft');
            $table->boolean('is_default')->default(false);
            $table->string('public_key', 64)->unique();
            $table->text('confirmation_text')->nullable();
            $table->text('consent_text')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['is_default', 'status']);
        });

        app(DefaultFormInstaller::class)->install();
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_forms');

        Schema::table('form_hub_settings', function (Blueprint $table): void {
            $table->dropColumn('is_default');
        });
    }
};
