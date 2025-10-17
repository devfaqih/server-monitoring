<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alert extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'type',
        'severity',
        'title',
        'message',
        'metadata',
        'is_resolved',
        'resolved_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_resolved' => 'boolean',
        'resolved_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function getSeverityColorAttribute(): string
    {
        return match($this->severity) {
            'low' => 'blue',
            'medium' => 'yellow',
            'high' => 'orange',
            'critical' => 'red',
            default => 'gray'
        };
    }

    public function getTypeIconAttribute(): string
    {
        return match($this->type) {
            'server_down' => 'fas fa-server',
            'high_cpu' => 'fas fa-microchip',
            'high_memory' => 'fas fa-memory',
            'high_disk' => 'fas fa-hdd',
            'db_down' => 'fas fa-database',
            'slow_response' => 'fas fa-clock',
            default => 'fas fa-exclamation-triangle'
        };
    }

    public function resolve(): void
    {
        $this->update([
            'is_resolved' => true,
            'resolved_at' => now(),
        ]);
    }
}