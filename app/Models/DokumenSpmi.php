<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class DokumenSpmi extends Model
{
    use LogsActivity;

    protected $table = 'dokumen_spmi';

    protected $fillable = [
        'jenis',
        'kode',
        'judul',
        'versi',
        'nomor_sk',
        'tanggal_penetapan',
        'status',
        'path_file',
        'url_eksternal',
        'catatan_peningkatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_penetapan' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['jenis', 'kode', 'judul', 'versi', 'nomor_sk', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
