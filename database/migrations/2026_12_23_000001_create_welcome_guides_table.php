<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('welcome_guides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->unique()->constrained()->cascadeOnDelete();
            $table->jsonb('answers');
            $table->jsonb('blocks');
            $table->unsignedSmallInteger('schema_version');
            $table->unsignedSmallInteger('completed_steps')->default(0);
            $table->text('access_code')->nullable();
            $table->text('wifi_password')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('welcome_guides');
    }
};
