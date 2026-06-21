<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->foreignId('region_id')->nullable()->after('id')->constrained('regions')->nullOnDelete();
            $table->foreignId('reeve_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('group_head_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropForeign(['region_id']);
            $table->dropForeign(['reeve_user_id']);
            $table->dropForeign(['group_head_user_id']);
            $table->dropColumn(['region_id', 'reeve_user_id', 'group_head_user_id']);
        });
    }
};
