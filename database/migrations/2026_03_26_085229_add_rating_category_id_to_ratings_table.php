<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ratings', function (Blueprint $table) {
            $table->foreignId('rating_category_id')
                  ->nullable()
                  ->after('order_id')
                  ->constrained('rating_category')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ratings', function (Blueprint $table) {
            $table->dropForeign(['rating_category_id']);
            $table->dropColumn('rating_category_id');
        });
    }
};