<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();
            $table->foreignId('shift_id')
                  ->constrained('shifts')
                  ->cascadeOnDelete();
            $table->date('date');
            $table->enum('status', [
                'scheduled',
                'active',
                'completed',
                'absent',
            ])->default('scheduled');
            $table->text('note')->nullable();
            $table->timestamps();

            // 1 user hanya boleh 1 shift per tanggal
            $table->unique(['user_id', 'date']);

            $table->index(['date', 'status']);
            $table->index(['shift_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_shifts');
    }
};