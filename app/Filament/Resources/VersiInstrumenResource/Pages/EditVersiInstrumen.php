<?php

namespace App\Filament\Resources\VersiInstrumenResource\Pages;

use App\Filament\Resources\VersiInstrumenResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditVersiInstrumen extends EditRecord
{
    protected static string $resource = VersiInstrumenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
