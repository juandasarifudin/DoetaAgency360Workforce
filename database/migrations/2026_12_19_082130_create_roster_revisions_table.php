<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roster_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manpower_request_id')->constrained()->cascadeOnDelete();
            $table->date('work_date')->index();
            $table->foreignId('shift_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('old_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('new_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('change_type', 30); // replacement,cancellation,reopen,adjustment
            $table->string('reason', 255)->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('changed_at');
            $table->dateTime('notified_to_client_at')->nullable(); // saat roster final sudah dikirim ke HRD
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->index(['manpower_request_id', 'changed_at'], 'rr_request_time_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roster_revisions');
    }
};
