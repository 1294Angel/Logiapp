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
        Schema::create('tent_space_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('show_id')->constrained()->cascadeOnDelete();
            $table->foreignId('offering_signup_id')->constrained('show_signups')->cascadeOnDelete();
            $table->foreignId('recipient_signup_id')->nullable()->constrained('show_signups')->nullOnDelete();
            $table->integer('spaces_offered');
            $table->integer('spaces_taken')->default(0);
            $table->enum('status', ['available', 'partially_taken', 'full'])->default('available');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tent_space_offers');
    }
};
