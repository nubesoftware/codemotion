<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_messages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('analysis_id')->constrained('analyses')->cascadeOnDelete();
            $table->string('sender', 255);
            $table->text('message');
            $table->timestamp('sent_at')->nullable();
            $table->json('risk_flags')->nullable();
            $table->float('sentiment_score')->nullable();
            $table->timestamps();

            $table->index('analysis_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_messages');
    }
};
