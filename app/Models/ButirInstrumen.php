<?php

namespace App\Models;

use App\Enums\KlasterStandar;
use App\Enums\TipeButir;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ButirInstrumen extends Model
{
    protected $table = 'butir_instrumen';

    protected $fillable = [
        'kriteria_instrumen_id',
        'urutan',
        'kode',
        'elemen',
        'deskriptor',
        'klaster',
        'tahap_ppepp',
        'bobot',
        'tipe_butir',
        'rumus_kuantitatif',
        'bukti_diharapkan',
        'rubrik_json',
        'is_syarat_perlu',
        'skor_minimal_syarat_perlu',
    ];

    protected function casts(): array
    {
        return [
            'klaster' => KlasterStandar::class,
            'tipe_butir' => TipeButir::class,
            'bobot' => 'decimal:2',
            'rubrik_json' => 'array',
            'is_syarat_perlu' => 'boolean',
            'skor_minimal_syarat_perlu' => 'decimal:2',
        ];
    }

    public function kriteria(): BelongsTo
    {
        return $this->belongsTo(KriteriaInstrumen::class, 'kriteria_instrumen_id');
    }

    public function standarSpmi(): BelongsToMany
    {
        return $this->belongsToMany(StandarSpmi::class, 'butir_standar_spmi', 'butir_instrumen_id', 'standar_spmi_id')
            ->withTimestamps();
    }

    public function skorButir(): HasMany
    {
        return $this->hasMany(SkorButir::class, 'butir_instrumen_id');
    }
}
