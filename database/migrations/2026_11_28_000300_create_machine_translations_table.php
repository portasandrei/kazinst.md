<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log of machine translations. It lets `kazinst:translate` refresh a translation when the Romanian
 * source changes or a better engine is available, and never overwrite text a person has edited.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machine_translations', function (Blueprint $table) {
            $table->id();
            $table->string('translatable_type', 60);
            $table->unsignedBigInteger('translatable_id');
            $table->string('field', 40);
            $table->string('locale', 5);
            $table->string('engine', 20);
            $table->char('source_hash', 40);  // sha1 of the Romanian text that was translated
            $table->char('output_hash', 40);  // sha1 of the stored translation; a mismatch means a person edited it
            $table->timestamps();
            $table->unique(['translatable_type', 'translatable_id', 'field', 'locale'], 'machine_translations_target');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machine_translations');
    }
};
