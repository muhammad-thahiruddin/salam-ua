<?php

namespace App\Filament\Resources\ImporBatchResource\Pages;

use App\Filament\Resources\ImporBatchResource;
use App\Services\ExcelStagingService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewImporBatch extends ViewRecord
{
    protected static string $resource = ImporBatchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('promosikan')
                ->label('Promosikan ke Data Resmi')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->status === 'siap_promosi' && $this->record->baris_valid > 0)
                ->action(function (ExcelStagingService $svc): void {
                    $jumlah = $svc->promosikan($this->record);
                    $this->refreshFormData(['status', 'dipromosikan_pada']);
                    Notification::make()
                        ->title('Promosi Berhasil')
                        ->body("{$jumlah} baris berhasil masuk ke Data Induk resmi.")
                        ->success()
                        ->send();
                }),
        ];
    }
}
