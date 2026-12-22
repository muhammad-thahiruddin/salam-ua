<?php

namespace App\Filament\Resources\SnapshotDataResource\Pages;

use App\Filament\Resources\SnapshotDataResource;
use App\Services\MetrikProdiCalculator;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewSnapshotData extends ViewRecord
{
    protected static string $resource = SnapshotDataResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('segarkan')
                ->label('Segarkan Metrik')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('info')
                ->visible(fn (): bool => ! $this->record->isBeku())
                ->action(function (MetrikProdiCalculator $calc): void {
                    $calc->segarkanSnapshot($this->record);
                    $this->refreshFormData(['metrik_json']);
                    Notification::make()->title('Metrik diperbarui')->success()->send();
                }),
            Action::make('bekukan')
                ->label('Bekukan Snapshot')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (): bool => ! $this->record->isBeku())
                ->action(function (MetrikProdiCalculator $calc): void {
                    $calc->bekukanSnapshot($this->record);
                    $this->refreshFormData(['status', 'dibekukan_pada', 'metrik_json']);
                    Notification::make()->title('Snapshot dibekukan')->success()->send();
                }),
        ];
    }
}
