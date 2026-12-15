<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->char('prefix', 1);
            $table->unsignedSmallInteger('daily_quota')->default(100);
            $table->unsignedTinyInteger('max_recalls')->default(3);
            $table->unsignedTinyInteger('priority_interval')->default(3);
            $table->unsignedTinyInteger('notify_before_count')->default(3);
            $table->unsignedSmallInteger('notify_before_minutes')->default(10);
            $table->unsignedSmallInteger('default_service_minutes')->default(10);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['location_id', 'prefix']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};