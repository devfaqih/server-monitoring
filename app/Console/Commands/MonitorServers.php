<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Models\ServerMetric;
use App\Models\DatabaseHealth;
use App\Models\ApplicationHealth; // Import model baru
use App\Models\Alert;
use App\Services\SSHService;
use App\Services\DatabaseHealthService;
use App\Services\ApplicationHealthService;
use Illuminate\Console\Command;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;

class MonitorServers extends Command
{
    /**
     * Nama dan signature dari console command.
     *
     * @var string
     */
    protected $signature = 'monitor:servers {--project=* : Specific project IDs to monitor}';

    /**
     * Deskripsi console command.
     *
     * @var string
     */
    protected $description = 'Monitor all active servers and collect metrics';
    
    protected $sshService;
    protected $dbHealthService;
    protected $appHealthService;

    /**
     * Buat instance command baru.
     *
     * @param SSHService $sshService
     * @param DatabaseHealthService $dbHealthService
     * @param ApplicationHealthService $appHealthService
     */
    public function __construct(
        SSHService $sshService, 
        DatabaseHealthService $dbHealthService,
        ApplicationHealthService $appHealthService
    ) {
        parent::__construct();
        $this->sshService = $sshService;
        $this->dbHealthService = $dbHealthService;
        $this->appHealthService = $appHealthService;
    }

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
            $this->info('Tidak ada proyek aktif yang ditemukan untuk dimonitor.');
            return Command::SUCCESS;
        }

        $this->info("Memulai pemantauan untuk {$projects->count()} proyek...");
        
        foreach ($projects as $project) {
            $this->line("\nMemantau proyek: {$project->name}");
            
            $this->monitorProjectServer($project);
            $this->monitorProjectDatabase($project);
            $this->monitorProjectApplication($project);
        }

        $this->info("\nServer monitoring selesai.");
        return Command::SUCCESS;
    }

    /**
     * Memantau metrik server untuk proyek tertentu.
     *
     * @param Project $project
     * @return void
     */
    private function monitorProjectServer(Project $project): void
    {
        try {
            $connectionTest = $this->sshService->testConnection($project);
            
            $metrics = [
                'project_id' => $project->id,
                'is_online' => $connectionTest['is_online'],
                'response_time' => $connectionTest['response_time'],
                'checked_at' => Carbon::now()
            ];

            if ($connectionTest['is_online']) {
                $this->line("  ✓ Server online, waktu respons: {$connectionTest['response_time']}ms");
                
                if ($this->sshService->connect($project)) {
                    $systemMetrics = $this->sshService->getSystemMetrics();
                    $this->sshService->disconnect();
                    
                    if ($systemMetrics) {
                        $metrics = array_merge($metrics, $systemMetrics);
                        $this->line("  ✓ Metrik sistem dikumpulkan.");
                    } else {
                        $this->warn("  ✗ Gagal mendapatkan metrik sistem. Mungkin ada masalah dengan perintah SSH.");
                    }
                } else {
                    $this->error("  ❌ Koneksi SSH gagal. Otentikasi bermasalah.");
                }
            } else {
                $this->line("  ✗ Server offline.");
            }

            $serverMetric = ServerMetric::create($metrics);
            
            $this->checkServerAlerts($project, $serverMetric);
        } catch (Exception $e) {
            $this->error("  ❌ Error pemantauan server {$project->name}: " . $e->getMessage());
            Log::error("Pemantauan server error untuk proyek {$project->name}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Memantau kesehatan database untuk proyek tertentu.
     *
     * @param Project $project
     * @return void
     */
    private function monitorProjectDatabase(Project $project): void
    {
        if (!$project->database_host) {
            return;
        }
        
        try {
            $dbHealth = $this->dbHealthService->checkHealth($project);
            
            $dataToSave = [
                'project_id' => $project->id,
                'is_connected' => $dbHealth['is_connected'],
                'response_time' => $dbHealth['response_time'],
                'active_connections' => $dbHealth['active_connections'] ?? null,
                'max_connections' => $dbHealth['max_connections'] ?? null,
                'database_size' => $dbHealth['database_size'] ?? null,
                'slow_queries' => $dbHealth['slow_queries'] ?? [],
                'version' => $dbHealth['version'] ?? null,
                'cache_hit_ratio' => $dbHealth['cache_hit_ratio'] ?? null,
                'table_sizes' => $dbHealth['table_sizes'] ?? [],
                'checked_at' => now(),
            ];
            
            if ($dataToSave['is_connected']) {
                $this->line("  ✓ Kesehatan database diperiksa.");
            } else {
                $this->line("  ✗ Koneksi database gagal.");
            }

            $dbHealthRecord = DatabaseHealth::create($dataToSave);
            
            $this->checkDatabaseAlerts($project, $dbHealthRecord);
        } catch (Exception $e) {
            $this->error("  ❌ Error pemantauan database {$project->name}: " . $e->getMessage());
            Log::error("Pemantauan database error untuk proyek {$project->name}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Memantau kesehatan aplikasi web untuk proyek tertentu.
     *
     * @param Project $project
     * @return void
     */
    private function monitorProjectApplication(Project $project): void
    {
        if (!$project->web_url) {
            return;
        }

        try {
            $appHealth = $this->appHealthService->checkHealth($project);
            
            // Menggabungkan array errors menjadi satu string untuk disimpan
            $errorMessage = implode(" | ", $appHealth['errors'] ?? []);
            
            // Simpan metrik ke tabel 'application_healths'
            $appHealthRecord = ApplicationHealth::create([
                'project_id' => $project->id,
                'is_web_accessible' => $appHealth['is_web_accessible'],
                'http_status_code' => $appHealth['http_status_code'] ?? null,
                'response_time_ms' => $appHealth['response_time_ms'] ?? null,
                'web_server_running' => $appHealth['services_status']['web_server']['status'] === 'active',
                'web_server_type' => $appHealth['web_server_type'],
                'services_status' => json_encode($appHealth['services_status']),
                'error_message' => $errorMessage,
                'checked_at' => now(),
            ]);

            if ($appHealthRecord->is_web_accessible) {
                $this->line("   ✓ Kesehatan aplikasi web diperiksa. Waktu respons: {$appHealthRecord->response_time_ms}ms");
            } else {
                $this->line("   ✗ Aplikasi web tidak dapat diakses.");
            }

            $this->checkApplicationAlerts($project, $appHealthRecord);
        } catch (Exception $e) {
            $this->error("   ❌ Error pemantauan aplikasi {$project->name}: " . $e->getMessage());
            Log::error("Pemantauan aplikasi error untuk proyek {$project->name}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Periksa dan buat notifikasi server berdasarkan metrik.
     *
     * @param Project $project
     * @param ServerMetric $metric
     * @return void
     */
    private function checkServerAlerts(Project $project, ServerMetric $metric): void
    {
        $config = $project->monitoring_config ?? [];
        
        // Server down alert
        if (!$metric->is_online) {
            $this->createAlert($project, 'server_down', 'critical', 
                'Server Offline', 
                "Server {$project->name} tidak merespons."
            );
        }
        
        // High CPU alert
        if (($metric->cpu_usage ?? 0) > ($config['cpu_threshold'] ?? 80)) {
            $this->createAlert($project, 'high_cpu', 'high',
                'Penggunaan CPU Tinggi',
                "Penggunaan CPU adalah {$metric->cpu_usage}% pada {$project->name}."
            );
        }
        
        // High memory alert (menggunakan konfigurasi proyek)
        if ($metric->memory_usage_percentage > ($config['memory_threshold'] ?? 85)) {
            $this->createAlert($project, 'high_memory', 'high',
                'Penggunaan Memori Tinggi',
                "Penggunaan memori adalah {$metric->memory_usage_percentage}% pada {$project->name}."
            );
        }
        
        // High disk alert (menggunakan konfigurasi proyek)
        if ($metric->disk_usage_percentage > ($config['disk_threshold'] ?? 90)) {
            $this->createAlert($project, 'high_disk', 'critical',
                'Penggunaan Disk Tinggi',
                "Penggunaan disk adalah {$metric->disk_usage_percentage}% pada {$project->name}."
            );
        }
    }
    
    /**
     * Periksa dan buat notifikasi database berdasarkan metrik.
     *
     * @param Project $project
     * @param DatabaseHealth $dbHealth
     * @return void
     */
    private function checkDatabaseAlerts(Project $project, DatabaseHealth $dbHealth): void
    {
        if (!$dbHealth->is_connected) {
            $this->createAlert($project, 'db_down', 'critical',
                'Database Offline',
                "Koneksi database gagal untuk {$project->name}."
            );
        }
        
        if ($dbHealth->response_time && $dbHealth->response_time > ($project->monitoring_config['db_response_time_threshold'] ?? 5000)) {
            $this->createAlert($project, 'slow_response', 'medium',
                'Respons Database Lambat',
                "Waktu respons database adalah {$dbHealth->response_time}ms untuk {$project->name}."
            );
        }
    }

    /**
     * Metode baru untuk memeriksa notifikasi aplikasi web.
     *
     * @param Project $project
     * @param ApplicationHealth $appHealth
     * @return void
     */
    private function checkApplicationAlerts(Project $project, ApplicationHealth $appHealth): void
    {
        $config = $project->monitoring_config ?? [];
        
        // Notifikasi jika aplikasi offline
        if (!$appHealth->is_web_accessible) {
            $this->createAlert($project, 'app_down', 'critical',
                'Aplikasi Offline',
                "Aplikasi web di {$project->web_url} tidak dapat diakses."
            );
        }

        // Notifikasi untuk kode status error (4xx atau 5xx)
        if ($appHealth->http_status_code >= 400) {
            $this->createAlert($project, 'http_error', 'high',
                'HTTP Error',
                "Aplikasi web di {$project->web_url} mengembalikan kode status {$appHealth->http_status_code}."
            );
        }

        // Notifikasi jika waktu respons lambat
        if ($appHealth->response_time_ms && $appHealth->response_time_ms > ($config['app_response_time_threshold'] ?? 5000)) {
            $this->createAlert($project, 'slow_app_response', 'medium',
                'Respons Aplikasi Lambat',
                "Waktu respons aplikasi web adalah {$appHealth->response_time_ms}ms untuk {$project->web_url}."
            );
        }

        // Notifikasi jika PHP-FPM tidak berjalan
        if (isset($appHealth->services_status['php_fpm']['status']) && $appHealth->services_status['php_fpm']['status'] !== 'active') {
             $this->createAlert($project, 'php_fpm_down', 'critical',
                'PHP-FPM Offline',
                "Layanan PHP-FPM tidak aktif pada server {$project->name}."
            );
        }
        
        // Notifikasi jika Redis tidak berjalan
        if (isset($appHealth->services_status['redis']['status']) && $appHealth->services_status['redis']['status'] !== 'active') {
             $this->createAlert($project, 'redis_down', 'critical',
                'Redis Offline',
                "Layanan Redis tidak aktif pada server {$project->name}."
            );
        } 
    }
    
    /**
     * Membuat notifikasi jika belum ada notifikasi serupa baru-baru ini.
     *
     * @param Project $project
     * @param string $type
     * @param string $severity
     * @param string $title
     * @param string $message
     * @return void
     */
    private function createAlert(Project $project, string $type, string $severity, string $title, string $message): void
    {
        $existingAlert = Alert::where('project_id', $project->id)
            ->where('type', $type)
            ->where('is_resolved', false)
            ->where('created_at', '>', Carbon::now()->subMinutes(30))
            ->first();
            
        if (!$existingAlert) {

            $metadata = ['timestamp' => Carbon::now()->toISOString()];
            
            // Ambil data tambahan berdasarkan tipe alert
            switch ($type) {
                case 'app_down':
                case 'http_error':
                case 'slow_app_response':
                case 'php_fpm_down':
                case 'redis_down':
                    $latestAppHealth = $project->applicationHealths()->latest('checked_at')->first();
                    if ($latestAppHealth) {
                        $metadata['services_status'] = $latestAppHealth->services_status;
                    }
                    break;
                case 'db_down':
                case 'slow_response':
                    $latestDbHealth = $project->databaseHealth()->latest('checked_at')->first();
                    if ($latestDbHealth) {
                        $metadata['slow_queries'] = $latestDbHealth->slow_queries;
                    }
                    break;
                case 'server_down':
                case 'high_cpu':
                case 'high_memory':
                case 'high_disk':
                    $latestServerMetric = $project->serverMetrics()->latest('checked_at')->first();
                    if ($latestServerMetric) {
                        $metadata['top_processes'] = $latestServerMetric->top_processes;
                        $metadata['response_time'] = $latestServerMetric->response_time;
                    }
                    break;
            }

            Alert::create([
                'project_id' => $project->id,
                'type' => $type,
                'severity' => $severity,
                'title' => $title,
                'message' => $message,
                'metadata' => $metadata
            ]);
        }
    }
}
