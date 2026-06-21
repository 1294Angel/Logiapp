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
        Schema::table('show_signups', function (Blueprint $table) {
            $table->index(['show_id', 'user_id']);
            $table->index(['show_id', 'role', 'status']);
        });

        Schema::table('car_assignments', function (Blueprint $table) {
            $table->index(['show_id', 'driver_signup_id']);
            $table->index(['show_id', 'passenger_signup_id']);
        });

        Schema::table('blocked_passengers', function (Blueprint $table) {
            $table->index('driver_id');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
            $table->index('action');
        });

        Schema::table('show_groups', function (Blueprint $table) {
            $table->index(['show_id', 'group_id']);
        });
    }

    public function down(): void
    {
        Schema::table('show_signups', function (Blueprint $table) {
            $table->dropIndex(['show_id', 'user_id']);
            $table->dropIndex(['show_id', 'role', 'status']);
        });

        Schema::table('car_assignments', function (Blueprint $table) {
            $table->dropIndex(['show_id', 'driver_signup_id']);
            $table->dropIndex(['show_id', 'passenger_signup_id']);
        });

        Schema::table('blocked_passengers', function (Blueprint $table) {
            $table->dropIndex(['driver_id']);
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['action']);
        });

        Schema::table('show_groups', function (Blueprint $table) {
            $table->dropIndex(['show_id', 'group_id']);
        });
    }
};
