<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rename user_id column and add polymorphic columns
        Schema::table('addresses', function (Blueprint $table) {
            // Drop the old foreign key and user_id column
            $table->dropForeignIdFor(User::class);
            $table->dropColumn('user_id');
        });

        // Add polymorphic columns
        Schema::table('addresses', function (Blueprint $table) {
            // morphs() automatically creates addressable_id, addressable_type columns and index
            $table->morphs('addressable');
        });
    }

    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            // Drop polymorphic columns
            $table->dropMorphs('addressable');
        });

        // Re-add the original user_id foreign key
        Schema::table('addresses', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->index('user_id');
        });
    }
};
