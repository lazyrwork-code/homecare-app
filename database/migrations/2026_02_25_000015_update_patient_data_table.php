<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop existing table if exists
        Schema::dropIfExists('patient_data');

        // Create new table with updated structure
        Schema::create('patient_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('nama'); // Nama pasien
            $table->date('tanggal_lahir'); // Tanggal lahir pasien
            $table->enum('jenis_kelamin', ['laki-laki', 'perempuan']); // Jenis kelamin
            $table->string('hubungan_pasien'); // Hubungan dengan pasien (e.g., 'orang tua', 'anak', 'suami/istri')
            $table->text('catatan_umum')->nullable(); // Catatan umum (opsional)
            $table->timestamps();
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_data');
    }
};
