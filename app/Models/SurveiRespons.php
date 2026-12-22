<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Menyimpan isi jawaban survei secara ANONIM (tanpa relasi ke users ataupun survei_partisipasi).
 */
class SurveiRespons extends Model
{
    protected $table = 'survei_respons';

    protected $fillable = [
        'survei_id',
        'prodi_id',
        'konteks_kelompok',
        'jawaban_json',
        'urutan_acak',
        'dikirim_pada',
    ];

    protected function casts(): array
    {
        return [
            'jawaban_json' => 'array',
            'dikirim_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $r): void {
            if (! $r->urutan_acak) {
                $r->urutan_acak = random_int(1, 999999);
            }
            if (blank($r->dikirim_pada)) {
                $r->dikirim_pada = now();
            }
        });
    }

    public function survei(): BelongsTo
    {
        return $this->belongsTo(Survei::class, 'survei_id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }
}
