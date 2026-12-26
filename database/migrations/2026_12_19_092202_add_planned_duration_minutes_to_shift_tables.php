<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manpower_request_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('planned_duration_minutes')->default(540)->after('end_time');
        });

        Schema::table('shift_slots', function (Blueprint $table) {
            $table->unsignedSmallInteger('planned_duration_minutes')->default(540)->after('end_time');
        });

        Schema::table('shift_assignments', function (Blueprint $table) {
            $table->unsignedSmallInteger('planned_duration_minutes')->default(540)->after('end_time');
        });

        Schema::table('roster_revisions', function (Blueprint $table) {
            $table->unsignedSmallInteger('old_required_qty')->nullable()->after('reason');
            $table->unsignedSmallInteger('new_required_qty')->nullable()->after('old_required_qty');
            $table->unsignedSmallInteger('affected_open_slots')->nullable()->after('new_required_qty');
            $table->unsignedSmallInteger('affected_filled_slots')->nullable()->after('affected_open_slots');
        });
    }

    public function down(): void
    {
        Schema::table('roster_revisions', function (Blueprint $table) {
            $table->dropColumn(['old_required_qty', 'new_required_qty', 'affected_open_slots', 'affected_filled_slots']);
        });
        Schema::table('shift_assignments', function (Blueprint $table) {
            $table->dropColumn('planned_duration_minutes');
        });
        Schema::table('shift_slots', function (Blueprint $table) {
            $table->dropColumn('planned_duration_minutes');
        });
        Schema::table('manpower_request_items', function (Blueprint $table) {
            $table->dropColumn('planned_duration_minutes');
        });
    }
};