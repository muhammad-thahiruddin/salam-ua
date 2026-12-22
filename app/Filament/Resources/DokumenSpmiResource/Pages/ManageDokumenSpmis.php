<?php

namespace App\Filament\Resources\DokumenSpmiResource\Pages;

use App\Filament\Resources\DokumenSpmiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageDokumenSpmis extends ManageRecords
{
    protected static string $resource = DokumenSpmiResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
