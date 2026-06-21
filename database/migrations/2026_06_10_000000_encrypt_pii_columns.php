<?php

use App\Support\BlindIndex;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── users ─────────────────────────────────────────────────────────────

        // Drop plaintext unique indexes before changing column types
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropUnique(['username']);
        });

        // Widen columns to fit encrypted ciphertext
        Schema::table('users', function (Blueprint $table) {
            $table->text('name')->change();
            $table->text('email')->nullable()->change();
            $table->text('username')->nullable()->change();
            $table->char('email_hash', 64)->nullable()->after('email');
            $table->char('username_hash', 64)->nullable()->after('username');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('email_hash');
            $table->unique('username_hash');
        });

        DB::table('users')->lazyById()->each(function ($user) {
            DB::table('users')->where('id', $user->id)->update([
                'name'          => $user->name !== null ? Crypt::encryptString($user->name) : null,
                'email'         => $user->email !== null ? Crypt::encryptString($user->email) : null,
                'email_hash'    => $user->email !== null ? BlindIndex::make($user->email) : null,
                'username'      => $user->username !== null ? Crypt::encryptString($user->username) : null,
                'username_hash' => $user->username !== null ? BlindIndex::make($user->username) : null,
            ]);
        });

        // ── pickup_locations ──────────────────────────────────────────────────

        Schema::table('pickup_locations', function (Blueprint $table) {
            $table->text('label')->change();
            $table->text('address')->change();
        });

        DB::table('pickup_locations')->lazyById()->each(function ($loc) {
            DB::table('pickup_locations')->where('id', $loc->id)->update([
                'label'   => $loc->label !== null ? Crypt::encryptString($loc->label) : null,
                'address' => $loc->address !== null ? Crypt::encryptString($loc->address) : null,
            ]);
        });

        // ── shows ─────────────────────────────────────────────────────────────

        Schema::table('shows', function (Blueprint $table) {
            $table->text('location_name')->change();
            $table->text('location_address')->change();
        });

        DB::table('shows')->lazyById()->each(function ($show) {
            DB::table('shows')->where('id', $show->id)->update([
                'location_name'    => $show->location_name !== null ? Crypt::encryptString($show->location_name) : null,
                'location_address' => $show->location_address !== null ? Crypt::encryptString($show->location_address) : null,
            ]);
        });
    }

    public function down(): void
    {
        // Decrypt existing data before restoring schema
        DB::table('users')->lazyById()->each(function ($user) {
            try {
                DB::table('users')->where('id', $user->id)->update([
                    'name'     => $user->name !== null ? Crypt::decryptString($user->name) : null,
                    'email'    => $user->email !== null ? Crypt::decryptString($user->email) : null,
                    'username' => $user->username !== null ? Crypt::decryptString($user->username) : null,
                ]);
            } catch (\Exception) {}
        });

        DB::table('pickup_locations')->lazyById()->each(function ($loc) {
            try {
                DB::table('pickup_locations')->where('id', $loc->id)->update([
                    'label'   => $loc->label !== null ? Crypt::decryptString($loc->label) : null,
                    'address' => $loc->address !== null ? Crypt::decryptString($loc->address) : null,
                ]);
            } catch (\Exception) {}
        });

        DB::table('shows')->lazyById()->each(function ($show) {
            try {
                DB::table('shows')->where('id', $show->id)->update([
                    'location_name'    => $show->location_name !== null ? Crypt::decryptString($show->location_name) : null,
                    'location_address' => $show->location_address !== null ? Crypt::decryptString($show->location_address) : null,
                ]);
            } catch (\Exception) {}
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email_hash']);
            $table->dropUnique(['username_hash']);
            $table->dropColumn(['email_hash', 'username_hash']);
            $table->string('name')->change();
            $table->string('email')->nullable()->change();
            $table->string('username', 255)->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('email');
            $table->unique('username');
        });

        Schema::table('pickup_locations', function (Blueprint $table) {
            $table->string('label')->change();
            $table->string('address')->change();
        });

        Schema::table('shows', function (Blueprint $table) {
            $table->string('location_name')->change();
            $table->string('location_address')->change();
        });
    }
};
