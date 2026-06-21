<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 60)->unique()->nullable()->after('name');
            $table->foreignId('region_id')->nullable()->after('group_id')->constrained('regions')->nullOnDelete();
            $table->boolean('must_change_password')->default(false)->after('is_active');
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropForeign(['region_id']);
            $table->dropColumn(['username', 'region_id', 'must_change_password']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
