<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manpower_request_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('division_id')->constrained()->cascadeOnDelete();
            $table->date('work_date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('slot_no');
            $table->string('status', 20)->default('open')->index(); // draft,open,filled,cancelled,closed
            $table->dateTime('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            // current_assignment_id FK ditambahkan setelah shift_assignments dibuat
            $table->unsignedBigInteger('current_assignment_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['manpower_request_item_id', 'slot_no']);
            $table->index(['work_date', 'division_id', 'status'], 'shift_slots_work_div_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_slots');
    }
};
