<?php

namespace App\Services;

use App\Models\Project;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;
use phpseclib3\Net\SSH2;
use phpseclib3\Crypt\PublicKeyLoader;

class SSHService
{
    private $ssh;
    private $project;

    public function connect(Project $project): bool
    {
        $this->project = $project;
        
        try {
            $this->ssh = new SSH2($project->server_ip, $project->ssh_port);
            
            if ($project->ssh_private_key) {
                // Jika ssh_password dienkripsi, dekripsi terlebih dahulu
                try { 
                    $password = $project->ssh_password ? Crypt::decrypt($project->ssh_password) : ''; 
                } catch (\Exception $e) { 
                    // Jika gagal mendekripsi, gunakan password asli (mungkin belum dienkripsi atau masih menggunakan hash) 
                    $password = $project->ssh_password; 
                    Log::warning('Failed to decrypt SSH password for project ' . $project->name); 
                }
                $key = PublicKeyLoader::load($project->ssh_private_key, $password);
                $login = $this->ssh->login($project->ssh_username, $key);
            } else {
                // Jika ssh_password dienkripsi, dekripsi terlebih dahulu
                try { 
                    $password = $project->ssh_password ? Crypt::decrypt($project->ssh_password) : ''; 
                } catch (\Exception $e) { 
                    // Jika gagal mendekripsi, gunakan password asli (mungkin belum dienkripsi atau masih menggunakan hash) 
                    $password = $project->ssh_password; 
                    Log::warning('Failed to decrypt SSH password for project ' . $project->name); 
                }
                $login = $this->ssh->login($project->ssh_username, $password);
            }

            if (!$login) {
                throw new Exception('SSH authentication failed');
            }

            return true;
        } catch (Exception $e) {
            Log::error('SSH connection failed for project ' . $project->name . ': ' . $e->getMessage());
            return false;
        }
    }

    public function executeCommand(string $command): ?string
    {
        if (!$this->ssh) {
            return null;
        }

        try {
            $output = $this->ssh->exec($command);
            return trim($output);
        } catch (Exception $e) {
            Log::error('SSH command execution failed: ' . $e->getMessage());
            return null;
        }
    }

    public function getSystemMetrics(): array
    {
        $metrics = [];

        // CPU Usage
        $cpuCommand = "grep 'cpu ' /proc/stat | awk '{usage=($2+$4)*100/($2+$3+$4+$5)} END {print usage}'";
        $metrics['cpu_usage'] = (float) $this->executeCommand($cpuCommand);

        // Memory Usage
        $memCommand = "free -m | awk 'NR==2{printf \"%.2f %.2f\", $3,$2}'";
        $memOutput = $this->executeCommand($memCommand);
        if ($memOutput) {
            [$used, $total] = explode(' ', $memOutput);
            $metrics['memory_usage'] = (float) $used;
            $metrics['memory_total'] = (float) $total;
        }

        // Disk Usage (root partition)
        $diskCommand = "df -BM / | awk 'NR==2 {gsub(/M/, \"\", $3); gsub(/M/, \"\", $2); print $3\" \"$2}'";
        $diskOutput = $this->executeCommand($diskCommand);
        if ($diskOutput) {
            [$used, $total] = explode(' ', $diskOutput);
            $metrics['disk_usage'] = (float) $used;
            $metrics['disk_total'] = (float) $total;
        }

        // Load Average
        $loadCommand = "uptime | awk -F'load average:' '{print $2}' | awk '{print $1}' | sed 's/,//'";
        $metrics['load_average'] = (float) $this->executeCommand($loadCommand);

        // Uptime in seconds
        $uptimeCommand = "cat /proc/uptime | awk '{print int($1)}'";
        $metrics['uptime'] = (int) $this->executeCommand($uptimeCommand);

        // Process count
        $processCommand = "ps aux | wc -l";
        $metrics['process_count'] = (int) $this->executeCommand($processCommand) - 1;

        // Top processes by CPU
        $topProcessesCommand = "ps aux --sort=-%cpu | head -6 | tail -5 | awk '{print $11\" \"$3}' | sed 's/\\[//g' | sed 's/\\]//g'";
        $topProcessesOutput = $this->executeCommand($topProcessesCommand);
        if ($topProcessesOutput) {
            $processes = [];
            foreach (explode("\n", $topProcessesOutput) as $line) {
                if (trim($line)) {
                    $parts = explode(' ', trim($line));
                    if (count($parts) >= 2) {
                        $cpu = array_pop($parts);
                        $name = implode(' ', $parts);
                        $processes[] = ['name' => $name, 'cpu' => (float) $cpu];
                    }
                }
            }
            $metrics['top_processes'] = $processes;
        }

        // Network Traffic
        $networkCommand = "cat /proc/net/dev | grep -E '(eth0|ens|enp)' | head -1 | awk '{print $2\" \"$10}'";
        $networkOutput = $this->executeCommand($networkCommand);
        if ($networkOutput) {
            [$rx, $tx] = explode(' ', $networkOutput);
            $metrics['network_traffic'] = [
                'rx_bytes' => (int) $rx,
                'tx_bytes' => (int) $tx,
                'rx_mb' => round((int) $rx / 1024 / 1024, 2),
                'tx_mb' => round((int) $tx / 1024 / 1024, 2)
            ];
        }

        return $metrics;
    }

    public function testConnection(Project $project): array
    {
        $startTime = microtime(true);
        // Perbaikan: Teruskan objek $project ke method connect()
        $isConnected = $this->connect($project); 
        $responseTime = round((microtime(true) - $startTime) * 1000, 2);
        
        return [
            'is_online' => $isConnected,
            'response_time' => $responseTime
        ];
    }

    public function disconnect(): void
    {
        if ($this->ssh) {
            $this->ssh->disconnect();
            $this->ssh = null;
        }
    }
}
