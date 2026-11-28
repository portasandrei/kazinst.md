<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Visitor contact asked at chat start, and live replies from an operator in the admin. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->string('visitor_name', 120)->nullable()->after('locale');
            $table->string('visitor_phone', 30)->nullable()->after('visitor_name');
            $table->boolean('operator_active')->default(false)->after('message_count'); // AI paused while a person answers
            $table->foreignId('operator_id')->nullable()->after('operator_active')->constrained('users')->nullOnDelete();
            $table->timestamp('last_visitor_at')->nullable()->after('operator_id');
            $table->timestamp('admin_read_at')->nullable()->after('last_visitor_at');
        });
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('role')->constrained()->nullOnDelete(); // operator who wrote it
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', fn (Blueprint $table) => $table->dropConstrainedForeignId('user_id'));
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('operator_id');
            $table->dropColumn(['visitor_name', 'visitor_phone', 'operator_active', 'last_visitor_at', 'admin_read_at']);
        });
    }
};
