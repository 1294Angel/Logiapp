<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shows', function (Blueprint $table) {
            $table->unsignedSmallInteger('sort_days_before')->default(7)->after('auto_enrol_groups');
            $table->unsignedSmallInteger('reminder_days_before')->nullable()->after('sort_days_before');
        });
    }

    public function down(): void
    {
        Schema::table('shows', function (Blueprint $table) {
            $table->dropColumn(['sort_days_before', 'reminder_days_before']);
        });
    }
};
