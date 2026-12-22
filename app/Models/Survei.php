<?php

namespace App\Models;

use App\Enums\JenisSurvei;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Survei extends Model
{
    use LogsActivity;

    protected $table = 'survei';

    protected $fillable = [
        'slug',
        'judul',
        'jenis',
        'tahun',
        'semester',
        'prodi_id',
        'wajib_siakad',
        'ambang_anonimitas',
        'ambang_ptk',
        'tanggal_buka',
        'tanggal_tutup',
        'aktif',
        'deskripsi',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => JenisSurvei::class,
            'wajib_siakad' => 'boolean',
            'aktif' => 'boolean',
            'ambang_ptk' => 'decimal:2',
            'tanggal_buka' => 'date',
            'tanggal_tutup' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $survei): void {
            if (blank($survei->slug)) {
                $base = Str::slug($survei->judul);
                $slug = $base;
                $i = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = "{$base}-{$i}";
                    $i++;
                }
                $survei->slug = $slug;
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['slug', 'judul', 'jenis', 'tahun', 'wajib_siakad', 'aktif'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function pertanyaan(): HasMany
    {
        return $this->hasMany(PertanyaanSurvei::class, 'survei_id')->orderBy('urutan');
    }

    public function partisipasi(): HasMany
    {
        return $this->hasMany(SurveiPartisipasi::class, 'survei_id');
    }

    public function respons(): HasMany
    {
        return $this->hasMany(SurveiRespons::class, 'survei_id');
    }

    public function sedangDibuka(): bool
    {
        if (! $this->aktif) {
            return false;
        }
        $hariIni = now()->startOfDay();
        if ($this->tanggal_buka && $hariIni->lt($this->tanggal_buka)) {
            return false;
        }
        if ($this->tanggal_tutup && $hariIni->gt($this->tanggal_tutup)) {
            return false;
        }

        return true;
    }
}
