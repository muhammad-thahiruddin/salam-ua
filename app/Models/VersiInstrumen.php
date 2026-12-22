<?php

namespace App\Models;

use App\Enums\TipeSkoring;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class VersiInstrumen extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'versi_instrumen';

    protected $fillable = [
        'lembaga_akreditasi_id',
        'kode',
        'nama',
        'jenjang',
        'versi',
        'tipe_skoring',
        'skala_maks',
        'aturan_peringkat_json',
        'aktif',
        'berlaku_mulai',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tipe_skoring' => TipeSkoring::class,
            'skala_maks' => 'decimal:2',
            'aturan_peringkat_json' => 'array',
            'aktif' => 'boolean',
            'berlaku_mulai' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['lembaga_akreditasi_id', 'kode', 'nama', 'versi', 'tipe_skoring', 'aktif'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function lembagaAkreditasi(): BelongsTo
    {
        return $this->belongsTo(LembagaAkreditasi::class, 'lembaga_akreditasi_id');
    }

    public function kriteria(): HasMany
    {
        return $this->hasMany(KriteriaInstrumen::class, 'versi_instrumen_id')->orderBy('urutan');
    }

    public function butir(): HasManyThrough
    {
        return $this->hasManyThrough(
            ButirInstrumen::class,
            KriteriaInstrumen::class,
            'versi_instrumen_id',
            'kriteria_instrumen_id'
        );
    }

    public function sesiPenilaian(): HasMany
    {
        return $this->hasMany(SesiPenilaian::class, 'versi_instrumen_id');
    }

    /**
     * Memilih versi instrumen aktif terbaik untuk prodi:
     * memprioritaskan kecocokan jenjang (S1/S2) dan menghindari instrumen APT Institusi ('PT').
     */
    public static function aktifUntukProdi(Prodi $prodi): ?self
    {
        return static::query()
            ->where('lembaga_akreditasi_id', $prodi->lembaga_akreditasi_id)
            ->where('aktif', true)
            ->where('jenjang', $prodi->jenjang->value)
            ->latest('id')
            ->first()
            ?? static::query()
                ->where('lembaga_akreditasi_id', $prodi->lembaga_akreditasi_id)
                ->where('aktif', true)
                ->where('jenjang', '!=', 'PT')
                ->latest('id')
                ->first();
    }
}
