<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wizard drafts can be Custom or Bookings, with an optional service label (#1151).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_forms', function (Blueprint $table): void {
            $table->string('form_type', 20)->default('custom')->after('name');
            $table->string('service', 120)->nullable()->after('form_type');
        });
    }

    public function down(): void
    {
        Schema::table('custom_forms', function (Blueprint $table): void {
            $table->dropColumn(['form_type', 'service']);
        });
    }
};
