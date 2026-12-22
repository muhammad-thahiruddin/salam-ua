<?php

namespace App\Models;

use App\Enums\JabatanAkademik;
use App\Enums\PendidikanDosen;
use App\Enums\StatusDosen;
use App\Enums\SumberData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Dosen extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'dosen';

    protected $fillable = [
        'prodi_id',
        'nidn',
        'nama',
        'pendidikan_terakhir',
        'jabatan_akademik',
        'status_kepegawaian',
        'sertifikat_pendidik',
        'sertifikat_profesi',
        'bidang_keahlian',
        'ewmp',
        'aktif',
        'sumber_data',
        'sinkron_terakhir',
    ];

    protected function casts(): array
    {
        return [
            'pendidikan_terakhir' => PendidikanDosen::class,
            'jabatan_akademik' => JabatanAkademik::class,
            'status_kepegawaian' => StatusDosen::class,
            'sumber_data' => SumberData::class,
            'sertifikat_pendidik' => 'boolean',
            'sertifikat_profesi' => 'boolean',
            'aktif' => 'boolean',
            'ewmp' => 'decimal:2',
            'sinkron_terakhir' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['prodi_id', 'nidn', 'nama', 'pendidikan_terakhir', 'jabatan_akademik', 'status_kepegawaian', 'sertifikat_pendidik', 'aktif'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function publikasi(): HasMany
    {
        return $this->hasMany(Publikasi::class, 'dosen_id');
    }

    public function penelitianPkm(): HasMany
    {
        return $this->hasMany(PenelitianPkm::class, 'ketua_dosen_id');
    }
}
