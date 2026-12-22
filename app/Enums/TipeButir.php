<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TipeButir: string implements HasLabel
{
    case Kualitatif = 'kualitatif';
    case KuantitatifOtomatis = 'kuantitatif_otomatis';
    case Biner = 'biner';

    public function getLabel(): string
    {
        return match ($this) {
            self::Kualitatif => 'Kualitatif (Pilih Level Rubrik)',
            self::KuantitatifOtomatis => 'Kuantitatif Otomatis (Rumus Data Induk)',
            self::Biner => 'Biner (Melampaui / Tidak Melampaui)',
        };
    }
}
