<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum KategoriTemuan: string implements HasColor, HasLabel
{
    case KtsMayor = 'kts_mayor';
    case KtsMinor = 'kts_minor';
    case Observasi = 'observasi';
    case Rekomendasi = 'rekomendasi';

    public function getLabel(): string
    {
        return match ($this) {
            self::KtsMayor => 'KTS Mayor',
            self::KtsMinor => 'KTS Minor',
            self::Observasi => 'Observasi (OB)',
            self::Rekomendasi => 'Rekomendasi / Peluang Peningkatan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::KtsMayor => 'danger',
            self::KtsMinor => 'warning',
            self::Observasi => 'info',
            self::Rekomendasi => 'success',
        };
    }
}
