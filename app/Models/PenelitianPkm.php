<?php

namespace App\Models;

use App\Enums\KategoriTridharma;
use App\Enums\SumberDana;
use App\Enums\SumberData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PenelitianPkm extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'penelitian_pkm';

    protected $fillable = [
        'prodi_id',
        'ketua_dosen_id',
        'kategori',
        'tahun',
        'judul',
        'sumber_dana',
        'jumlah_dana',
        'melibatkan_mahasiswa',
        'jumlah_mahasiswa',
        'diintegrasikan_pembelajaran',
        'luaran',
        'sumber_data',
    ];

    protected function casts(): array
    {
        return [
            'kategori' => KategoriTridharma::class,
            'sumber_dana' => SumberDana::class,
            'sumber_data' => SumberData::class,
            'melibatkan_mahasiswa' => 'boolean',
            'diintegrasikan_pembelajaran' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['prodi_id', 'kategori', 'tahun', 'judul', 'sumber_dana', 'jumlah_dana'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function ketuaDosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'ketua_dosen_id');
    }
}
