<?php

namespace App\Filament\Resources\PenelitianPkmResource\Pages;

use App\Filament\Resources\PenelitianPkmResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePenelitianPkms extends ManageRecords
{
    protected static string $resource = PenelitianPkmResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
