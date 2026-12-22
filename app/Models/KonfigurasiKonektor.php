<?php

namespace App\Models;

use App\Enums\DomainImpor;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class KonfigurasiKonektor extends Model
{
    use LogsActivity;

    protected $table = 'konfigurasi_konektor';

    protected $fillable = [
        'domain',
        'nama_tampilan',
        'unit_pemilik',
        'sumber_aktif',
        'endpoint_api',
        'fallback_otomatis',
        'sinkron_terakhir',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'domain' => DomainImpor::class,
            'fallback_otomatis' => 'boolean',
            'sinkron_terakhir' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['domain', 'sumber_aktif', 'endpoint_api', 'fallback_otomatis'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
