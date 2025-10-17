<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class DatabaseHealth extends Model
{
    use HasFactory;
    protected $fillable = [
        'project_id',
        'is_connected',
        'response_time',
        'active_connections',
        'max_connections',
        'database_size',
        'slow_queries',
        'version',
        'cache_hit_ratio',
        'table_sizes',
        'checked_at',
    ];
     /**
     * Casts atribut.
     * Mengonversi array menjadi string JSON saat disimpan
     * dan sebaliknya saat diambil.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'slow_queries' => 'array',
        'table_sizes' => 'array',
        'checked_at' => 'datetime',
    ];
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}