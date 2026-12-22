<?php

namespace App\Models;

use App\Enums\TahapAkreditasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PengajuanAkreditasi extends Model
{
    use LogsActivity;

    protected $table = 'pengajuan_akreditasi';

    protected $fillable = [
        'kode',
        'prodi_id',
        'lembaga_akreditasi_id',
        'versi_instrumen_id',
        'snapshot_data_id',
        'sesi_penilaian_id',
        'tahun_ts',
        'tahap',
        'target_submit',
        'tanggal_al',
        'draf_led_json',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tahap' => TahapAkreditasi::class,
            'target_submit' => 'date',
            'tanggal_al' => 'date',
            'draf_led_json' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $p): void {
            if (blank($p->kode)) {
                $prodi = $p->prodi_id ? Prodi::find($p->prodi_id) : null;
                $kodeProdi = $prodi?->kode ?? 'APT';
                $tahun = $p->tahun_ts ?: now()->year;
                $prefix = "AKR-{$kodeProdi}-{$tahun}-";
                $n = static::where('kode', 'like', "{$prefix}%")->count() + 1;
                $p->kode = $prefix . str_pad((string) $n, 2, '0', STR_PAD_LEFT);
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['kode', 'prodi_id', 'lembaga_akreditasi_id', 'tahap', 'tahun_ts'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function lembagaAkreditasi(): BelongsTo
    {
        return $this->belongsTo(LembagaAkreditasi::class, 'lembaga_akreditasi_id');
    }

    public function versiInstrumen(): BelongsTo
    {
        return $this->belongsTo(VersiInstrumen::class, 'versi_instrumen_id');
    }

    public function snapshotData(): BelongsTo
    {
        return $this->belongsTo(SnapshotData::class, 'snapshot_data_id');
    }

    public function sesiPenilaian(): BelongsTo
    {
        return $this->belongsTo(SesiPenilaian::class, 'sesi_penilaian_id');
    }

    public function aksesAsesor(): HasMany
    {
        return $this->hasMany(AksesAsesor::class, 'pengajuan_akreditasi_id');
    }

    public function klarifikasi(): HasMany
    {
        return $this->hasMany(KlarifikasiAsesor::class, 'pengajuan_akreditasi_id')->latest();
    }
}
