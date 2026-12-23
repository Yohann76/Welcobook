<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scraped_emails', function (Blueprint $table) {
            $table->boolean('campaign_eligible')->default(false)->after('validated');
            $table->string('outreach_basis', 40)->nullable()->after('campaign_eligible');
            $table->timestamp('prospection_informed_at')->nullable()->after('outreach_basis');
            $table->timestamp('unsubscribed_at')->nullable()->after('prospection_informed_at');
            $table->string('unsubscribe_token', 96)->nullable()->unique()->after('unsubscribed_at');
            $table->index(['validated', 'campaign_eligible', 'unsubscribed_at'], 'scraped_emails_campaign_ready_idx');
        });

        Schema::create('email_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('status', 20)->default('draft');
            $table->string('contact_subject', 255);
            $table->text('contact_body');
            $table->string('followup_subject', 255)->nullable();
            $table->text('followup_body')->nullable();
            $table->unsignedSmallInteger('interval_minutes')->default(5);
            $table->unsignedSmallInteger('daily_limit')->default(20);
            $table->unsignedSmallInteger('followup_delay_days')->default(5);
            $table->timestamp('next_send_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'next_send_at']);
        });

        Schema::create('email_campaign_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scraped_email_id')->constrained()->cascadeOnDelete();
            $table->string('contact_status', 20)->default('pending');
            $table->timestamp('contact_sent_at')->nullable();
            $table->string('followup_status', 20)->default('pending');
            $table->timestamp('followup_sent_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->unique(['email_campaign_id', 'scraped_email_id']);
            $table->index(['email_campaign_id', 'contact_status', 'followup_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaign_recipients');
        Schema::dropIfExists('email_campaigns');
        Schema::table('scraped_emails', function (Blueprint $table) {
            $table->dropIndex('scraped_emails_campaign_ready_idx');
            $table->dropUnique(['unsubscribe_token']);
            $table->dropColumn([
                'campaign_eligible', 'outreach_basis', 'prospection_informed_at',
                'unsubscribed_at', 'unsubscribe_token',
            ]);
        });
    }
};
