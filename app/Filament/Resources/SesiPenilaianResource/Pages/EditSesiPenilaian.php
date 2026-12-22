<?php

namespace App\Filament\Resources\SesiPenilaianResource\Pages;

use App\Filament\Resources\SesiPenilaianResource;
use App\Services\DokumenPdfService;
use App\Services\MesinPenilaianService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditSesiPenilaian extends EditRecord
{
    protected static string $resource = SesiPenilaianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('hitung_skor')
                ->label('Hitung Skor & Prediksi')
                ->icon(Heroicon::OutlinedCalculator)
                ->color('primary')
                ->action(function (MesinPenilaianService $mesin): void {
                    $hasil = $mesin->hitungDanSimpan($this->record);
                    $this->refreshFormData(['nilai_akhir', 'prediksi_peringkat', 'hasil_evaluasi_json']);
                    Notification::make()
                        ->title("Nilai: {$hasil['nilai_akhir']} · {$hasil['prediksi_peringkat']}")
                        ->body("Butir terisi: {$hasil['butir_terisi']}/{$hasil['butir_aktif']}. Gagal syarat perlu: " . count($hasil['gagal_syarat_perlu']) . ', gagal kriteria kunci: ' . count($hasil['gagal_kriteria_kunci']) . '.')
                        ->color(str_contains($hasil['prediksi_peringkat'], 'Unggul') ? 'success' : 'warning')
                        ->send();
                }),
            Action::make('cetak_ba')
                ->label('Berita Acara PDF')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('success')
                ->action(fn (DokumenPdfService $pdf) => $pdf->beritaAcaraAmi($this->record)),
            Action::make('cetak_temuan')
                ->label('Formulir Temuan PDF')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('gray')
                ->action(fn (DokumenPdfService $pdf) => $pdf->formulirTemuan($this->record)),
            DeleteAction::make()->visible(fn (): bool => Filament::getCurrentPanel()?->getId() === 'admin'),
        ];
    }
}
