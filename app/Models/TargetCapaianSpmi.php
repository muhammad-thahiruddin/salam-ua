<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class TargetCapaianSpmi extends Model
{
    use LogsActivity;

    protected $table = 'target_capaian_spmi';

    protected $fillable = [
        'standar_spmi_id',
        'prodi_id',
        'tahun',
        'indikator',
        'satuan',
        'target_nilai',
        'capaian_nilai',
        'status_monev',
        'dokumen_bukti_id',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'target_nilai' => 'decimal:2',
            'capaian_nilai' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $t): void {
            if ($t->capaian_nilai === null) {
                $t->status_monev = 'belum_dilaporkan';
            } elseif ((float) $t->capaian_nilai > (float) $t->target_nilai) {
                $t->status_monev = 'melampaui';
            } elseif ((float) $t->capaian_nilai >= (float) $t->target_nilai) {
                $t->status_monev = 'tercapai';
            } else {
                $t->status_monev = 'belum_tercapai';
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['standar_spmi_id', 'prodi_id', 'tahun', 'target_nilai', 'capaian_nilai', 'status_monev'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function standarSpmi(): BelongsTo
    {
        return $this->belongsTo(StandarSpmi::class, 'standar_spmi_id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function dokumenBukti(): BelongsTo
    {
        return $this->belongsTo(DokumenBukti::class, 'dokumen_bukti_id');
    }
}
