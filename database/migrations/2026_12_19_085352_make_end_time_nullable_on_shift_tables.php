<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manpower_request_items', function (Blueprint $table) {
            $table->time('end_time')->nullable()->change();
        });

        Schema::table('shift_slots', function (Blueprint $table) {
            $table->time('end_time')->nullable()->change();
        });

        // shift_assignments.end_time sudah nullable (ditambahkan nullable), aman.
    }

    public function down(): void
    {
        Schema::table('shift_slots', function (Blueprint $table) {
            $table->time('end_time')->nullable(false)->change();
        });
        Schema::table('manpower_request_items', function (Blueprint $table) {
            $table->time('end_time')->nullable(false)->change();
        });
    }
};