<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationHealth extends Model
{
    use HasFactory;

    /**
     * Nama tabel yang terkait dengan model.
     *
     * @var string
     */
    protected $table = 'application_healths';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'project_id',
        'is_web_accessible',
        'http_status_code',
        'response_time_ms',
        'web_server_running',
        'web_server_type',
        'web_server_errors',
        'services_status',
        'error_message',
        'checked_at',
    ];

    /**
     * Casts atribut.
     *
     * @var array
     */
    protected $casts = [
        'is_web_accessible' => 'boolean',
        'web_server_running' => 'boolean',
        'services_status' => 'array',
        'checked_at' => 'datetime',
    ];

    /**
     * Dapatkan proyek yang terkait dengan catatan kesehatan ini.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
