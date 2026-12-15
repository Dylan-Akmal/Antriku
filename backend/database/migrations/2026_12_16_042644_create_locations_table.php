<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->enum('category', ['clinic', 'barbershop', 'campus', 'workshop', 'restaurant', 'other']);
            $table->string('address');
            $table->string('city', 60)->index();
            $table->string('unit_label', 20)->default('Loket');
            $table->boolean('is_paused')->default(false);
            $table->string('pause_reason', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};