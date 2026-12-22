<?php

namespace App\Filament\Resources\SiklusAmiResource\Pages;

use App\Filament\Resources\SiklusAmiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSiklusAmis extends ManageRecords
{
    protected static string $resource = SiklusAmiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
