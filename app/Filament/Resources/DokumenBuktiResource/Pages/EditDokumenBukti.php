<?php

namespace App\Filament\Resources\DokumenBuktiResource\Pages;

use App\Filament\Resources\DokumenBuktiResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDokumenBukti extends EditRecord
{
    protected static string $resource = DokumenBuktiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
