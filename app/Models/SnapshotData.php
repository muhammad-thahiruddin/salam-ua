<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SnapshotData extends Model
{
    use LogsActivity;

    protected $table = 'snapshot_data';

    protected $fillable = [
        'prodi_id',
        'tahun_ts',
        'nama_snapshot',
        'status',
        'metrik_json',
        'catatan',
        'dibuat_oleh',
        'dibekukan_pada',
    ];

    protected function casts(): array
    {
        return [
            'metrik_json' => 'array',
            'dibekukan_pada' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['prodi_id', 'tahun_ts', 'nama_snapshot', 'status', 'dibekukan_pada'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function isBeku(): bool
    {
        return $this->status === 'beku';
    }
}
