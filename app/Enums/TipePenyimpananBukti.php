<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TipePenyimpananBukti: string implements HasLabel
{
    case Upload = 'upload';
    case GoogleDrive = 'google_drive';

    public function getLabel(): string
    {
        return match ($this) {
            self::Upload => 'Unggah ke Server (PDF/Dokumen)',
            self::GoogleDrive => 'Tautan Google Drive / Eksternal',
        };
    }
}
