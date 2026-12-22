<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CakupanBukti: string implements HasColor, HasLabel
{
    case Universitas = 'universitas';
    case Fakultas = 'fakultas';
    case Prodi = 'prodi';

    public function getLabel(): string
    {
        return match ($this) {
            self::Universitas => 'Universitas (Diwarisi Semua Prodi)',
            self::Fakultas => 'UPPS / Fakultas (Diwarisi Prodi Fakultas)',
            self::Prodi => 'Program Studi',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Universitas => 'primary',
            self::Fakultas => 'info',
            self::Prodi => 'gray',
        };
    }
}
