<?php

namespace App\Console\Commands;

use App\Models\Intake;
use App\Models\User;
use App\Notifications\IntakeNotification;
use Illuminate\Console\Command;

class SendIntakeNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'intakes:send-notifications';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send daily reminders and end-of-intake notifications for herbal intakes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting intake notification process...');

        // Get all active intakes
        $activeIntakes = Intake::where('start_date', '<=', today())
            ->whereDate('start_date', '<=', today()->toDateString())
            ->get()
            ->filter(function ($intake) {
                return $intake->is_active;
            });

        $this->info("Found " . count($activeIntakes) . " active intakes");

        // Send daily reminders
        foreach ($activeIntakes as $intake) {
            $this->sendDailyReminder($intake);
            $this->checkForEndingIntake($intake);
            $this->checkForEndedIntake($intake);
        }

        $this->info('Intake notification process completed!');
    }

    /**
     * Send daily reminder for active intake
     */
    private function sendDailyReminder(Intake $intake): void
    {
        $user = $intake->user;
        if (!$user) return;

        // Check if we haven't already sent a reminder today
        $existingReminder = $user->notifications()
            ->where('type', 'daily_reminder')
            ->where('intake_id', $intake->id)
            ->whereDate('created_at', today())
            ->exists();

        if (!$existingReminder) {
            $user->notify(new IntakeNotification($intake, 'daily_reminder', $intake->frequency));
            $this->info("Sent daily reminder to {$user->email} for {$intake->herb_name}");
        }
    }

    /**
     * Check if intake is ending soon (3 days before end date)
     */
    private function checkForEndingIntake(Intake $intake): void
    {
        $user = $intake->user;
        if (!$user) return;

        $endDate = $intake->getEndDateAttribute();
        $daysUntilEnd = today()->diffInDays($endDate);

        // Send notification 3 days before end if not already sent
        if ($daysUntilEnd === 3) {
            $existingNotification = $user->notifications()
                ->where('type', 'intake_ending')
                ->where('intake_id', $intake->id)
                ->exists();

            if (!$existingNotification) {
                $user->notify(new IntakeNotification($intake, 'intake_ending'));
                $this->info("Sent ending notification to {$user->email} for {$intake->herb_name}");
            }
        }
    }

    /**
     * Check if intake has ended and send completion notification
     */
    private function checkForEndedIntake(Intake $intake): void
    {
        $user = $intake->user;
        if (!$user) return;

        $endDate = $intake->getEndDateAttribute();

        // Send notification on the last day
        if (today()->toDateString() === $endDate->toDateString()) {
            $existingNotification = $user->notifications()
                ->where('type', 'intake_ended')
                ->where('intake_id', $intake->id)
                ->exists();

            if (!$existingNotification) {
                $user->notify(new IntakeNotification($intake, 'intake_ended'));
                $this->info("Sent completion notification to {$user->email} for {$intake->herb_name}");
            }
        }
    }
}
