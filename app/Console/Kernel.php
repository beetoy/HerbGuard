<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Send daily intake notifications and reminders at 9:00 AM
        $schedule->command('intakes:send-notifications')
            ->dailyAt('09:00')
            ->withoutOverlapping();

        // Optional: Run again at noon and evening
        $schedule->command('intakes:send-notifications')
            ->dailyAt('12:00')
            ->withoutOverlapping();

        $schedule->command('intakes:send-notifications')
            ->dailyAt('18:00')
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
