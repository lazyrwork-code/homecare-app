<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_options', function (Blueprint $table) {
            // Ubah 'type' — dari flat/waktu jadi Layanan Langsung/Layanan Paket
            $table->string('type')->default('Layanan Langsung')->change();

            // Tambah price_unit setelah base_price
            $table->string('price_unit')->nullable()->after('base_price');

            // Tambah description setelah price_unit
            $table->text('description')->nullable()->after('price_unit');
        });
    }

    public function down(): void
    {
        Schema::table('service_options', function (Blueprint $table) {
            $table->dropColumn(['price_unit', 'description']);
            $table->string('type')->change();
        });
    }
};