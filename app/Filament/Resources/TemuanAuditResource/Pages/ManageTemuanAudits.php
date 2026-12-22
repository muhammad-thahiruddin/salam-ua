<?php

namespace App\Filament\Resources\TemuanAuditResource\Pages;

use App\Filament\Resources\TemuanAuditResource;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ManageRecords;

class ManageTemuanAudits extends ManageRecords
{
    protected static string $resource = TemuanAuditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->visible(fn (): bool => Filament::getCurrentPanel()?->getId() !== 'unit'),
        ];
    }
}
