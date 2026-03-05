<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('visit_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignId('caregiver_id')->constrained('users')->onDelete('cascade');
            
            // Tanggal dan waktu kunjungan
            $table->date('visit_date');
            $table->time('visit_time')->nullable();
            
            // Keluhan Pasien
            $table->text('complaint')->nullable();
            
            // Hasil Pemeriksaan
            $table->text('examination_result')->nullable();
            
            // Foto (path ke storage)
            $table->string('photo_path')->nullable();
            $table->string('photo_original_name')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visit_notes');
    }
};
