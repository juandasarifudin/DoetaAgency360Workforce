<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manpower_requests', function (Blueprint $table) {
            $table->dateTime('roster_sent_at')->nullable()->after('published_at');
            $table->foreignId('roster_sent_by')->nullable()->after('roster_sent_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('manpower_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('roster_sent_by');
            $table->dropColumn('roster_sent_at');
        });
    }
};
