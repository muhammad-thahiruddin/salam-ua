<?php

namespace App\Models;

use App\Enums\CakupanBukti;
use App\Enums\KategoriBukti;
use App\Enums\KerahasiaanBukti;
use App\Enums\StatusValidasiBukti;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class DokumenBukti extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'dokumen_bukti';

    protected $fillable = [
        'kode_bukti',
        'judul',
        'kategori',
        'cakupan',
        'unit_id',
        'prodi_id',
        'tahun',
        'tanggal_terbit',
        'berlaku_sampai',
        'kerahasiaan',
        'status_validasi',
        'catatan_validasi',
        'diunggah_oleh',
        'divalidasi_oleh',
        'divalidasi_pada',
        'deskripsi',
    ];

    protected function casts(): array
    {
        return [
            'kategori' => KategoriBukti::class,
            'cakupan' => CakupanBukti::class,
            'kerahasiaan' => KerahasiaanBukti::class,
            'status_validasi' => StatusValidasiBukti::class,
            'tanggal_terbit' => 'date',
            'berlaku_sampai' => 'date',
            'divalidasi_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $dokumen): void {
            if (blank($dokumen->kode_bukti)) {
                $tahun = $dokumen->tahun ?: now()->year;
                $prefix = "BKT-{$tahun}-";
                $terakhir = static::where('kode_bukti', 'like', "{$prefix}%")
                    ->orderByDesc('kode_bukti')
                    ->value('kode_bukti');
                $nomor = $terakhir ? ((int) substr($terakhir, strlen($prefix))) + 1 : 1;
                $dokumen->kode_bukti = $prefix . str_pad((string) $nomor, 4, '0', STR_PAD_LEFT);
            }

            if (blank($dokumen->diunggah_oleh) && auth()->check()) {
                $dokumen->diunggah_oleh = auth()->id();
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['kode_bukti', 'judul', 'kategori', 'cakupan', 'unit_id', 'prodi_id', 'status_validasi', 'catatan_validasi'])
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

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'divalidasi_oleh');
    }

    public function versi(): HasMany
    {
        return $this->hasMany(VersiBukti::class, 'dokumen_bukti_id')->orderByDesc('nomor_versi');
    }

    public function versiAktif(): HasOne
    {
        return $this->hasOne(VersiBukti::class, 'dokumen_bukti_id')->where('is_aktif', true)->latestOfMany('nomor_versi');
    }

    public function standarSpmi(): BelongsToMany
    {
        return $this->belongsToMany(StandarSpmi::class, 'dokumen_bukti_standar_spmi', 'dokumen_bukti_id', 'standar_spmi_id')
            ->withTimestamps();
    }

    public function tagButir(): HasMany
    {
        return $this->hasMany(TagButirBukti::class, 'dokumen_bukti_id');
    }

    /**
     * Bukti yang berlaku untuk suatu prodi, termasuk warisan tingkat universitas dan fakultasnya.
     */
    public function scopeBerlakuUntukProdi(Builder $query, Prodi $prodi): Builder
    {
        return $query->where(function (Builder $q) use ($prodi): void {
            $q->where('cakupan', CakupanBukti::Universitas->value)
                ->orWhere(function (Builder $q2) use ($prodi): void {
                    $q2->where('cakupan', CakupanBukti::Fakultas->value)
                        ->where('unit_id', $prodi->unit_id);
                })
                ->orWhere(function (Builder $q3) use ($prodi): void {
                    $q3->where('cakupan', CakupanBukti::Prodi->value)
                        ->where('prodi_id', $prodi->id);
                });
        });
    }

    /**
     * Pemisahan kewenangan: penginput bukti tidak dapat memvalidasi/memverifikasi buktinya sendiri.
     */
    public function dapatDivalidasiOleh(User $user): bool
    {
        if ($this->diunggah_oleh !== null && (int) $this->diunggah_oleh === (int) $user->id) {
            return false;
        }

        if ($this->status_validasi === StatusValidasiBukti::DiajukanGpm) {
            return $user->hasAnyRole(['upm', 'dekan', 'lpm', 'super_admin']);
        }

        if ($this->status_validasi === StatusValidasiBukti::DivalidasiUpm) {
            return $user->hasAnyRole(['lpm', 'super_admin']);
        }

        return false;
    }

    public function ajukanKeUpm(): void
    {
        $this->update([
            'status_validasi' => StatusValidasiBukti::DiajukanGpm,
            'catatan_validasi' => null,
        ]);
    }

    public function validasiUpm(User $validator, ?string $catatan = null): void
    {
        if (! $this->dapatDivalidasiOleh($validator)) {
            throw new \DomainException('Pengunggah tidak dapat memvalidasi buktinya sendiri atau tidak memiliki kewenangan.');
        }

        $this->update([
            'status_validasi' => StatusValidasiBukti::DivalidasiUpm,
            'divalidasi_oleh' => $validator->id,
            'divalidasi_pada' => now(),
            'catatan_validasi' => $catatan,
        ]);
    }

    public function verifikasiLpm(User $validator, ?string $catatan = null): void
    {
        if (! $this->dapatDivalidasiOleh($validator)) {
            throw new \DomainException('Pengunggah tidak dapat memverifikasi buktinya sendiri atau tidak memiliki kewenangan.');
        }

        $this->update([
            'status_validasi' => StatusValidasiBukti::TerverifikasiLpm,
            'divalidasi_oleh' => $validator->id,
            'divalidasi_pada' => now(),
            'catatan_validasi' => $catatan,
        ]);
    }

    public function tolak(User $validator, string $alasan): void
    {
        if (! $this->dapatDivalidasiOleh($validator)) {
            throw new \DomainException('Pengunggah tidak dapat menolak buktinya sendiri atau tidak memiliki kewenangan.');
        }

        $this->update([
            'status_validasi' => StatusValidasiBukti::Ditolak,
            'divalidasi_oleh' => $validator->id,
            'divalidasi_pada' => now(),
            'catatan_validasi' => $alasan,
        ]);
    }
}
