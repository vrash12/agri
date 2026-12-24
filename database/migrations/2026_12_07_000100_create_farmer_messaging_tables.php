<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: farmer ↔ LGU office conversations, their messages and LGU announcements.
 * No existing table or row is changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        // One row per farmer and LGU office; it also holds both sides' read markers.
        Schema::create('farmer_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farmer_id')->constrained('farmers')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('last_message_id')->nullable();
            $table->string('last_sender', 10)->nullable();
            $table->string('last_message_preview', 140)->nullable();
            $table->timestamp('last_message_at')->nullable();
            // Read markers are message/announcement IDs, so same-second messages are never ambiguous.
            $table->unsignedBigInteger('farmer_read_message_id')->default(0);
            $table->unsignedBigInteger('staff_read_message_id')->default(0);
            $table->unsignedBigInteger('announcements_read_id')->default(0);
            $table->timestamps();
            $table->unique(['farmer_id', 'municipality_id'], 'farmer_conversations_party');
            $table->index(['municipality_id', 'last_message_at'], 'farmer_conversations_inbox');
        });

        Schema::create('farmer_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farmer_conversation_id')->constrained()->cascadeOnDelete();
            $table->string('sender', 10);
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['farmer_conversation_id', 'id'], 'farmer_messages_thread');
        });

        Schema::create('lgu_announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipality_id')->constrained()->restrictOnDelete();
            $table->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 120);
            $table->text('body');
            // An explicit default stops older MariaDB from adding ON UPDATE CURRENT_TIMESTAMP here.
            $table->timestamp('published_at')->useCurrent();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();
            $table->index(['municipality_id', 'published_at'], 'lgu_announcements_feed');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lgu_announcements');
        Schema::dropIfExists('farmer_messages');
        Schema::dropIfExists('farmer_conversations');
    }
};
