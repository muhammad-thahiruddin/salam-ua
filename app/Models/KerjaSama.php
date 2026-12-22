<?php

namespace App\Models;

use App\Enums\BidangKerjaSama;
use App\Enums\SumberData;
use App\Enums\TingkatKegiatan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class KerjaSama extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'kerja_sama';

    protected $fillable = [
        'unit_id',
        'prodi_id',
        'mitra',
        'tingkat',
        'bidang',
        'jenis_dokumen',
        'nomor_dokumen',
        'tanggal_mulai',
        'tanggal_berakhir',
        'manfaat_implementasi',
        'sumber_data',
    ];

    protected function casts(): array
    {
        return [
            'tingkat' => TingkatKegiatan::class,
            'bidang' => BidangKerjaSama::class,
            'sumber_data' => SumberData::class,
            'tanggal_mulai' => 'date',
            'tanggal_berakhir' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['unit_id', 'prodi_id', 'mitra', 'tingkat', 'bidang', 'jenis_dokumen'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }
}
