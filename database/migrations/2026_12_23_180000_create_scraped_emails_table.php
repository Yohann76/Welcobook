<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scraped_emails', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('strategy', 160);
            $table->boolean('validated')->default(false);
            $table->string('validation_status', 20)->default('pending');
            $table->string('validation_message')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
            $table->index(['strategy', 'validation_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scraped_emails');
    }
};
