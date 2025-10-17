<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Models\ServerMetric;
use App\Models\DatabaseHealth;
use App\Models\ApplicationHealth;
use App\Models\Alert;
use Illuminate\Console\Command;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;

class AutoResolveAlerts extends Command
{
    /**
     * Nama dan signature dari console command.
     *
     * @var string
     */
    protected $signature = 'alerts:auto-resolve {--project=* : Specific project IDs to check}'; 

    /**
     * Deskripsi console command.
     *
     * @var string
     */
    protected $description = 'Auto-resolve alerts when server conditions return to normal';

    /**
     * Jalankan console command.
     *
     * @return int
     */
    public function handle()
    {
        $projectIds = $this->option('project');
        
        $query = Project::where('status', 'active');
        if (!empty($projectIds)) {
            $query->whereIn('id', $projectIds);
        }
        
        $projects = $query->get();
        
        if ($projects->isEmpty()) {
            $this->info('Tidak ada proyek aktif yang ditemukan untuk diperiksa.');
            return Command::SUCCESS;
        }
        
        $this->info('Memeriksa kondisi server untuk auto-resolve alerts...');
        
        foreach ($projects as $project) {
            $this->info("Memeriksa alerts untuk {$project->name}");
            try {
                $this->checkAndResolveServerAlerts($project);
                $this->checkAndResolveDatabaseAlerts($project);
                $this->checkAndResolveApplicationAlerts($project);
            } catch (Exception $e) {
                $this->error("Error saat memeriksa alerts untuk {$project->name}: " . $e->getMessage());
                Log::error("Auto-resolve alerts error untuk proyek {$project->name}", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }
        
        $this->info('Proses auto-resolve alerts selesai.');
        return Command::SUCCESS;
    }
    
    /**
     * Periksa dan resolve alert server jika kondisi sudah normal.
     *
     * @param Project $project
     * @return void
     */
    private function checkAndResolveServerAlerts(Project $project): void
    {
        // Ambil metrik server terbaru
        $latestMetric = $project->serverMetrics()->latest('checked_at')->first();
        
        if (!$latestMetric) {
            $this->warn("  Tidak ada metrik server terbaru untuk {$project->name}");
            return;
        }
        
        $config = $project->monitoring_config ?? [];
        
        // Ambil semua alert yang belum resolved
        $unresolvedAlerts = Alert::where('project_id', $project->id)
            ->where('is_resolved', false)
            ->get();
            
        foreach ($unresolvedAlerts as $alert) {
            $resolved = false;
            
            // Cek berdasarkan tipe alert
            switch ($alert->type) {
                case 'server_down':
                    if ($latestMetric->is_online) {
                        $resolved = true;
                        $this->info("  ✓ Server {$project->name} kembali online. Resolving alert.");
                    }
                    break;
                    
                case 'high_cpu':
                    if (($latestMetric->cpu_usage ?? 0) <= ($config['cpu_threshold'] ?? 80)) {
                        $resolved = true;
                        $this->info("  ✓ CPU usage {$project->name} kembali normal ({$latestMetric->cpu_usage}%). Resolving alert.");
                    }
                    break;
                    
                case 'high_memory':
                    if ($latestMetric->memory_usage_percentage <= ($config['memory_threshold'] ?? 85)) {
                        $resolved = true;
                        $this->info("  ✓ Memory usage {$project->name} kembali normal ({$latestMetric->memory_usage_percentage}%). Resolving alert.");
                    }
                    break;
                    
                case 'high_disk':
                    if ($latestMetric->disk_usage_percentage <= ($config['disk_threshold'] ?? 90)) {
                        $resolved = true;
                        $this->info("  ✓ Disk usage {$project->name} kembali normal ({$latestMetric->disk_usage_percentage}%). Resolving alert.");
                    }
                    break;
            }
            
            // Resolve alert jika kondisi sudah normal
            if ($resolved) {
                $alert->resolve();
            }
        }
    }
    
    /**
     * Periksa dan resolve alert database jika kondisi sudah normal.
     *
     * @param Project $project
     * @return void
     */
    private function checkAndResolveDatabaseAlerts(Project $project): void
    {
        // Ambil health database terbaru
        $latestDbHealth = $project->databaseHealth()->latest('checked_at')->first();
        
        if (!$latestDbHealth) {
            $this->warn("  Tidak ada data kesehatan database terbaru untuk {$project->name}");
            return;
        }
        
        // Ambil semua alert database yang belum resolved
        $unresolvedAlerts = Alert::where('project_id', $project->id)
            ->whereIn('type', ['db_down', 'slow_response'])
            ->where('is_resolved', false)
            ->get();
            
        foreach ($unresolvedAlerts as $alert) {
            $resolved = false;
            
            switch ($alert->type) {
                case 'db_down':
                    if ($latestDbHealth->is_connected) {
                        $resolved = true;
                        $this->info("  ✓ Database {$project->name} kembali online. Resolving alert.");
                    }
                    break;
                    
                case 'slow_response':
                    if (!$latestDbHealth->response_time || $latestDbHealth->response_time <= 5000) {
                        $resolved = true;
                        $this->info("  ✓ Waktu respons database {$project->name} kembali normal ({$latestDbHealth->response_time}ms). Resolving alert.");
                    }
                    break;
            }
            
            // Resolve alert jika kondisi sudah normal
            if ($resolved) {
                $alert->resolve();
            }
        }
    }

    /**
     * Periksa dan resolve alert aplikasi jika kondisi sudah normal.
     *
     * @param Project $project
     * @return void
     */
    private function checkAndResolveApplicationAlerts(Project $project): void
    {
        $config = $project->monitoring_config ?? [];
        
        // Ambil data kesehatan aplikasi terbaru
        $latestAppHealth = $project->applicationHealths()->latest('checked_at')->first();

        if (!$latestAppHealth) {
            $this->warn("  Tidak ada data kesehatan aplikasi terbaru untuk {$project->name}");
            return;
        }

        // Ambil semua alert aplikasi yang belum resolved
        $unresolvedAlerts = Alert::where('project_id', $project->id)
            ->whereIn('type', ['app_down', 'http_error', 'slow_app_response', 'php_fpm_down', 'redis_down'])
            ->where('is_resolved', false)
            ->get();
        
        foreach ($unresolvedAlerts as $alert) {
            $resolved = false;

            switch ($alert->type) {
                case 'app_down':
                    if ($latestAppHealth->is_web_accessible) {
                        $resolved = true;
                        $this->info("  ✓ Aplikasi {$project->name} kembali online. Resolving alert.");
                    }
                    break;
                
                case 'http_error':
                    if ($latestAppHealth->http_status_code < 400) {
                        $resolved = true;
                        $this->info("  ✓ HTTP status code untuk {$project->name} kembali normal ({$latestAppHealth->http_status_code}). Resolving alert.");
                    }
                    break;
                
                case 'slow_app_response':
                    $threshold = $config['app_response_time_threshold'] ?? 5000;
                    if (($latestAppHealth->response_time_ms ?? 0) <= $threshold) {
                        $resolved = true;
                        $this->info("  ✓ Latensi aplikasi {$project->name} kembali normal ({$latestAppHealth->response_time_ms}ms). Resolving alert.");
                    }
                    break;

                case 'php_fpm_down':
                    if (isset($latestAppHealth->services_status['php_fpm']['status']) && $latestAppHealth->services_status['php_fpm']['status'] === 'active') {
                        $resolved = true;
                        $this->info("  ✓ Layanan PHP-FPM untuk {$project->name} kembali aktif. Resolving alert.");
                    }
                    break;

                case 'redis_down':
                    if (isset($latestAppHealth->services_status['redis']['status']) && $latestAppHealth->services_status['redis']['status'] === 'active') {
                        $resolved = true;
                        $this->info("  ✓ Layanan Redis untuk {$project->name} kembali aktif. Resolving alert.");
                    }
                    break;
            }
            
            // Resolve alert jika kondisi sudah normal
            if ($resolved) {
                $alert->resolve();
            }
        }
    }
}