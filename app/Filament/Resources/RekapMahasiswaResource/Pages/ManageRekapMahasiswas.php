<?php

namespace App\Filament\Resources\RekapMahasiswaResource\Pages;

use App\Filament\Resources\RekapMahasiswaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageRekapMahasiswas extends ManageRecords
{
    protected static string $resource = RekapMahasiswaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
