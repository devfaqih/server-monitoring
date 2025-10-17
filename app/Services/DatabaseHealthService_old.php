<?php

namespace App\Services;

use App\Models\Project;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDO;

class DatabaseHealthService
{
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
            'table_sizes' => []
        ];

        if (!$project->database_host) {
            return $health;
        }

        try {
            $startTime = microtime(true);
            
            // Create PDO connection
            $dsn = "pgsql:host={$project->database_host};port={$project->database_port};dbname={$project->database_name}";
            $pdo = new PDO($dsn, $project->database_username, $project->database_password, [
                PDO::ATTR_TIMEOUT => 5,
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            
            $health['is_connected'] = true;
            $health['response_time'] = round((microtime(true) - $startTime) * 1000, 2);
            
            // Get PostgreSQL version
            $stmt = $pdo->query('SELECT version()');
            $version = $stmt->fetchColumn();
            $health['version'] = $version;
            
            // Active connections
            $stmt = $pdo->query("SELECT count(*) FROM pg_stat_activity WHERE state = 'active'");
            $health['active_connections'] = (int) $stmt->fetchColumn();
            
            // Max connections
            $stmt = $pdo->query('SHOW max_connections');
            $health['max_connections'] = (int) $stmt->fetchColumn();
            
            // Database size
            $stmt = $pdo->prepare('SELECT pg_size_pretty(pg_database_size(?))');
            $stmt->execute([$project->database_name]);
            $health['database_size'] = $stmt->fetchColumn();
            
            // Cache hit ratio (if pg_stat_statements is available)
            try {
                $stmt = $pdo->query(
                    "SELECT round(blks_hit*100.0/(blks_hit+blks_read), 2) as cache_hit_ratio 
                     FROM pg_stat_database 
                     WHERE datname = current_database()"
                );
                $health['cache_hit_ratio'] = (float) $stmt->fetchColumn();
            } catch (Exception $e) {
                // pg_stat_database might not be available
            }
            
            // Table sizes
            try {
                $stmt = $pdo->query(
                    "SELECT schemaname, tablename, pg_size_pretty(pg_total_relation_size(schemaname||'.'||tablename)) as size
                     FROM pg_tables 
                     WHERE schemaname = 'public'
                     ORDER BY pg_total_relation_size(schemaname||'.'||tablename) DESC 
                     LIMIT 10"
                );
                $health['table_sizes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                // Table size query might fail
            }
            
            // Slow queries (if pg_stat_statements is available)
            try {
                $stmt = $pdo->query(
                    "SELECT query, mean_exec_time, calls 
                     FROM pg_stat_statements 
                     WHERE mean_exec_time > 1000 
                     ORDER BY mean_exec_time DESC 
                     LIMIT 5"
                );
                $health['slow_queries'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                // pg_stat_statements might not be enabled
            }
            
        } catch (Exception $e) {
            Log::error('Database health check failed for project ' . $project->name . ': ' . $e->getMessage());
            $health['is_connected'] = false;
        }

        return $health;
    }
}