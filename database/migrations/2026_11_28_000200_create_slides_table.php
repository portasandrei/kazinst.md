<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slides', function (Blueprint $table) {
            $table->id();
            $table->string('image');              // path under the media root (storage/app/public/media)
            $table->json('title')->nullable();    // {ro, ru}; empty = image only
            $table->json('subtitle')->nullable();
            $table->json('button_label')->nullable();
            $table->json('image_alt')->nullable();
            $table->string('link', 255)->nullable(); // relative path ("/categorie/centrale") or absolute URL
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slides');
    }
};
