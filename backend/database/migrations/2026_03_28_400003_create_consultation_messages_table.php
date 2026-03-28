<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultation_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $table->string('sender_type', 20);
            $table->binary('content_encrypted');
            $table->timestamp('created_at')->nullable();

            $table->index('consultation_id');
        });

        DB::statement('ALTER TABLE consultation_messages MODIFY content_encrypted LONGBLOB NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_messages');
    }
};
