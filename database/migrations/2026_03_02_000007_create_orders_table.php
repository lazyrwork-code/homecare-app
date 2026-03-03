<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('caregiver_id')->nullable();
            $table->unsignedBigInteger('service_id');
            $table->unsignedBigInteger('service_option_id')->nullable();
            $table->unsignedBigInteger('patient_data_id')->nullable();
            $table->unsignedBigInteger('address_id')->nullable();
            
            $table->enum('status', ['pending', 'confirmed', 'on_progress', 'completed', 'cancelled'])->default('pending');
            $table->date('scheduled_date');
            $table->time('scheduled_time');
            $table->text('notes')->nullable();
            $table->decimal('total_price', 12, 2)->default(0);
            $table->string('payment_method')->nullable();
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('completed_at')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index('user_id');
            $table->index('caregiver_id');
            $table->index('service_id');
            $table->index('status');
            $table->index('scheduled_date');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
