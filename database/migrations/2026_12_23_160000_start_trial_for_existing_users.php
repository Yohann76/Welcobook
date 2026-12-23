<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('trial_reminder_sent_at')->nullable();
        });

        // Accounts created before billing get the same trial as new ones.
        DB::table('users')->whereNull('trial_ends_at')->update([
            'trial_ends_at' => now()->addDays(config()->integer('billing.trial_days')),
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('trial_reminder_sent_at');
        });
    }
};
