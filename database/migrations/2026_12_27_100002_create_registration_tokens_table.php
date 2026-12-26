<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Single active row only (id = 1). No daily history is kept.
        Schema::create('registration_tokens', function (Blueprint $table) {
            $table->unsignedSmallInteger('id')->primary();
            $table->char('token_hash', 64);
            $table->text('token_encrypted');
            $table->dateTime('expires_at');
            $table->dateTime('rotated_at')->nullable();
            $table->foreignId('rotated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_tokens');
    }
};
