<?php

namespace App\Filament\Resources\LembagaAkreditasiResource\Pages;

use App\Filament\Resources\LembagaAkreditasiResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLembagaAkreditasi extends EditRecord
{
    protected static string $resource = LembagaAkreditasiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
