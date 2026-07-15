<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // -- Copy paste to cron after the merge to make sure all schedule is running at the scheduled time
        // -- /var/www/eportal/ePortal-api && /usr/bin/php artisan schedule:run
        $schedule->command('autofoward:filings')->dailyAt("07:00")->timezone('Asia/Manila')->withoutOverlapping(10)->runInBackground();
        $schedule->command('autoupdate:employeestatus')->dailyAt("07:00")->timezone('Asia/Manila')->withoutOverlapping(10)->runInBackground();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
