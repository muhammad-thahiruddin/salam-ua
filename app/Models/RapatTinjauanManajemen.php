<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class RapatTinjauanManajemen extends Model
{
    use LogsActivity;

    protected $table = 'rapat_tinjauan_manajemen';

    protected $fillable = [
        'kode',
        'judul',
        'tahun',
        'tanggal_rapat',
        'pimpinan_rapat',
        'siklus_ami_id',
        'agenda',
        'ringkasan_temuan_dan_survei',
        'keputusan_peningkatan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_rapat' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['kode', 'judul', 'tahun', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function siklusAmi(): BelongsTo
    {
        return $this->belongsTo(SiklusAmi::class, 'siklus_ami_id');
    }
}
