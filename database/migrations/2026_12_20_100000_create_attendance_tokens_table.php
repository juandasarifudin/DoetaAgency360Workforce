<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('division_id')->nullable()->constrained()->nullOnDelete();
            $table->date('work_date')->index();
            $table->string('token_hash', 64)->unique();
            $table->string('token_plain', 32); // short-lived display/fallback code; rotates frequently
            $table->dateTime('expires_at')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['location_id', 'division_id', 'work_date'], 'att_tokens_ctx_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_tokens');
    }
};