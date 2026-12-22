<?php

namespace App\Models;

use App\Enums\SumberData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class RekapMahasiswa extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'rekap_mahasiswa';

    protected $fillable = [
        'prodi_id',
        'tahun',
        'daya_tampung',
        'pendaftar',
        'lulus_seleksi',
        'mahasiswa_baru',
        'mahasiswa_aktif',
        'mahasiswa_asing',
        'lulusan',
        'ipk_rata_rata',
        'masa_studi_rata_rata',
        'lulus_tepat_waktu',
        'waktu_tunggu_bulan',
        'kesesuaian_bidang_persen',
        'sumber_data',
        'sinkron_terakhir',
    ];

    protected function casts(): array
    {
        return [
            'sumber_data' => SumberData::class,
            'ipk_rata_rata' => 'decimal:2',
            'masa_studi_rata_rata' => 'decimal:2',
            'waktu_tunggu_bulan' => 'decimal:2',
            'kesesuaian_bidang_persen' => 'decimal:2',
            'sinkron_terakhir' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['prodi_id', 'tahun', 'mahasiswa_baru', 'mahasiswa_aktif', 'lulusan', 'ipk_rata_rata'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }
}
