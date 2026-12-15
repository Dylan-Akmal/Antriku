<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('counter_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('counter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->date('reserved_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('customer_name', 80);
            $table->string('customer_phone', 20)->nullable();
            $table->string('notes')->nullable();
            $table->enum('status', ['booked', 'checked_in', 'completed', 'cancelled', 'no_show'])
                ->default('booked');
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamps();

            $table->index(['counter_id', 'reserved_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('counter_reservations');
    }
};