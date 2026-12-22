<?php

namespace App\Models;

use App\Enums\SumberData;
use App\Enums\TingkatKegiatan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PrestasiMahasiswa extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'prestasi_mahasiswa';

    protected $fillable = [
        'prodi_id',
        'tahun',
        'nama_kegiatan',
        'nama_mahasiswa',
        'kategori',
        'tingkat',
        'capaian',
        'sumber_data',
    ];

    protected function casts(): array
    {
        return [
            'tingkat' => TingkatKegiatan::class,
            'sumber_data' => SumberData::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['prodi_id', 'tahun', 'nama_kegiatan', 'nama_mahasiswa', 'tingkat', 'capaian'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }
}
