<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_patterns', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('category', 50);
            $table->text('pattern');
            $table->float('weight')->default(0.5);
            $table->text('description')->nullable();
            $table->string('language', 5)->default('it');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_patterns');
    }
};
