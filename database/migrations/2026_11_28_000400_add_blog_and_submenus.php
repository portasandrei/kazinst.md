<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Blog articles are pages of type "post"; menu items can have one level of sub-items. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('type', 10)->default('page')->index()->after('slug');
            $table->timestamp('published_at')->nullable()->after('status');
        });
        Schema::table('menu_items', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('location')->constrained('menu_items')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('parent_id'));
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn(['type', 'published_at']));
    }
};
