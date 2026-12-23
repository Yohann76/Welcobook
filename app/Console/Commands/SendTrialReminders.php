<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\TrialEndingSoon;
use App\Support\HostAccess;
use Illuminate\Console\Command;

class SendTrialReminders extends Command
{
    protected $signature = 'billing:send-trial-reminders';

    protected $description = 'E-mail hosts whose free trial ends soon';

    public function handle(): int
    {
        if (! HostAccess::enabled()) {
            return self::SUCCESS;
        }

        User::query()
            ->whereNull('trial_reminder_sent_at')
            ->whereNotNull('email_verified_at')
            ->whereBetween('trial_ends_at', [now(), now()->addDays(config()->integer('billing.trial_reminder_days'))])
            ->whereDoesntHave('subscriptions')
            ->eachById(function (User $user): void {
                if ($user->trial_ends_at === null) {
                    return;
                }

                $user->notify(new TrialEndingSoon($user->trial_ends_at));
                $user->forceFill(['trial_reminder_sent_at' => now()])->save();
            });

        return self::SUCCESS;
    }
}
