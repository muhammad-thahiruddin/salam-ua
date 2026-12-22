<?php

namespace App\Models;

use App\Enums\Jenjang;
use App\Enums\StatusProdi;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Prodi extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'prodi';

    protected $fillable = [
        'unit_id',
        'kode',
        'kode_pddikti',
        'nama',
        'jenjang',
        'lembaga_akreditasi_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'jenjang' => Jenjang::class,
            'status' => StatusProdi::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['unit_id', 'kode', 'kode_pddikti', 'nama', 'jenjang', 'lembaga_akreditasi_id', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function lembagaAkreditasi(): BelongsTo
    {
        return $this->belongsTo(LembagaAkreditasi::class, 'lembaga_akreditasi_id');
    }

    public function statusAkreditasi(): HasMany
    {
        return $this->hasMany(StatusAkreditasi::class, 'prodi_id');
    }

    public function akreditasiTerbaru(): HasOne
    {
        return $this->hasOne(StatusAkreditasi::class, 'prodi_id')->latestOfMany('berlaku_sampai');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'prodi_id');
    }

    public function dosens(): HasMany
    {
        return $this->hasMany(Dosen::class, 'prodi_id');
    }

    public function rekapMahasiswa(): HasMany
    {
        return $this->hasMany(RekapMahasiswa::class, 'prodi_id');
    }

    public function publikasi(): HasMany
    {
        return $this->hasMany(Publikasi::class, 'prodi_id');
    }

    public function penelitianPkm(): HasMany
    {
        return $this->hasMany(PenelitianPkm::class, 'prodi_id');
    }

    public function kerjaSama(): HasMany
    {
        return $this->hasMany(KerjaSama::class, 'prodi_id');
    }

    public function prestasiMahasiswa(): HasMany
    {
        return $this->hasMany(PrestasiMahasiswa::class, 'prodi_id');
    }

    public function keuanganProdi(): HasMany
    {
        return $this->hasMany(KeuanganProdi::class, 'prodi_id');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(SnapshotData::class, 'prodi_id');
    }

    public function dokumenBukti(): HasMany
    {
        return $this->hasMany(DokumenBukti::class, 'prodi_id');
    }

    public function sesiPenilaian(): HasMany
    {
        return $this->hasMany(SesiPenilaian::class, 'prodi_id');
    }

    public function sesiTerakhir(): HasOne
    {
        return $this->hasOne(SesiPenilaian::class, 'prodi_id')->latestOfMany('id');
    }
}
