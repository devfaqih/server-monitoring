<?php

namespace App\Services;

use App\Models\Project;
use Exception;
use Illuminate\Support\Facades\Http;

class ApplicationHealthService
{
    /**
     * Memeriksa kesehatan aplikasi web proyek.
     *
     * @param Project $project
     * @return array
     */
    public function checkHealth(Project $project): array
    {
        $webUrl = $project->web_url;

        // Inisialisasi status default
        $health = [
            'is_web_accessible' => false,
            'http_status_code' => 0,
            'response_time_ms' => null,
            'web_server_type' => 'Unknown',
            'services_status' => [],
            'errors' => []
        ];

        try {
            // Menggunakan Guzzle (melalui Facade Http) untuk pengecekan HTTP.
            // Timeout 10 detik dan nonaktifkan verifikasi SSL untuk sertifikat self-signed.
            $startTime = microtime(true);
            $response = Http::withoutVerifying()->timeout(10)->get($webUrl);
            $responseTime = round((microtime(true) - $startTime) * 1000, 2);

            $health['is_web_accessible'] = $response->successful();
            $health['http_status_code'] = $response->status();
            $health['response_time_ms'] = $responseTime;
            $health['web_server_type'] = $this->getWebServerType($response);
            $health['services_status']['web_server'] = ['status' => 'active', 'details' => 'Web server is running and responding.'];
            
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $health['errors'][] = "Connection failed: " . $e->getMessage();
        } catch (Exception $e) {
            $health['errors'][] = "Unexpected error: " . $e->getMessage();
        }

        // Panggil metode untuk memeriksa service tambahan setelah pengecekan web utama
        $this->checkAllServiceStatus($project, $health);

        return $health;
    }

    /**
     * Mengidentifikasi jenis web server dari header respons.
     *
     * @param \Illuminate\Http\Client\Response $response
     * @return string
     */
    private function getWebServerType($response): string
    {
        $serverHeader = $response->header('Server');
        if ($serverHeader) {
            if (strpos($serverHeader, 'nginx') !== false) {
                return 'Nginx';
            }
            if (strpos($serverHeader, 'Apache') !== false) {
                return 'Apache';
            }
            if (strpos($serverHeader, 'IIS') !== false) {
                return 'IIS';
            }
            if (strpos($serverHeader, 'Microsoft-HTTPAPI') !== false) {
                return 'IIS/Apache';
            }
        }
        return 'Unknown';
    }

    /**
     * Cek status service lainnya seperti PHP-FPM, Redis, dll.
     *
     * @param Project $project
     * @param array $health
     * @return void
     */
    private function checkAllServiceStatus(Project $project, array &$health): void
    {
        // Pengecekan status PHP-FPM
        $phpFpmStatus = 'unknown';
        $phpFpmDetails = 'Service is not configured for this project or could not be checked.';
        try {
            // Cek langsung koneksi SSH tanpa menggunakan properti model
            $sshService = new SSHService();
            if ($sshService->connect($project)) {
                // Coba periksa status menggunakan systemctl atau service
                $command = 'systemctl is-active php-fpm || service php-fpm status';
                $output = $sshService->executeCommand($command);
                $sshService->disconnect();
                if (strpos($output, 'active') !== false) {
                    $phpFpmStatus = 'active';
                    $phpFpmDetails = 'PHP-FPM is running.';
                } else {
                    $phpFpmStatus = 'inactive';
                    $phpFpmDetails = 'PHP-FPM is not running.';
                }
            } else {
                $phpFpmDetails = 'Could not connect via SSH to check PHP-FPM status.';
            }
        } catch (Exception $e) {
            $phpFpmStatus = 'error';
            $phpFpmDetails = 'Error checking PHP-FPM: ' . $e->getMessage();
        } finally {
            $health['services_status']['php_fpm'] = ['status' => $phpFpmStatus, 'details' => $phpFpmDetails];
        }

        // Pengecekan status Redis
        $redisStatus = 'unknown';
        $redisDetails = 'Service is not configured for this project or could not be checked.';
        try {
            // Cek langsung koneksi TCP ke Redis tanpa menggunakan properti model
            $redisHost = $project->redis_host ?? '127.0.0.1';
            $redisPort = $project->redis_port ?? 6379;
            
            // Menggunakan fsockopen untuk mencoba koneksi TCP ke Redis
            $fp = @fsockopen($redisHost, $redisPort, $errno, $errstr, 2);
            if ($fp) {
                $redisStatus = 'active';
                $redisDetails = 'Redis is running.';
                fclose($fp);
            } else {
                $redisStatus = 'inactive';
                $redisDetails = "Could not connect to Redis: $errstr";
            }
        } catch (Exception $e) {
            $redisStatus = 'error';
            $redisDetails = 'Error checking Redis: ' . $e->getMessage();
        } finally {
            $health['services_status']['redis'] = ['status' => $redisStatus, 'details' => $redisDetails];
        }
    }
}
