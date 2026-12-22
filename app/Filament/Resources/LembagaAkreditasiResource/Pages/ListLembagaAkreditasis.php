<?php

namespace App\Filament\Resources\LembagaAkreditasiResource\Pages;

use App\Filament\Resources\LembagaAkreditasiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLembagaAkreditasis extends ListRecords
{
    protected static string $resource = LembagaAkreditasiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
