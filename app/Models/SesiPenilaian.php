<?php

namespace App\Models;

use App\Enums\JenisSesiPenilaian;
use App\Enums\StatusSesiPenilaian;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SesiPenilaian extends Model
{
    use LogsActivity;

    protected $table = 'sesi_penilaian';

    protected $fillable = [
        'siklus_ami_id',
        'jenis',
        'prodi_id',
        'versi_instrumen_id',
        'snapshot_data_id',
        'tanggal_visitasi',
        'sesi_waktu',
        'lokasi',
        'status',
        'nilai_akhir',
        'prediksi_peringkat',
        'hasil_evaluasi_json',
        'catatan_umum',
        'token_verifikasi',
        'disetujui_auditee_pada',
        'disetujui_auditor_pada',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => JenisSesiPenilaian::class,
            'status' => StatusSesiPenilaian::class,
            'tanggal_visitasi' => 'date',
            'nilai_akhir' => 'decimal:2',
            'hasil_evaluasi_json' => 'array',
            'disetujui_auditee_pada' => 'datetime',
            'disetujui_auditor_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $sesi): void {
            if (blank($sesi->token_verifikasi)) {
                $sesi->token_verifikasi = Str::random(40);
            }
        });

        static::created(function (self $sesi): void {
            $sesi->inisialisasiLembarKerja();
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['siklus_ami_id', 'jenis', 'prodi_id', 'versi_instrumen_id', 'status', 'nilai_akhir', 'prediksi_peringkat'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function siklusAmi(): BelongsTo
    {
        return $this->belongsTo(SiklusAmi::class, 'siklus_ami_id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function versiInstrumen(): BelongsTo
    {
        return $this->belongsTo(VersiInstrumen::class, 'versi_instrumen_id');
    }

    public function snapshotData(): BelongsTo
    {
        return $this->belongsTo(SnapshotData::class, 'snapshot_data_id');
    }

    public function penilai(): HasMany
    {
        return $this->hasMany(PenilaiSesi::class, 'sesi_penilaian_id');
    }

    public function skorButir(): HasMany
    {
        return $this->hasMany(SkorButir::class, 'sesi_penilaian_id');
    }

    public function temuan(): HasMany
    {
        return $this->hasMany(TemuanAudit::class, 'sesi_penilaian_id');
    }

    /**
     * Membuat baris lembar kerja skor_butir untuk seluruh butir pada versi instrumen terpilih.
     */
    public function inisialisasiLembarKerja(): int
    {
        $butirIds = ButirInstrumen::whereHas('kriteria', fn ($q) => $q->where('versi_instrumen_id', $this->versi_instrumen_id))
            ->pluck('id');

        $dibuat = 0;
        foreach ($butirIds as $butirId) {
            $rec = SkorButir::firstOrCreate([
                'sesi_penilaian_id' => $this->id,
                'butir_instrumen_id' => $butirId,
            ]);
            if ($rec->wasRecentlyCreated) {
                $dibuat++;
            }
        }

        return $dibuat;
    }
}
