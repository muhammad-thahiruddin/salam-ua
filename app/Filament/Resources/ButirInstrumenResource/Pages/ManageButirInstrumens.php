<?php

namespace App\Filament\Resources\ButirInstrumenResource\Pages;

use App\Filament\Resources\ButirInstrumenResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageButirInstrumens extends ManageRecords
{
    protected static string $resource = ButirInstrumenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
