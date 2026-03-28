<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trusted_contacts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->binary('name_encrypted');
            $table->string('phone_hash', 64);
            $table->string('relationship', 100)->nullable();
            $table->boolean('whatsapp_opt_in')->default(false);
            $table->timestamp('opt_in_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'phone_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trusted_contacts');
    }
};
