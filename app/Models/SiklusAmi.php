<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SiklusAmi extends Model
{
    use LogsActivity;

    protected $table = 'siklus_ami';

    protected $fillable = [
        'kode',
        'nama',
        'tahun_ts',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'nomor_surat_edaran',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['kode', 'nama', 'tahun_ts', 'status', 'tanggal_mulai', 'tanggal_selesai'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function sesiPenilaian(): HasMany
    {
        return $this->hasMany(SesiPenilaian::class, 'siklus_ami_id');
    }
}
