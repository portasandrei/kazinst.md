<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Admin UI language per user, and the protected super-admin account. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('admin_locale', 5)->default('en')->after('role');
            $table->boolean('is_super_admin')->default(false)->after('admin_locale');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['admin_locale', 'is_super_admin']));
    }
};
