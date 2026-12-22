<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum KerahasiaanBukti: string implements HasLabel
{
    case Publik = 'publik';
    case Internal = 'internal';
    case Asesor = 'asesor';

    public function getLabel(): string
    {
        return match ($this) {
            self::Publik => 'Publik',
            self::Internal => 'Internal Kampus',
            self::Asesor => 'Tampil di Portal Asesor',
        };
    }
}
