<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_slot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('assignment_source', 20)->default('admin'); // worker_self,admin,recruitment
            $table->string('status', 20)->default('booked')->index(); // booked,confirmed,cancelled,replaced,no_show,completed
            $table->dateTime('booked_at');
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->foreignId('replaces_assignment_id')->nullable()->constrained('shift_assignments')->nullOnDelete();
            $table->foreignId('replaced_by_assignment_id')->nullable()->constrained('shift_assignments')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'status'], 'shift_assignments_employee_status_idx');
            $table->index(['shift_slot_id', 'status'], 'shift_assignments_slot_status_idx');
        });

        Schema::table('shift_slots', function (Blueprint $table) {
            $table->foreign('current_assignment_id')->references('id')->on('shift_assignments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shift_slots', function (Blueprint $table) {
            $table->dropForeign(['current_assignment_id']);
        });
        Schema::dropIfExists('shift_assignments');
    }
};
