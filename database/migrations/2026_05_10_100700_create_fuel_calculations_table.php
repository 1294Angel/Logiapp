<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('show_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_signup_id')->constrained('show_signups')->cascadeOnDelete();
            $table->decimal('total_distance_miles', 8, 2);
            $table->decimal('total_cost_gbp', 8, 2);
            $table->decimal('cost_per_person_gbp', 8, 2);
            $table->unsignedSmallInteger('occupant_count');
            $table->decimal('fuel_price_per_litre', 6, 3);
            $table->timestamp('calculated_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_calculations');
    }
};
