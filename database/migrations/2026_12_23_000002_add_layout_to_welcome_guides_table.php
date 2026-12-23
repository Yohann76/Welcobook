<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('welcome_guides', function (Blueprint $table) {
            $table->jsonb('theme')->nullable();
            $table->jsonb('published_layout')->nullable();
            $table->unsignedInteger('layout_revision')->default(0);
        });

        Schema::create('guide_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('welcome_guide_id')->constrained()->cascadeOnDelete();
            $table->text('encoded_image');
            $table->index('welcome_guide_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_images');

        Schema::table('welcome_guides', function (Blueprint $table) {
            $table->dropColumn(['theme', 'published_layout', 'layout_revision']);
        });
    }
};
