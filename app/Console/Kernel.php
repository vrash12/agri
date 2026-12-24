<?php

namespace App\Console;

use App\Support\LocalTime;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Migrations rebuild schema, not operational data. The nightly dump runs
        // outside office hours to preserve records for recovery, and
        // will not start a second time if the previous one is still writing.
        $schedule->command('db:backup')
            ->dailyAt((string) config('backup.schedule_at', '01:30'))
            ->withoutOverlapping()
            ->runInBackground();

        // Provider evidence is refreshed separately from office assessments.
        // The command only writes source snapshots; it never creates a risk
        // level or marks a parcel affected. Hostinger should run schedule:run
        // from its existing cron entry.
        $schedule->command('climate:refresh-sources --provider=open-meteo')
            ->everySixHours()->withoutOverlapping(20)->runInBackground();
        $schedule->command('climate:refresh-sources --provider=recent-rain')
            ->dailyAt('03:15')->withoutOverlapping(30)->runInBackground();
        // Archive last month's period reports in the app (aggregates only, never
        // emailed). Re-running a month adds nothing, so a missed day is harmless.
        $schedule->command('reports:generate-monthly')
            ->monthlyOn(1, '04:30')->timezone(LocalTime::timezone())->withoutOverlapping(60)->runInBackground();
        if (config('climate.sources.sentinel2.enabled', false)) {
            $schedule->command('climate:refresh-sources --provider=sentinel2')
                ->weeklyOn(1, '04:00')->withoutOverlapping(120)->runInBackground();
        }
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
