<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->decimal('check_in_lat', 10, 7)->nullable()->after('checked_in_by');
            $table->decimal('check_in_lng', 10, 7)->nullable()->after('check_in_lat');
            $table->unsignedInteger('check_in_accuracy_m')->nullable()->after('check_in_lng');
            $table->unsignedInteger('check_in_distance_m')->nullable()->after('check_in_accuracy_m');
            $table->dateTime('check_in_captured_at')->nullable()->after('check_in_distance_m');

            $table->decimal('check_out_lat', 10, 7)->nullable()->after('checked_out_by');
            $table->decimal('check_out_lng', 10, 7)->nullable()->after('check_out_lat');
            $table->unsignedInteger('check_out_accuracy_m')->nullable()->after('check_out_lng');
            $table->unsignedInteger('check_out_distance_m')->nullable()->after('check_out_accuracy_m');
            $table->dateTime('check_out_captured_at')->nullable()->after('check_out_distance_m');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn([
                'check_in_lat', 'check_in_lng', 'check_in_accuracy_m', 'check_in_distance_m', 'check_in_captured_at',
                'check_out_lat', 'check_out_lng', 'check_out_accuracy_m', 'check_out_distance_m', 'check_out_captured_at',
            ]);
        });
    }
};