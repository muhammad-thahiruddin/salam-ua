<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KriteriaInstrumen extends Model
{
    protected $table = 'kriteria_instrumen';

    protected $fillable = [
        'versi_instrumen_id',
        'kode',
        'urutan',
        'nama',
        'bobot_total',
        'syarat_rerata_minimal',
        'syarat_semua_butir_minimal',
    ];

    protected function casts(): array
    {
        return [
            'bobot_total' => 'decimal:2',
            'syarat_rerata_minimal' => 'decimal:2',
            'syarat_semua_butir_minimal' => 'decimal:2',
        ];
    }

    public function versiInstrumen(): BelongsTo
    {
        return $this->belongsTo(VersiInstrumen::class, 'versi_instrumen_id');
    }

    public function butir(): HasMany
    {
        return $this->hasMany(ButirInstrumen::class, 'kriteria_instrumen_id')->orderBy('urutan');
    }
}
