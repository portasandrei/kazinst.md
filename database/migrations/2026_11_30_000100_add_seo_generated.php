<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fingerprints of SEO texts written by `kazinst:seo`, so it never overwrites text a person edited. */
return new class extends Migration
{
    private const TABLES = ['products', 'categories', 'pages'];

    public function up(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->json('seo_generated')->nullable());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('seo_generated'));
        }
    }
};
