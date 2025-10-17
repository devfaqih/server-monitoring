<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\ApplicationHealth; // Asumsi model AplicationHealth ada
use App\Models\DatabaseHealth; // Asumsi model DatabaseHealth ada
use App\Models\ServerMetric; // Asumsi model ServerMetric ada

class CleanupOldMetrics extends Command
{
    /**
     * Nama dan tanda tangan dari perintah konsol.
     *
     * @var string
     */
    protected $signature = 'metrics:cleanup';

    /**
     * Deskripsi perintah konsol.
     *
     * @var string
     */
    protected $description = 'Clean up application, database, and server metrics older than one day.';

    /**
     * Buat instance perintah baru.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Jalankan perintah konsol.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting cleanup of old metrics...');

        // Tentukan batas waktu: semua data sebelum hari ini pada pukul 00:00:00
        $oneDayAgo = Carbon::now()->subDay()->startOfDay();

        // Bersihkan data dari tabel 'aplication_healths'
        $deletedAppHealths = ApplicationHealth::where('created_at', '<', $oneDayAgo)->delete();
        $this->info("{$deletedAppHealths} records deleted from aplication_healths table.");

        // Bersihkan data dari tabel 'database_healths'
        $deletedDbHealths = DatabaseHealth::where('created_at', '<', $oneDayAgo)->delete();
        $this->info("{$deletedDbHealths} records deleted from database_healths table.");

        // Bersihkan data dari tabel 'server_matrics'
        $deletedServerMetrics = ServerMetric::where('created_at', '<', $oneDayAgo)->delete();
        $this->info("{$deletedServerMetrics} records deleted from server_matrics table.");

        $this->info('Cleanup complete.');

        return 0;
    }
}
