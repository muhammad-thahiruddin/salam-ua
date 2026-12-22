<?php

namespace App\Filament\Resources\StatusAkreditasiResource\Pages;

use App\Filament\Resources\StatusAkreditasiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStatusAkreditasis extends ListRecords
{
    protected static string $resource = StatusAkreditasiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
