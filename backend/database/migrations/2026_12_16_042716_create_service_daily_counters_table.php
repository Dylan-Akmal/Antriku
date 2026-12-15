<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_daily_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->date('queue_date');
            $table->unsignedSmallInteger('last_number')->default(0);
            $table->unsignedTinyInteger('regular_streak')->default(0);
            $table->timestamps();

            $table->unique(['service_id', 'queue_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_daily_counters');
    }
};