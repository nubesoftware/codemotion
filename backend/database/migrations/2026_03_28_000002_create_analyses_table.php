<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analyses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->binary('source_file_encrypted')->nullable();
            $table->binary('source_text_encrypted')->nullable();
            $table->unsignedInteger('risk_score')->nullable();
            $table->string('risk_level', 20)->nullable();
            $table->json('risk_details')->nullable();
            $table->binary('summary_encrypted')->nullable();
            $table->string('language', 5)->default('it');
            $table->unsignedInteger('message_count')->default(0);
            $table->json('date_range')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('status');
            $table->index('risk_level');
            $table->index([DB::raw('created_at DESC')], 'analyses_created_at_desc_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analyses');
    }
};
