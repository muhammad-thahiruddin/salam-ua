<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Mencatat status pengisian responden secara TERPISAH dari isi jawaban (anonimitas sejati).
 */
class SurveiPartisipasi extends Model
{
    protected $table = 'survei_partisipasi';

    protected $fillable = [
        'survei_id',
        'identifier_hash',
        'kode_responden',
        'prodi_id',
        'token_bukti',
        'selesai_pada',
    ];

    protected function casts(): array
    {
        return [
            'selesai_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $p): void {
            if (blank($p->token_bukti)) {
                $p->token_bukti = 'SRV-' . strtoupper(Str::random(20));
            }
            if (blank($p->selesai_pada)) {
                $p->selesai_pada = now();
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
