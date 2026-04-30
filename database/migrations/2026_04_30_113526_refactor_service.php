<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('type')->nullable()->after('name'); // Tipe Layanan
            $table->unsignedInteger('order')->default(0)->after('price'); // Urutan
            $table->dropColumn('is_status_active'); // hapus kolom ini
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['type', 'order']);
            $table->boolean('is_status_active')->default(false);
        });
    }
};