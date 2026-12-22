<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum KategoriTridharma: string implements HasColor, HasLabel
{
    case Penelitian = 'penelitian';
    case Pkm = 'pkm';

    public function getLabel(): string
    {
        return match ($this) {
            self::Penelitian => 'Penelitian',
            self::Pkm => 'Pengabdian kepada Masyarakat (PkM)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Penelitian => 'info',
            self::Pkm => 'success',
        };
    }
}
