<?php

namespace App\Filament\Resources\VersiInstrumenResource\Pages;

use App\Filament\Resources\VersiInstrumenResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVersiInstrumens extends ListRecords
{
    protected static string $resource = VersiInstrumenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
