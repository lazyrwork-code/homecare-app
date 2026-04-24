<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caregiver_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('day', [
                'monday', 'tuesday', 'wednesday',
                'thursday', 'friday', 'saturday', 'sunday'
            ]);
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Pastikan tidak ada shift yang overlap di hari yang sama
            // (validasi overlap tetap di aplikasi, ini hanya prevent exact duplicate)
            $table->unique(['user_id', 'day', 'start_time', 'end_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caregiver_schedules');
    }
};