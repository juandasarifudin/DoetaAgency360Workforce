<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_assignment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shift_slot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type', 30); // booked,cancelled,replaced,reopened,completed,no_show
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('related_assignment_id')->nullable()->constrained('shift_assignments')->nullOnDelete();
            $table->string('reason', 255)->nullable();
            $table->dateTime('occurred_at');
            $table->dateTime('created_at')->nullable();
            $table->index(['shift_assignment_id', 'occurred_at'], 'sae_assign_time_idx');
            $table->index(['shift_slot_id', 'occurred_at'], 'sae_slot_time_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_assignment_events');
    }
};
