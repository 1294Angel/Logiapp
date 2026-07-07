<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('show_signups', function (Blueprint $table) {
            $table->unsignedSmallInteger('car_seats_override')->nullable()->after('role');
            $table->text('notes')->nullable()->after('needs_tent_space');
        });
    }

    public function down(): void
    {
        Schema::table('show_signups', function (Blueprint $table) {
            $table->dropColumn(['car_seats_override', 'notes']);
        });
    }
};
