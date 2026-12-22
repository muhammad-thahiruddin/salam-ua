<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum BidangKerjaSama: string implements HasLabel
{
    case Pendidikan = 'pendidikan';
    case Penelitian = 'penelitian';
    case Pkm = 'pkm';
    case Tridharma = 'tridharma';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pendidikan => 'Pendidikan',
            self::Penelitian => 'Penelitian',
            self::Pkm => 'Pengabdian kepada Masyarakat',
            self::Tridharma => 'Tridharma (Terpadu)',
        };
    }
}
