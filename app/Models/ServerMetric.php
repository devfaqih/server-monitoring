<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'is_online',
        'cpu_usage',
        'memory_usage',
        'memory_total',
        'disk_usage',
        'disk_total',
        'network_traffic',
        'load_average',
        'uptime',
        'process_count',
        'top_processes',
        'response_time',
        'checked_at',
    ];

    protected $casts = [
        'is_online' => 'boolean',
        'cpu_usage' => 'float',
        'memory_usage' => 'float',
        'memory_total' => 'float',
        'disk_usage' => 'float',
        'disk_total' => 'float',
        'load_average' => 'float',
        'response_time' => 'float',
        'uptime' => 'integer',
        'process_count' => 'integer',
        'network_traffic' => 'array',
        'top_processes' => 'array',
        'checked_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function getMemoryUsagePercentageAttribute(): float
    {
        if (!$this->memory_total || $this->memory_total == 0) {
            return 0;
        }
        return round(($this->memory_usage / $this->memory_total) * 100, 2);
    }

    public function getDiskUsagePercentageAttribute(): float
    {
        if (!$this->disk_total || $this->disk_total == 0) {
            return 0;
        }
        return round(($this->disk_usage / $this->disk_total) * 100, 2);
    }

    public function getUptimeFormattedAttribute(): string
    {
        if (!$this->uptime) return 'Unknown';
        
        $days = floor($this->uptime / 86400);
        $hours = floor(($this->uptime % 86400) / 3600);
        $minutes = floor(($this->uptime % 3600) / 60);
        
        return "{$days}d {$hours}h {$minutes}m";
    }
}