<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('show_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_signup_id')->constrained('show_signups')->cascadeOnDelete();
            $table->foreignId('passenger_signup_id')->constrained('show_signups')->cascadeOnDelete();
            $table->foreignId('pickup_location_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('pickup_status', ['pending', 'confirmed', 'declined'])->default('pending');
            $table->timestamp('sort_run_at')->nullable();
            $table->timestamps();
            $table->unique(['show_id', 'passenger_signup_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_assignments');
    }
};
