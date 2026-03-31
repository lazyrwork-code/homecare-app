<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            // Tambah kolom prefix setelah kolom key
            $table->string('prefix', 8)->after('key')->default('');
            // Tambah kolom last_used_at setelah is_active
            $table->timestamp('last_used_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->dropColumn(['prefix', 'last_used_at']);
        });
    }
};