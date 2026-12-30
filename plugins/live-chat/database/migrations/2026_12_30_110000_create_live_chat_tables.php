<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_chat_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('widget_enabled')->default(true);
            $table->string('welcome_message', 500)->default('Hello. How can we help you today?');
            $table->string('offline_message', 500)->default('We are away just now. Please try again during opening hours, or open a ticket on MyAPES Account.');
            $table->json('opening_hours');
            $table->boolean('ask_name')->default(true);
            $table->boolean('ask_email')->default(true);
            $table->json('allowed_origins');
            $table->unsignedTinyInteger('retention_months')->default(12);
            $table->string('public_key', 40)->unique();
            $table->timestamps();
        });

        Schema::create('live_chat_conversations', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->string('visitor_token_hash', 64)->unique();
            $table->string('status', 20)->default('waiting');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('visitor_name', 120)->nullable();
            $table->string('visitor_email', 255)->nullable();
            $table->string('source_origin', 200)->nullable();
            $table->foreignId('ticket_id')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'last_message_at'], 'live_chat_conversations_status_idx');
        });

        Schema::create('live_chat_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('live_chat_conversation_id')
                ->constrained('live_chat_conversations', indexName: 'live_chat_messages_conversation_fk')
                ->cascadeOnDelete();
            $table->string('author_type', 20);
            $table->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('visibility', 20)->default('public');
            $table->text('body');
            $table->timestamps();

            $table->index(['live_chat_conversation_id', 'id'], 'live_chat_messages_order_idx');
        });

        Schema::create('live_chat_saved_replies', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 120);
            $table->text('body');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('live_chat_agent_presence', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('online')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_chat_agent_presence');
        Schema::dropIfExists('live_chat_saved_replies');
        Schema::dropIfExists('live_chat_messages');
        Schema::dropIfExists('live_chat_conversations');
        Schema::dropIfExists('live_chat_settings');
    }
};
