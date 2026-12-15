<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

// The support-ticket tables are superseded by bookings.
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('tickets');
    }

    public function down(): void
    {
        // intentionally empty: the old tickets table is not restored
    }
};
