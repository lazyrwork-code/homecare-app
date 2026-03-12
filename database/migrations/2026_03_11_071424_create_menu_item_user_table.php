<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_item_user', function (Blueprint $table) {
            $table->foreignId('menu_item_id')->constrained('menu_items')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->boolean('is_allowed')->default(true);
            $table->primary(['menu_item_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_item_user');
    }
};