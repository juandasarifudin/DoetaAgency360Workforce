<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manpower_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manpower_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('division_id')->constrained()->cascadeOnDelete();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('required_qty');
            $table->string('special_notes', 255)->nullable();
            $table->timestamps();
            $table->index(['manpower_request_id', 'division_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manpower_request_items');
    }
};
