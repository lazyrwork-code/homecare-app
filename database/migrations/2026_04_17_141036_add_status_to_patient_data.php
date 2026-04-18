<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patient_data', function (Blueprint $table) {
            $table->string('status')->after('catatan_umum');
            $table->softDeletes()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('patient_data', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};