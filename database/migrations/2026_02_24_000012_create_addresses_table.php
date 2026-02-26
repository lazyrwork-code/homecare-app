<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('label')->nullable(); // e.g., 'Rumah', 'Kantor'
            $table->string('street_address'); // Jalan/alamat
            $table->string('district'); // Kelurahan/Kecamatan
            $table->string('sub_district'); // Desa/Sub-district
            $table->string('city'); // Kota
            $table->string('province'); // Provinsi
            $table->string('postal_code', 10); // Kode pos
            $table->string('country')->default('Indonesia'); // Negara
            $table->text('notes')->nullable(); // Catatan tambahan
            $table->boolean('is_primary')->default(false); // Alamat utama
            $table->timestamps();
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
