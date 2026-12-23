<?php

namespace App\Filament\Audit\Widgets;

use App\Filament\Resources\SesiPenilaianResource;
use App\Models\SesiPenilaian;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class AuditorSesiAktifWidget extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Sesi AMI & Simulasi yang Ditugaskan kepada Anda';

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $user = auth()->user();
                $query = SesiPenilaian::query()
                    ->with(['siklusAmi', 'prodi.lembagaAkreditasi', 'versiInstrumen'])
                    ->withCount([
                        'skorButir as total_butir',
                        'skorButir as dinilai_butir' => fn (Builder $q) => $q->whereNotNull('skor_auditor')->orWhere('is_na', true),
                    ]);

                if ($user && ! $user->hasAnyRole(['super_admin', 'lpm'])) {
                    $query->whereHas('penilai', fn (Builder $q) => $q->where('user_id', $user->id));
                }

                return $query->latest('id');
            })
            ->columns([
                TextColumn::make('siklusAmi.kode')
                    ->label('Siklus')
                    ->placeholder('Simulasi')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('prodi.nama')
                    ->label('Program Studi')
                    ->weight('semibold')
                    ->description(fn (SesiPenilaian $record): string => $record->prodi?->lembagaAkreditasi?->singkatan ?? '—'),
                TextColumn::make('tanggal_visitasi')
                    ->label('Jadwal Visitasi')
                    ->date('d M Y')
                    ->placeholder('Belum dijadwalkan')
                    ->description(fn (SesiPenilaian $record): ?string => match ($record->sesi_waktu) {
                        'pagi' => 'Sesi Pagi',
                        'siang' => 'Sesi Siang',
                        'seharian' => 'Seharian',
                        default => $record->sesi_waktu,
                    }),
                TextColumn::make('progres')
                    ->label('Progres Butir')
                    ->state(fn (SesiPenilaian $record): string => "{$record->dinilai_butir} / {$record->total_butir}")
                    ->badge()
                    ->color(fn (SesiPenilaian $record): string => $record->total_butir > 0 && $record->dinilai_butir >= $record->total_butir ? 'success' : 'info')
                    ->alignCenter(),
                TextColumn::make('nilai_akhir')
                    ->label('Nilai & Prediksi')
                    ->numeric(2)
                    ->placeholder('—')
                    ->description(fn (SesiPenilaian $record): ?string => $record->prediksi_peringkat)
                    ->alignCenter(),
            ])
            ->recordActions([
                Action::make('bukaLembarKerja')
                    ->label('Buka Lembar Kerja')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('primary')
                    ->url(fn (SesiPenilaian $record): string => SesiPenilaianResource::getUrl('edit', ['record' => $record], panel: 'audit')),
            ])
            ->emptyStateHeading('Belum ada sesi AMI yang ditugaskan')
            ->emptyStateDescription('LPM akan menugaskan Anda pada sesi AMI lintas fakultas/prodi saat siklus audit dimulai.')
            ->paginated([5, 10]);
    }
}
