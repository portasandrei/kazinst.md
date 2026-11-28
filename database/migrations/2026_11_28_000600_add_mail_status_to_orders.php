<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Whether the order emails (to the shop and to the customer) went out. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('admin_mailed_at')->nullable()->after('admin_note');
            $table->timestamp('customer_mailed_at')->nullable()->after('admin_mailed_at');
            $table->string('mail_error', 255)->nullable()->after('customer_mailed_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['admin_mailed_at', 'customer_mailed_at', 'mail_error']));
    }
};
