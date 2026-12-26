<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('shift_assignment_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shift_slot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('division_id')->nullable()->constrained()->nullOnDelete();
            $table->date('work_date')->index();
            $table->dateTime('check_in_at');
            $table->dateTime('check_out_at');
            $table->unsignedInteger('actual_work_minutes')->default(0);
            $table->boolean('is_night_shift')->default(false); // based on check-in >= 21:00

            // Client billing snapshot
            $table->unsignedInteger('client_base_amount')->default(0);
            $table->unsignedInteger('client_ot_hours')->default(0);
            $table->unsignedInteger('client_ot_rate')->default(0);
            $table->unsignedInteger('client_ot_amount')->default(0);
            $table->unsignedInteger('client_admin_fee')->default(0);
            $table->unsignedInteger('client_total_amount')->default(0);

            // Worker pay snapshot
            $table->unsignedInteger('worker_base_amount')->default(0);
            $table->unsignedInteger('worker_ot_hours')->default(0);
            $table->unsignedInteger('worker_ot_rate')->default(0);
            $table->unsignedInteger('worker_ot_amount')->default(0);
            $table->unsignedInteger('worker_total_amount')->default(0);
            $table->unsignedInteger('loyalty_unpaid_hours')->default(0); // 10th hour

            // Margin snapshot
            $table->integer('gross_margin_amount')->default(0); // client_total - worker_total

            $table->text('rate_snapshot')->nullable(); // JSON summary for audit
            $table->string('status', 20)->default('draft')->index(); // draft,finalized,paid
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('generated_at')->nullable();
            $table->timestamps();

            $table->index(['work_date', 'location_id']);
            $table->index(['employee_id', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};