<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('risk_patterns');

        Schema::create('risk_patterns', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('pattern_id', 20)->unique();           // CC_001, PSY_002, etc.
            $table->string('category', 50);                        // coercive_control, digital_stalking, etc.
            $table->string('subcategory', 100)->nullable();
            $table->string('label', 255);
            $table->text('description')->nullable();
            $table->text('intent_of_abuser')->nullable();
            $table->text('victim_impact')->nullable();
            $table->json('examples_positive')->nullable();         // array of strings
            $table->json('examples_borderline')->nullable();       // array of strings
            $table->json('examples_negative')->nullable();         // array of strings
            $table->json('linguistic_markers')->nullable();        // array of strings
            $table->json('behavioral_markers')->nullable();        // array of strings
            $table->json('conversation_markers')->nullable();      // array of strings
            $table->unsignedTinyInteger('severity_base')->default(1);  // 1-7
            $table->boolean('requires_context')->default(false);
            $table->boolean('requires_repetition')->default(false);
            $table->boolean('requires_human_review')->default(false);
            $table->boolean('handoff_recommended')->default(false);
            $table->boolean('emergency_trigger')->default(false);
            $table->json('boost_if_combined_with')->nullable();    // array of pattern_id strings
            $table->json('suggested_response_modes')->nullable();  // array of strings
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('category');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_patterns');

        // Recreate the original simple table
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
};
