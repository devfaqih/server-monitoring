<?php

namespace App\Services;

use App\Models\Project;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;
use PDO;

class DatabaseHealthService
{
    // Maksimum percobaan koneksi jika gagal.
    const MAX_RETRIES = 3;
    // Jeda waktu antara setiap percobaan (dalam detik).
    const RETRY_DELAY = 5;

    /**
     * Memeriksa kesehatan database dan mengumpulkan metrik performa.
     *
     * @param Project $project
     * @return array
     */
    public function checkHealth(Project $project): array
    {
        $health = [
            'is_connected' => false,
            'response_time' => null,
            'active_connections' => null,
            'max_connections' => null,
            'database_size' => null,
            'slow_queries' => [],
            'version' => null,
            'cache_hit_ratio' => null,
            'table_sizes' => [],
            'error_message' => null
        ];

        if (!$project->database_host) {
            return $health;
        }

        $pdo = null;
        $decryptedPassword = null;
        
        // Mulai mekanisme retry
        for ($i = 0; $i < self::MAX_RETRIES; $i++) {
            
            // Perbaikan: Hentikan proses jika password tidak bisa didekripsi.
            if ($project->database_password) {
                try {
                    $decryptedPassword = Crypt::decrypt($project->database_password);
                } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
                    $health['error_message'] = 'Gagal mendekripsi password database: ' . $e->getMessage();
                    Log::error("Gagal mendekripsi password database untuk proyek '{$project->name}'. Error: " . $e->getMessage());
                    return $health; // Keluar dari fungsi karena tidak mungkin terhubung.
                }
            }

            try {
                $startTime = microtime(true);
                
                Log::debug("Decrypted password for {$project->name}: " . ($decryptedPassword ? '****' : 'null'));
                $dsn = "pgsql:host={$project->database_host};port={$project->database_port};dbname={$project->database_name};connect_timeout=15";
                
                $pdo = new PDO($dsn, $project->database_username, $decryptedPassword, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                ]);
                
                // Koneksi berhasil, keluar dari loop retry.
                $health['is_connected'] = true;
                $health['response_time'] = round((microtime(true) - $startTime) * 1000, 2);
                
                // Ambil metrik setelah koneksi berhasil
                $stmt = $pdo->query('SELECT version()');
                $health['version'] = $stmt->fetchColumn();
                
                $stmt = $pdo->query("SELECT count(*) FROM pg_stat_activity WHERE datname = current_database()");
                $health['active_connections'] = (int) $stmt->fetchColumn();
                
                $stmt = $pdo->query('SHOW max_connections');
                $health['max_connections'] = (int) $stmt->fetchColumn();
                
                $stmt = $pdo->prepare('SELECT pg_size_pretty(pg_database_size(?))');
                $stmt->execute([$project->database_name]);
                $health['database_size'] = $stmt->fetchColumn();
                
                try {
                    $stmt = $pdo->query(
                        "SELECT round(blks_hit*100.0/(blks_hit+blks_read), 2) as cache_hit_ratio 
                        FROM pg_stat_database 
                        WHERE datname = current_database()"
                    );
                    $health['cache_hit_ratio'] = (float) $stmt->fetchColumn();
                } catch (Exception $e) {}
                
                try {
                    $stmt = $pdo->query(
                        "SELECT schemaname, tablename, pg_size_pretty(pg_total_relation_size(schemaname||'.'||tablename)) as size
                        FROM pg_tables 
                        WHERE schemaname = 'public'
                        ORDER BY pg_total_relation_size(schemaname||'.'||tablename) DESC 
                        LIMIT 10"
                    );
                    $health['table_sizes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (Exception $e) {}
                
                try {
                    $stmt = $pdo->query(
                        "SELECT query, mean_exec_time, calls 
                        FROM pg_stat_statements 
                        WHERE mean_exec_time > 1000 
                        ORDER BY mean_exec_time DESC 
                        LIMIT 5"
                    );
                    $health['slow_queries'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (Exception $e) {}

                // Jika semua berhasil, keluar dari loop
                break;

            } catch (Exception $e) {
                // Log kegagalan percobaan
                Log::error("Percobaan koneksi #".($i+1)." gagal untuk proyek '{$project->name}': " . $e->getMessage());
                $health['error_message'] = $e->getMessage();

                // Jika ini percobaan terakhir, lempar kembali exception
                if ($i == self::MAX_RETRIES - 1) {
                    throw $e;
                }
                
                // Beri jeda sebelum mencoba lagi
                sleep(self::RETRY_DELAY);
            } finally {
                // Tutup koneksi secara eksplisit setelah setiap percobaan
                if ($pdo) {
                    $pdo = null;
                }
            }
        }

        return $health;
    }
}
