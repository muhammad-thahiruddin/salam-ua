<?php

namespace App\Filament\Resources\TargetCapaianSpmiResource\Pages;

use App\Filament\Resources\TargetCapaianSpmiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTargetCapaianSpmis extends ManageRecords
{
    protected static string $resource = TargetCapaianSpmiResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
