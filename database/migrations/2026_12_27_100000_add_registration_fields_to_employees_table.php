<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('email', 150)->nullable()->index();
            $table->string('whatsapp', 30)->nullable();
            $table->text('address_ktp')->nullable();
            $table->string('ktp_path', 255)->nullable();
            $table->dateTime('ktp_deleted_at')->nullable();
            $table->foreignId('ktp_verified_by')->nullable()->after('ktp_deleted_at')->constrained('users')->nullOnDelete();
            $table->dateTime('ktp_verified_at')->nullable();
            $table->string('emergency_contact_name', 120)->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->string('education', 100)->nullable();
            $table->date('first_work_date')->nullable();
            $table->string('registration_status', 20)->default('approved')->index(); // pending, approved, rejected
            $table->foreignId('registration_decision_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('registration_decision_at')->nullable();
            $table->text('registration_rejection_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ktp_verified_by');
            $table->dropConstrainedForeignId('registration_decision_by');
            $table->dropColumn([
                'email', 'whatsapp', 'address_ktp', 'ktp_path', 'ktp_deleted_at', 'ktp_verified_at',
                'emergency_contact_name', 'emergency_contact_phone', 'education', 'first_work_date',
                'registration_status', 'registration_decision_at', 'registration_rejection_reason',
            ]);
        });
    }
};
