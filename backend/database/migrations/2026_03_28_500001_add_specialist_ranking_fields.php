<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('specialists', function (Blueprint $table) {
            $table->float('avg_response_time_minutes')->nullable()->after('response_rate');
            $table->unsignedInteger('total_requests')->default(0)->after('avg_response_time_minutes');
            $table->unsignedInteger('total_accepted')->default(0)->after('total_requests');
            $table->unsignedInteger('total_rejected')->default(0)->after('total_accepted');
            $table->unsignedInteger('total_expired')->default(0)->after('total_rejected');
            $table->timestamp('last_active_at')->nullable()->after('total_expired');
        });
    }

    public function down(): void
    {
        Schema::table('specialists', function (Blueprint $table) {
            $table->dropColumn([
                'avg_response_time_minutes',
                'total_requests',
                'total_accepted',
                'total_rejected',
                'total_expired',
                'last_active_at',
            ]);
        });
    }
};
