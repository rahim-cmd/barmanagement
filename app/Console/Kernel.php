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
        // Check subscription expiry daily at 2 AM
        $schedule->command('app:check-subscription-expiry')
            ->dailyAt('02:00')
            ->withoutOverlapping()
            ->onFailure(function () {
                \Log::error('Subscription expiry check failed');
            });

        // Send subscription expiry reminders daily at 8 AM
        $schedule->command('app:send-subscription-reminders')
            ->dailyAt('08:00')
            ->withoutOverlapping();

        $schedule->command('app:auto-close-support-tickets')
            ->dailyAt('09:00')
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
