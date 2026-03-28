<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            $table->timestamp('timeout_at')->nullable()->after('closed_at');
            $table->timestamp('specialist_notified_at')->nullable()->after('timeout_at');
            $table->timestamp('specialist_responded_at')->nullable()->after('specialist_notified_at');
            $table->json('rejected_specialists')->nullable()->after('specialist_responded_at');
        });
    }

    public function down(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            $table->dropColumn([
                'timeout_at',
                'specialist_notified_at',
                'specialist_responded_at',
                'rejected_specialists',
            ]);
        });
    }
};
