<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trip_id')->constrained();
            $table->string('seat_label', 4);
            $table->unique(['trip_id', 'seat_label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_seats');
    }
};
