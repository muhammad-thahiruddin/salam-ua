<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PertanyaanSurvei extends Model
{
    protected $table = 'pertanyaan_survei';

    protected $fillable = [
        'survei_id',
        'urutan',
        'kode',
        'dimensi',
        'teks',
        'tipe',
        'opsi_json',
        'wajib',
    ];

    protected function casts(): array
    {
        return [
            'opsi_json' => 'array',
            'wajib' => 'boolean',
        ];
    }

    public function survei(): BelongsTo
    {
        return $this->belongsTo(Survei::class, 'survei_id');
    }
}
