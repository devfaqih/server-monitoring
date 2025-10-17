<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'server_ip',
        'ssh_port',
        'ssh_username',
        'ssh_private_key',
        'ssh_password',
        'vpn_config',
        'database_host',
        'database_port',
        'database_name',
        'database_username',
        'database_password',
        'status',
        'monitoring_config',
    ];

    protected $casts = [
        'monitoring_config' => 'array',
        'ssh_port' => 'integer',
        'database_port' => 'integer',
    ];

    protected $hidden = [
        'ssh_private_key',
        'ssh_password',
        'database_password',
    ];

    public function serverMetrics(): HasMany
    {
        // return $this->hasMany(ServerMetric::class);
        return $this->hasMany(ServerMetric::class, 'project_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function databaseHealth(): HasMany
    {
        return $this->hasMany(DatabaseHealth::class, 'project_id');
    }

    public function applicationHealths(): HasMany
    {
        return $this->hasMany(ApplicationHealth::class, 'project_id');
    }

    public function getLatestMetric()
    {
        return $this->serverMetrics()->latest('checked_at')->first();
    }

    public function latestServerMetric(): HasOne
    {
        // Relasi ini secara efisien mengambil HANYA satu metrik terbaru
        // dari tabel `server_metrics` yang terkait dengan project ini.
        return $this->hasOne(ServerMetric::class, 'project_id')->latestOfMany();
    }

    public function isOnline(): bool
    {
        $latestMetric = $this->getLatestMetric();
        return $latestMetric ? $latestMetric->is_online : false;
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'active' => 'green',
            'inactive' => 'red',
            'maintenance' => 'yellow',
            default => 'gray'
        };
    }

    public function getLatestDatabaseHealth()
    {
        return $this->databaseHealth()->latest('checked_at')->first();
    }

    public function latestDatabaseHealth(): HasOne
    {
        // Relasi ini secara efisien mengambil HANYA satu metrik terbaru
        // dari tabel `server_metrics` yang terkait dengan project ini.
        return $this->hasOne(DatabaseHealth::class, 'project_id')->latestOfMany();
    }

    /**
     * Hitung persentase uptime berdasarkan server metrics dalam periode tertentu
     * @param int $days Jumlah hari ke belakang untuk menghitung uptime
     * @return float
     */
    public function getUptimePercentage(int $days = 7): float
    {
        // Ambil tanggal mulai berdasarkan jumlah hari
        $startDate = now()->subDays($days);
        
        // Ambil semua server metrics dalam periode tersebut
        $metrics = $this->serverMetrics()
            ->where('checked_at', '>=', $startDate)
            ->get();
        
        // Hindari pembagian dengan nol jika tidak ada metrics
        if ($metrics->isEmpty()) {
            return 0.0;
        }
        
        // Hitung jumlah metrics yang online
        $onlineMetrics = $metrics->where('is_online', true)->count();
        $totalMetrics = $metrics->count();
        
        // Hitung persentase uptime
        return ($onlineMetrics / $totalMetrics) * 100;
    }
}