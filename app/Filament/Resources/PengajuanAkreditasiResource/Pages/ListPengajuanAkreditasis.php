<?php

namespace App\Filament\Resources\PengajuanAkreditasiResource\Pages;

use App\Filament\Resources\PengajuanAkreditasiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPengajuanAkreditasis extends ListRecords
{
    protected static string $resource = PengajuanAkreditasiResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
