<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('nama'); // Nama pasien
            $table->integer('umur')->nullable(); // Umur pasien
            $table->enum('jenis_kelamin', ['laki-laki', 'perempuan'])->nullable(); // Jenis kelamin
            $table->string('agama')->nullable(); // Agama
            $table->string('hubungan_pasien')->nullable(); // Hubungan pasien (e.g., 'orang tua', 'anak', 'suami/istri')
            $table->text('keluhan')->nullable(); // Keluhan pasien
            $table->timestamps();
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_data');
    }
};
