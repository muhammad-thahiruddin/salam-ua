<?php

namespace App\Models;

use App\Enums\SumberData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class KeuanganProdi extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'keuangan_prodi';

    protected $fillable = [
        'prodi_id',
        'tahun',
        'dana_operasional_pendidikan',
        'dana_penelitian',
        'dana_pkm',
        'dana_investasi_sdm',
        'dana_investasi_sarpras',
        'sumber_data',
    ];

    protected function casts(): array
    {
        return [
            'sumber_data' => SumberData::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['prodi_id', 'tahun', 'dana_operasional_pendidikan', 'dana_penelitian', 'dana_pkm'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }
}
