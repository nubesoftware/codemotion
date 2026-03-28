<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_messages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
            $table->string('direction', 10);
            $table->string('message_type', 20);
            $table->binary('content_encrypted');
            $table->string('whatsapp_msg_id', 255)->nullable()->unique();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'conversation_id']);
            $table->index([DB::raw('created_at DESC')], 'bot_messages_created_at_desc_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_messages');
    }
};
