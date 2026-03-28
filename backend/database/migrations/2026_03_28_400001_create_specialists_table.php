<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('specialists', function (Blueprint $table) {
            $table->id();
            $table->binary('name_encrypted');
            $table->binary('title_encrypted');
            $table->string('phone_hash', 64)->unique();
            $table->binary('phone_encrypted');
            $table->binary('email_encrypted')->nullable();
            $table->json('specializations');
            $table->text('bio')->nullable();
            $table->string('location', 255)->nullable();
            $table->string('availability', 255)->nullable();
            $table->boolean('is_available')->default(true);
            $table->unsignedInteger('max_active_cases')->default(5);
            $table->unsignedInteger('active_cases_count')->default(0);
            $table->boolean('is_verified')->default(false);
            $table->float('avg_rating')->nullable();
            $table->unsignedInteger('total_consultations')->default(0);
            $table->float('response_rate')->nullable();
            $table->timestamps();
        });

        // Enlarge binary columns to LONGBLOB
        DB::statement('ALTER TABLE specialists MODIFY name_encrypted LONGBLOB NOT NULL');
        DB::statement('ALTER TABLE specialists MODIFY title_encrypted LONGBLOB NOT NULL');
        DB::statement('ALTER TABLE specialists MODIFY phone_encrypted LONGBLOB NOT NULL');
        DB::statement('ALTER TABLE specialists MODIFY email_encrypted LONGBLOB NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('specialists');
    }
};
