<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        Commands\MonitorServers::class,
        Commands\CleanupOldMetrics::class,
    ];

    protected function schedule(Schedule $schedule)
    {
        // Monitor servers every 5 minutes
        $schedule->command('monitor:servers')
                 ->everyFiveMinutes()
                 ->withoutOverlapping()
                 ->runInBackground();
                 
        // Cleanup old metrics daily
        $schedule->command('metrics:cleanup')
                 ->daily()
                 ->at('02:00');

        // Jalankan auto-resolve setiap 5 menit setelah monitoring
        $schedule->command('alerts:auto-resolve')->everyFiveMinutes();
    }

    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}