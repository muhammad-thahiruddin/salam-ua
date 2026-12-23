<?php

namespace App\Filament\Unit\Widgets;

use App\Enums\StatusTemuan;
use App\Enums\StatusValidasiBukti;
use App\Filament\Pages\BuktiPerButirLam;
use App\Filament\Pages\MatriksKelengkapanBukti;
use App\Models\DokumenBukti;
use App\Models\Prodi;
use App\Models\StandarSpmi;
use App\Models\TemuanAudit;
use App\Support\ScopeAksesUnit;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class UnitKesiapanProdiTableWidget extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Ringkasan Kesiapan Mutu & Kelengkapan Bukti Program Studi';

    protected int $totalStandarAktif = 16;

    public function table(Table $table): Table
    {
        $this->totalStandarAktif = max(1, StandarSpmi::where('aktif', true)->count());

        return $table
            ->query(function (): Builder {
                return ScopeAksesUnit::opsiProdiQuery(
                    Prodi::query()->with(['unit', 'lembagaAkreditasi', 'akreditasiTerbaru', 'sesiTerakhir'])
                )->orderBy('nama');
            })
            ->columns([
                TextColumn::make('nama')
                    ->label('Program Studi')
                    ->weight('semibold')
                    ->description(fn (Prodi $record): string => "{$record->kode} · {$record->jenjang->value}" . ($record->unit ? " · {$record->unit->kode}" : '')),
                TextColumn::make('lembagaAkreditasi.singkatan')
                    ->label('LAM')
                    ->badge()
                    ->color('info'),
                TextColumn::make('status_sk')
                    ->label('Status & Masa SK')
                    ->state(fn (Prodi $record): string => $record->akreditasiTerbaru?->peringkat?->getLabel() ?? 'Belum ada SK')
                    ->badge()
                    ->color(fn (Prodi $record): string => $record->akreditasiTerbaru?->warnaPeringatan() ?? 'gray')
                    ->description(fn (Prodi $record): string => $record->akreditasiTerbaru?->berlaku_sampai?->format('d M Y') ?? '—'),
                TextColumn::make('kelengkapan_spmi')
                    ->label('Bukti 16 Standar')
                    ->state(function (Prodi $record): int {
                        $terisi = DokumenBukti::berlakuUntukProdi($record)
                            ->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)
                            ->with('standarSpmi:id')
                            ->get()
                            ->flatMap(fn (DokumenBukti $b) => $b->standarSpmi->pluck('id'))
                            ->unique()
                            ->count();

                        return (int) round(($terisi / $this->totalStandarAktif) * 100);
                    })
                    ->formatStateUsing(fn (int $state): string => "{$state}%")
                    ->badge()
                    ->color(fn (int $state): string => $state >= 75 ? 'success' : ($state >= 40 ? 'warning' : 'danger'))
                    ->alignCenter(),
                TextColumn::make('ptk_aktif')
                    ->label('PTK Aktif')
                    ->state(fn (Prodi $record): int => TemuanAudit::whereHas('sesiPenilaian', fn ($q) => $q->where('prodi_id', $record->id))
                        ->where('status', '!=', StatusTemuan::Selesai->value)
                        ->count())
                    ->badge()
                    ->color(fn (int $state): string => $state === 0 ? 'success' : ($state <= 2 ? 'warning' : 'danger'))
                    ->alignCenter(),
            ])
            ->recordActions([
                Action::make('bukaBuktiButir')
                    ->label('Bukti per Butir')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->color('primary')
                    ->url(fn (): string => BuktiPerButirLam::getUrl(panel: 'unit')),
                Action::make('bukaMatriks')
                    ->label('Matriks SPMI')
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->color('gray')
                    ->url(fn (): string => MatriksKelengkapanBukti::getUrl(panel: 'unit')),
            ])
            ->paginated(false);
    }
}
