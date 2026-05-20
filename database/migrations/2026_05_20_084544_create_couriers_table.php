<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 25);
            $table->string('nik', 32)->nullable()->unique();
            $table->unsignedTinyInteger('level');
            $table->string('vehicle_type', 32)->nullable();
            $table->string('vehicle_plate', 16)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('name');
            $table->index('level');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('couriers');
    }
};
