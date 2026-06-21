<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('show_signups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('show_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['driver', 'passenger']);
            $table->foreignId('pickup_location_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('needs_tent_space')->default(false);
            $table->unsignedSmallInteger('tent_spaces_available')->default(0);
            $table->enum('status', ['pending', 'confirmed', 'cancelled'])->default('pending');
            $table->timestamps();
            $table->unique(['show_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('show_signups');
    }
};
