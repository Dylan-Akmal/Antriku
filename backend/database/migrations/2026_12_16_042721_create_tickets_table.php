<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->date('queue_date');
            $table->unsignedSmallInteger('number');
            $table->string('code', 6);
            $table->char('public_token', 32)->unique();
            $table->enum('source', ['app', 'web', 'walk_in']);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('guest_id')->nullable();
            $table->string('guest_name', 80)->nullable();
            $table->string('guest_phone', 20)->nullable();
            $table->boolean('is_priority')->default(false);
            $table->enum('priority_reason', ['elderly', 'disability', 'pregnant', 'other'])->nullable();
            $table->enum('status', ['waiting', 'called', 'serving', 'done', 'no_show', 'cancelled', 'expired'])
                ->default('waiting');
            $table->foreignId('counter_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('call_count')->default(0);
            $table->timestamp('taken_at')->useCurrent();
            $table->timestamp('first_called_at')->nullable();
            $table->timestamp('last_called_at')->nullable();
            $table->timestamp('serving_started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('near_notified_at')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('rating_comment', 500)->nullable();
            $table->timestamp('rated_at')->nullable();
            $table->timestamps();

            $table->unique(['service_id', 'queue_date', 'number']);
            $table->index(
                ['service_id', 'queue_date', 'status', 'is_priority', 'taken_at'],
                'tickets_queue_order_index'
            );
            $table->index(['location_id', 'queue_date', 'status']);
            $table->index(['counter_id', 'status']);
            $table->index(['user_id', 'created_at']);
            $table->index(['guest_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};