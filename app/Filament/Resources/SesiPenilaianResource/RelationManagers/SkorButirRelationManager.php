<?php

namespace App\Filament\Resources\SesiPenilaianResource\RelationManagers;

use App\Models\DokumenBukti;
use App\Models\KriteriaInstrumen;
use App\Models\SkorButir;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SkorButirRelationManager extends RelationManager
{
    protected static string $relationship = 'skorButir';

    protected static ?string $title = 'Lembar Kerja Penilaian Butir (Evaluasi Diri & Auditor)';

    public function form(Schema $schema): Schema
    {
        $isUnitPanel = Filament::getCurrentPanel()?->getId() === 'unit';

        return $schema->components([
            Placeholder::make('info_butir')
                ->label('Butir Instrumen')
                ->content(fn (SkorButir $r): string => "[{$r->butir?->kode}] {$r->butir?->elemen}")
                ->columnSpanFull(),
            Placeholder::make('info_rubrik')
                ->label('Panduan Rubrik (4 = Sangat Baik · 3 = Baik/Unggul · 2 = Cukup · 1 = Kurang)')
                ->content(function (SkorButir $r): string {
                    $rubrik = $r->butir?->rubrik_json ?? [];
                    if ($rubrik === []) {
                        return 'Skala 1–4 (atau 3–4 untuk Melampaui SN Dikti).';
                    }

                    return collect($rubrik)->map(fn ($v, $k) => "Skor {$k}: {$v}")->implode(' | ');
                })
                ->columnSpanFull(),
            Placeholder::make('info_otomatis')
                ->label('Skor Otomatis dari Data Induk (Snapshot TS)')
                ->content(fn (SkorButir $r): string => $r->skor_otomatis !== null
                    ? (string) $r->skor_otomatis . ' (rumus: ' . ($r->butir?->rumus_kuantitatif ?? '-') . ')'
                    : 'Tidak menggunakan rumus otomatis / Snapshot belum ditautkan')
                ->columnSpanFull(),
            TextInput::make('skor_mandiri')
                ->label('Skor Mandiri (Evaluasi Diri Prodi, 1–4)')
                ->numeric()
                ->minValue(0)
                ->maxValue(4)
                ->step(0.5),
            TextInput::make('skor_auditor')
                ->label('Skor Auditor / Asesor (1–4)')
                ->numeric()
                ->minValue(0)
                ->maxValue(4)
                ->step(0.5)
                ->disabled($isUnitPanel),
            Toggle::make('is_na')
                ->label('Belum Berlaku (N/A — khusus prodi baru tanpa mhs/lulusan)')
                ->live()
                ->columnSpanFull(),
            TextInput::make('alasan_na')
                ->label('Alasan N/A')
                ->visible(fn (Get $get): bool => (bool) $get('is_na'))
                ->required(fn (Get $get): bool => (bool) $get('is_na'))
                ->columnSpanFull(),
            Select::make('dokumenBukti')
                ->label('Tautkan Bukti Sahih dari Bank Bukti')
                ->multiple()
                ->relationship(
                    name: 'dokumenBukti',
                    titleAttribute: 'judul',
                    modifyQueryUsing: fn (Builder $q) => $this->ownerRecord->prodi
                        ? DokumenBukti::berlakuUntukProdi($this->ownerRecord->prodi)
                        : $q
                )
                ->getOptionLabelFromRecordUsing(fn (DokumenBukti $b): string => "{$b->kode_bukti} — {$b->judul} ({$b->status_validasi->getLabel()})")
                ->searchable()
                ->preload()
                ->columnSpanFull(),
            Textarea::make('catatan_prodi')->label('Penjelasan / Evaluasi Diri Prodi')->rows(2)->columnSpanFull(),
            Textarea::make('daftar_tilik')->label('Daftar Tilik Visitasi (Auditor)')->rows(2)->disabled($isUnitPanel)->columnSpanFull(),
            Textarea::make('catatan_auditor')->label('Catatan Penilaian Auditor')->rows(2)->disabled($isUnitPanel)->columnSpanFull(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $q) => $q->with(['butir.kriteria', 'dokumenBukti']))
            ->columns([
                TextColumn::make('butir.kriteria.kode')->label('Krit.')->badge()->color('gray'),
                TextColumn::make('butir.kode')->label('Butir')->weight('semibold')->searchable(),
                TextColumn::make('butir.elemen')->label('Elemen Penilaian')->limit(55)->wrap()->searchable(),
                IconColumn::make('butir.is_syarat_perlu')->label('Syarat')->boolean()->alignCenter(),
                TextColumn::make('skor_otomatis')->label('Auto')->placeholder('—')->alignCenter()->color('info'),
                TextColumn::make('skor_mandiri')->label('Prodi')->placeholder('—')->alignCenter(),
                TextColumn::make('skor_auditor')
                    ->label('Auditor')
                    ->placeholder('—')
                    ->badge()
                    ->color(fn (?string $state, SkorButir $r): string => match (true) {
                        $r->is_na => 'gray',
                        $state === null => 'gray',
                        (float) $state >= 3.0 => 'success',
                        (float) $state >= 2.0 => 'warning',
                        default => 'danger',
                    })
                    ->formatStateUsing(fn (?string $state, SkorButir $r): string => $r->is_na ? 'N/A' : ($state ?? '—'))
                    ->alignCenter(),
                TextColumn::make('dokumen_bukti_count')->label('Bukti')->counts('dokumenBukti')->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('kriteria')
                    ->label('Kriteria')
                    ->options(fn () => KriteriaInstrumen::where('versi_instrumen_id', $this->ownerRecord->versi_instrumen_id)->orderBy('urutan')->pluck('nama', 'id'))
                    ->query(fn (Builder $q, array $data) => filled($data['value'] ?? null)
                        ? $q->whereHas('butir', fn ($bq) => $bq->where('kriteria_instrumen_id', $data['value']))
                        : $q),
                TernaryFilter::make('syarat_perlu')
                    ->label('Syarat Perlu')
                    ->queries(
                        true: fn (Builder $q) => $q->whereHas('butir', fn ($bq) => $bq->where('is_syarat_perlu', true)),
                        false: fn (Builder $q) => $q->whereHas('butir', fn ($bq) => $bq->where('is_syarat_perlu', false)),
                    ),
                TernaryFilter::make('sudah_dinilai')
                    ->label('Skor Auditor')
                    ->queries(
                        true: fn (Builder $q) => $q->whereNotNull('skor_auditor'),
                        false: fn (Builder $q) => $q->whereNull('skor_auditor')->where('is_na', false),
                    ),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Nilai')
                    ->mutateFormDataUsing(function (array $data): array {
                        if (Filament::getCurrentPanel()?->getId() !== 'unit') {
                            $data['dinilai_oleh'] = auth()->id();
                        }

                        return $data;
                    }),
            ])
            ->defaultSort('id')
            ->paginated([15, 25, 50, 100]);
    }
}
