<?php

namespace App\Filament\Resources\RapatTinjauanManajemenResource\Pages;

use App\Filament\Resources\RapatTinjauanManajemenResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageRapatTinjauanManajemens extends ManageRecords
{
    protected static string $resource = RapatTinjauanManajemenResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
