<?php

namespace App\Filament\Resources\DokumenBuktiResource\Pages;

use App\Filament\Resources\DokumenBuktiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDokumenBuktis extends ListRecords
{
    protected static string $resource = DokumenBuktiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
