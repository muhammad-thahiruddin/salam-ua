<?php

namespace App\Filament\Resources\StandarSpmiResource\Pages;

use App\Filament\Resources\StandarSpmiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageStandarSpmis extends ManageRecords
{
    protected static string $resource = StandarSpmiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
