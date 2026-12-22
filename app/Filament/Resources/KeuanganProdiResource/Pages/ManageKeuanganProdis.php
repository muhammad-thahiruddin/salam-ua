<?php

namespace App\Filament\Resources\KeuanganProdiResource\Pages;

use App\Filament\Resources\KeuanganProdiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageKeuanganProdis extends ManageRecords
{
    protected static string $resource = KeuanganProdiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
