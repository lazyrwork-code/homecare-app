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
            
            // Tanda-tanda Vital (JSON)
            $table->json('vital_signs')->nullable()->comment('JSON: blood_pressure_systolic, blood_pressure_diastolic, temperature, heart_rate, respiratory_rate, sp_o2, pain_scale');
            
            // Asesmen Kondisi Pasien (JSON)
            $table->json('assessment')->nullable()->comment('JSON: keluhan_utama, kesadaran, kondisi_fisik_umum');
            
            // Tindakan (JSON)
            $table->json('actions')->nullable()->comment('JSON: routine_actions[], detail_tindakan');
            
            // Kesimpulan
            $table->text('conclusion')->nullable();
            
            // Foto (path ke storage)
            $table->string('photo_path')->nullable();
            $table->string('photo_original_name')->nullable();
            
            $table->timestamps();
        });

        // Tabel untuk obat-obat yang diberikan (one-to-many dengan visit_notes)
        Schema::create('visit_note_medications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_note_id')->constrained('visit_notes')->onDelete('cascade');
            $table->string('nama_obat')->nullable();
            $table->string('dosis')->nullable();
            $table->string('cara_pemberian')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visit_note_medications');
        Schema::dropIfExists('visit_notes');
    }
};
