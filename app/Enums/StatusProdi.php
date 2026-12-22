<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusProdi: string implements HasColor, HasLabel
{
    case Aktif = 'aktif';
    case Baru = 'baru';
    case Nonaktif = 'nonaktif';

    public function getLabel(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Baru => 'Baru',
            self::Nonaktif => 'Nonaktif',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Aktif => 'success',
            self::Baru => 'warning',
            self::Nonaktif => 'gray',
        };
    }
}
