<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('welcome_guides', function (Blueprint $table) {
            $table->text('share_token')->nullable();
            $table->string('share_token_hash', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('welcome_guides', function (Blueprint $table) {
            $table->dropUnique(['share_token_hash']);
            $table->dropColumn(['share_token', 'share_token_hash']);
        });
    }
};
