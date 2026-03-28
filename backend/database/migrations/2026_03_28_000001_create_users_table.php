<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('user_key', 64)->unique();
            $table->string('display_name', 255)->nullable();
            $table->string('language', 5)->default('it');
            $table->json('settings')->nullable();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->boolean('is_blocked')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
