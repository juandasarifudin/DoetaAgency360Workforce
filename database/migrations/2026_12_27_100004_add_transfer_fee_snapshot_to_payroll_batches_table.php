<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_batches', function (Blueprint $table) {
            $table->unsignedInteger('transfer_fee_total')->default(0);
            $table->text('worker_payment_breakdown')->nullable(); // JSON: employee_id => gross, fee, net, bank_name
            $table->dateTime('worker_payment_calculated_at')->nullable();
            $table->foreignId('worker_payment_calculated_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('payrolls', function (Blueprint $table) {
            $table->unsignedInteger('transfer_fee_amount')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('payroll_batches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('worker_payment_calculated_by');
            $table->dropColumn(['transfer_fee_total', 'worker_payment_breakdown', 'worker_payment_calculated_at']);
        });

        Schema::table('payrolls', function (Blueprint $table) {
            $table->dropColumn('transfer_fee_amount');
        });
    }
};
