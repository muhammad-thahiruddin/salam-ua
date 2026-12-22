<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TipeSkoring: string implements HasLabel
{
    case Berbobot400 = 'berbobot_400';
    case BinerMelampaui = 'biner_melampaui';
    case OrdinalKualitatif = 'ordinal_kualitatif';

    public function getLabel(): string
    {
        return match ($this) {
            self::Berbobot400 => 'Skor 1–4 Berbobot (Skala 400 — INFOKOM / LAMDIK / BAN-PT)',
            self::BinerMelampaui => 'Biner Melampaui vs Tidak Melampaui SN Dikti (LAMEMBA)',
            self::OrdinalKualitatif => 'Rubrik Kualitatif 4 Tingkat (LAMSAMA)',
        };
    }
}
