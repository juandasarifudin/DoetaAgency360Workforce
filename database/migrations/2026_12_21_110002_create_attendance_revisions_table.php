<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('revised_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('old_check_in_at')->nullable();
            $table->dateTime('old_check_out_at')->nullable();
            $table->dateTime('new_check_in_at')->nullable();
            $table->dateTime('new_check_out_at')->nullable();
            $table->text('reason');
            $table->timestamps();

            $table->index(['attendance_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_revisions');
    }
};