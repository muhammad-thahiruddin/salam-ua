<?php

namespace App\Models;

use App\Enums\JenisPublikasi;
use App\Enums\SumberData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Publikasi extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'publikasi';

    protected $fillable = [
        'prodi_id',
        'dosen_id',
        'tahun',
        'judul',
        'penulis',
        'jenis',
        'nama_penerbit_jurnal',
        'jumlah_sitasi',
        'melibatkan_mahasiswa',
        'url_doi',
        'sumber_data',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => JenisPublikasi::class,
            'sumber_data' => SumberData::class,
            'melibatkan_mahasiswa' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['prodi_id', 'dosen_id', 'tahun', 'judul', 'jenis', 'jumlah_sitasi'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }
}
