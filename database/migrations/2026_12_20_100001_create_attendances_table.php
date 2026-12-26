<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_assignment_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shift_slot_id')->constrained()->cascadeOnDelete();
            $table->date('work_date')->index();
            $table->dateTime('check_in_at')->nullable();
            $table->string('check_in_method', 30)->nullable(); // qr,pin,manual_pic
            $table->foreignId('check_in_token_id')->nullable()->constrained('attendance_tokens')->nullOnDelete();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete(); // worker/pic user
            $table->dateTime('check_out_at')->nullable();
            $table->string('check_out_method', 30)->nullable();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('checked_in')->index(); // checked_in,checked_out,invalid
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'work_date'], 'att_employee_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};