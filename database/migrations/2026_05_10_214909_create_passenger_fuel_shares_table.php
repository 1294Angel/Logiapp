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
        Schema::create('passenger_fuel_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fuel_calculation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('passenger_signup_id')->constrained('show_signups')->cascadeOnDelete();
            $table->decimal('share_gbp', 8, 2);
            $table->decimal('detour_miles', 8, 2)->nullable();
            $table->boolean('is_weighted')->default(false);
            $table->timestamps();
            $table->unique(['fuel_calculation_id', 'passenger_signup_id'], 'pfs_calc_signup_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('passenger_fuel_shares');
    }
};
