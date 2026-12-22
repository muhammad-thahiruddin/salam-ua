<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum SumberDana: string implements HasLabel
{
    case Mandiri = 'mandiri';
    case InternalPt = 'internal_pt';
    case Pemerintah = 'pemerintah';
    case IndustriSwasta = 'industri_swasta';
    case LuarNegeri = 'luar_negeri';

    public function getLabel(): string
    {
        return match ($this) {
            self::Mandiri => 'Mandiri',
            self::InternalPt => 'Internal Perguruan Tinggi',
            self::Pemerintah => 'Hibah Pemerintah / Dalam Negeri',
            self::IndustriSwasta => 'Industri / Swasta / Mitra',
            self::LuarNegeri => 'Hibah Luar Negeri',
        };
    }

    public function isEksternal(): bool
    {
        return in_array($this, [self::Pemerintah, self::IndustriSwasta, self::LuarNegeri], true);
    }
}
