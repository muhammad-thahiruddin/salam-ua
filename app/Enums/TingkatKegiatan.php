<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TingkatKegiatan: string implements HasColor, HasLabel
{
    case LokalWilayah = 'lokal_wilayah';
    case Nasional = 'nasional';
    case Internasional = 'internasional';

    public function getLabel(): string
    {
        return match ($this) {
            self::LokalWilayah => 'Lokal / Wilayah',
            self::Nasional => 'Nasional',
            self::Internasional => 'Internasional',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::LokalWilayah => 'gray',
            self::Nasional => 'info',
            self::Internasional => 'success',
        };
    }
}
