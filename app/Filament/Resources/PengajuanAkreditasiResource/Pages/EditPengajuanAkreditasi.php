<?php

namespace App\Filament\Resources\PengajuanAkreditasiResource\Pages;

use App\Filament\Resources\PengajuanAkreditasiResource;
use App\Services\LkpsExcelService;
use App\Services\PaketBuktiZipService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPengajuanAkreditasi extends EditRecord
{
    protected static string $resource = PengajuanAkreditasiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('unduh_lkps')
                ->label('Unduh LKPS (.xlsx)')
                ->icon(Heroicon::OutlinedTableCells)
                ->color('info')
                ->visible(fn (): bool => $this->record->prodi_id !== null)
                ->action(fn (LkpsExcelService $svc) => response()->download($svc->buatFileLkps($this->record->prodi, $this->record->tahun_ts))),
            Action::make('unduh_zip')
                ->label('Unduh Paket Bukti (.zip)')
                ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
                ->color('success')
                ->action(fn (PaketBuktiZipService $svc) => response()->download($svc->buatPaketZip($this->record))),
            DeleteAction::make(),
        ];
    }
}
