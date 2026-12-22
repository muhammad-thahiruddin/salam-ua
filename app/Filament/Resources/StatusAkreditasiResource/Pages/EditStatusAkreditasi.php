<?php

namespace App\Filament\Resources\StatusAkreditasiResource\Pages;

use App\Filament\Resources\StatusAkreditasiResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStatusAkreditasi extends EditRecord
{
    protected static string $resource = StatusAkreditasiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
