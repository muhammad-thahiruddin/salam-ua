<?php

namespace App\Filament\Resources\PrestasiMahasiswaResource\Pages;

use App\Filament\Resources\PrestasiMahasiswaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePrestasiMahasiswas extends ManageRecords
{
    protected static string $resource = PrestasiMahasiswaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
