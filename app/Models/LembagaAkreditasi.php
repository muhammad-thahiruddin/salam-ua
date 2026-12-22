<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class LembagaAkreditasi extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'lembaga_akreditasi';

    protected $fillable = [
        'kode',
        'singkatan',
        'nama',
        'website',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['kode', 'singkatan', 'nama', 'website'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function prodis(): HasMany
    {
        return $this->hasMany(Prodi::class, 'lembaga_akreditasi_id');
    }

    public function statusAkreditasi(): HasMany
    {
        return $this->hasMany(StatusAkreditasi::class, 'lembaga_akreditasi_id');
    }
}
