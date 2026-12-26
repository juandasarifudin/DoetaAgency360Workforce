<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_code', 40)->unique();
            $table->date('period_start')->index();
            $table->date('period_end')->index();
            $table->string('status', 20)->default('submitted')->index(); // submitted, paid
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('finance_marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('finance_marked_at')->nullable();
            $table->unsignedInteger('total_workers')->default(0);
            $table->unsignedInteger('total_amount')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_batches');
    }
};