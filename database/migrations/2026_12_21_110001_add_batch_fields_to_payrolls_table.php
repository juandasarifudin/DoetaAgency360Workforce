<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            $table->foreignId('payroll_batch_id')->nullable()->after('attendance_id')->constrained('payroll_batches')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->after('generated_by')->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable()->after('reviewed_by');
            $table->dateTime('submitted_to_finance_at')->nullable()->after('reviewed_at');
            $table->foreignId('submitted_to_finance_by')->nullable()->after('submitted_to_finance_at')->constrained('users')->nullOnDelete();
            $table->index(['payroll_batch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submitted_to_finance_by');
            $table->dropColumn('submitted_to_finance_at');
            $table->dropColumn('reviewed_at');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropConstrainedForeignId('payroll_batch_id');
        });
    }
};