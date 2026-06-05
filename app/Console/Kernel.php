<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        Commands\CreateDefaultAttendance::class,
        // Commands\CreateGenerateTokenEmpDevice::class
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {

        $schedule->command('warning-letter:deactivate')->daily();
        // call Reviewing Employee Attendance
        $schedule->command('attendance:review')->monthly();

        // $schedule->command('inspire')->everyMinute();
        $schedule->command('attendance:record')->dailyAt('03:00');
        $schedule->command('attendance:record')->dailyAt('04:00');

        // reminder check in & out
        $schedule->command('attendance:check-reminder --in')->dailyAt('07:50');
        $schedule->command('attendance:check-reminder --in')->dailyAt('08:45');
        $schedule->command('attendance:check-reminder --out')->dailyAt('17:00');
        $schedule->command('attendance:check-reminder --out')->dailyAt('17:20');

        // clean log
        $schedule->command('activitylog:clean')->daily();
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
