<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('special_requirements')->nullable()->after('description');
            $table->string('duration')->nullable()->after('special_requirements');
            $table->string('duration_unit')->nullable()->after('duration');
            $table->decimal('base_price', 15, 2)->nullable()->after('duration_unit');
            $table->string('price_unit')->nullable()->after('base_price');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn([
                'special_requirements',
                'duration',
                'duration_unit',
                'base_price',
                'price_unit',
            ]);
        });
    }
};