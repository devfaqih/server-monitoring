<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\ServerMetric;
use App\Models\Alert;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        // Project 1: Web Server Production
        $project1 = Project::create([
            'name' => 'Web Server Production',
            'description' => 'Main production web server hosting company website',
            'server_ip' => '192.168.1.100',
            'ssh_port' => 22,
            'ssh_username' => 'admin',
            'ssh_password' => 'encrypted_password',
            'database_host' => '192.168.1.101',
            'database_port' => 5432,
            'database_name' => 'production_db',
            'database_username' => 'db_user',
            'database_password' => 'encrypted_db_password',
            'status' => 'active',
            'monitoring_config' => [
                'check_interval' => 60, // seconds
                'cpu_threshold' => 80,
                'memory_threshold' => 85,
                'disk_threshold' => 90,
                'response_time_threshold' => 5000, // ms
            ],
        ]);

        // Project 2: API Server
        $project2 = Project::create([
            'name' => 'API Server',
            'description' => 'REST API server for mobile applications',
            'server_ip' => '192.168.1.102',
            'ssh_port' => 22,
            'ssh_username' => 'apiuser',
            'database_host' => '192.168.1.103',
            'database_port' => 3306,
            'database_name' => 'api_db',
            'database_username' => 'api_db_user',
            'status' => 'active',
            'monitoring_config' => [
                'check_interval' => 30,
                'cpu_threshold' => 75,
                'memory_threshold' => 80,
                'disk_threshold' => 85,
                'response_time_threshold' => 3000,
            ],
        ]);

        // Project 3: Development Server
        $project3 = Project::create([
            'name' => 'Development Server',
            'description' => 'Development and testing environment',
            'server_ip' => '192.168.1.104',
            'ssh_port' => 2222,
            'ssh_username' => 'developer',
            'status' => 'maintenance',
            'monitoring_config' => [
                'check_interval' => 300,
                'cpu_threshold' => 90,
                'memory_threshold' => 90,
                'disk_threshold' => 95,
                'response_time_threshold' => 10000,
            ],
        ]);

        // Sample Server Metrics
        $this->createSampleMetrics($project1);
        $this->createSampleMetrics($project2);
        $this->createSampleAlerts($project1);
    }

    private function createSampleMetrics(Project $project): void
    {
        // Current metrics
        ServerMetric::create([
            'project_id' => $project->id,
            'is_online' => true,
            'cpu_usage' => 45.5,
            'memory_usage' => 3.2, // GB
            'memory_total' => 8.0, // GB
            'disk_usage' => 120.5, // GB
            'disk_total' => 500.0, // GB
            'network_traffic' => [
                'rx_bytes' => 1024000,
                'tx_bytes' => 2048000,
                'rx_packets' => 1500,
                'tx_packets' => 1200,
            ],
            'load_average' => 1.25,
            'uptime' => 2592000, // 30 days in seconds
            'process_count' => 156,
            'top_processes' => [
                ['name' => 'nginx', 'cpu' => 15.2, 'memory' => 2.1],
                ['name' => 'php-fpm', 'cpu' => 12.8, 'memory' => 8.5],
                ['name' => 'mysql', 'cpu' => 8.3, 'memory' => 12.3],
                ['name' => 'redis', 'cpu' => 3.1, 'memory' => 1.8],
            ],
            'response_time' => 245.67,
            'checked_at' => now(),
        ]);

        // Historical metrics (last 24 hours)
        for ($i = 1; $i <= 24; $i++) {
            ServerMetric::create([
                'project_id' => $project->id,
                'is_online' => rand(0, 100) > 5, // 95% uptime
                'cpu_usage' => rand(20, 80) + (rand(0, 100) / 100),
                'memory_usage' => rand(2, 6) + (rand(0, 100) / 100),
                'memory_total' => 8.0,
                'disk_usage' => 120 + rand(0, 10),
                'disk_total' => 500.0,
                'load_average' => rand(50, 200) / 100,
                'uptime' => 2592000 - ($i * 3600),
                'process_count' => rand(140, 180),
                'response_time' => rand(100, 1000) + (rand(0, 100) / 100),
                'checked_at' => now()->subHours($i),
            ]);
        }
    }

    private function createSampleAlerts(Project $project): void
    {
        // Critical alert
        Alert::create([
            'project_id' => $project->id,
            'type' => 'high_cpu',
            'severity' => 'critical',
            'title' => 'High CPU Usage Detected',
            'message' => 'CPU usage has exceeded 90% for more than 5 minutes',
            'metadata' => [
                'cpu_usage' => 92.5,
                'threshold' => 80,
                'duration' => 300, // seconds
            ],
            'is_resolved' => false,
        ]);

        // Resolved alert
        Alert::create([
            'project_id' => $project->id,
            'type' => 'slow_response',
            'severity' => 'medium',
            'title' => 'Slow Response Time',
            'message' => 'Average response time exceeded threshold',
            'metadata' => [
                'response_time' => 6500,
                'threshold' => 5000,
            ],
            'is_resolved' => true,
            'resolved_at' => now()->subHours(2),
            'created_at' => now()->subHours(3),
        ]);
    }
}