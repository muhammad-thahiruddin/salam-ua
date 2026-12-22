<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum JenisAkreditasi: string implements HasLabel
{
    case Prodi = 'prodi';
    case Institusi = 'institusi';

    public function getLabel(): string
    {
        return match ($this) {
            self::Prodi => 'Program Studi',
            self::Institusi => 'Institusi (APT)',
        };
    }
}
