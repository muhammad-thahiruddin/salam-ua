<?php

namespace App\Filament\Resources;

use App\Enums\KlasterStandar;
use App\Enums\TipeButir;
use App\Filament\Resources\ButirInstrumenResource\Pages;
use App\Models\ButirInstrumen;
use App\Models\VersiInstrumen;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ButirInstrumenResource extends Resource
{
    protected static ?string $model = ButirInstrumen::class;

    protected static ?string $slug = 'butir-instrumen';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string | UnitEnum | null $navigationGroup = 'Mesin Instrumen';

    protected static ?string $navigationLabel = 'Butir, Rubrik & Crosswalk';

    protected static ?string $modelLabel = 'Butir Instrumen';

    protected static ?string $pluralModelLabel = 'Butir Instrumen Multi-LAM';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('kriteria_instrumen_id')
                ->label('Kriteria Instrumen')
                ->relationship('kriteria', 'nama')
                ->getOptionLabelFromRecordUsing(fn ($record): string => ($record->versiInstrumen?->kode ?? '') . " · {$record->kode} — {$record->nama}")
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
            TextInput::make('kode')->label('Kode Butir')->required()->maxLength(40),
            TextInput::make('urutan')->label('Urutan')->numeric()->default(1)->required(),
            Select::make('klaster')->label('Klaster (I/P/O)')->options(KlasterStandar::class)->required()->native(false),
            TextInput::make('tahap_ppepp')->label('Tahap PPEPP')->placeholder('Penetapan / Pelaksanaan / Evaluasi / Pengendalian / Peningkatan'),
            TextInput::make('bobot')->label('Bobot')->numeric()->step(0.5)->default(0)->required(),
            Select::make('tipe_butir')->label('Tipe Penilaian')->options(TipeButir::class)->default(TipeButir::Kualitatif)->required()->native(false),
            Textarea::make('elemen')->label('Elemen / Pernyataan Butir')->required()->rows(3)->columnSpanFull(),
            Textarea::make('rumus_kuantitatif')
                ->label('Rumus Kuantitatif Otomatis (ExpressionLanguage)')
                ->rows(2)
                ->placeholder('Contoh: persen_dtps_doktor >= 50 ? 4 : (persen_dtps_doktor >= 20 ? 3 : 2)')
                ->columnSpanFull(),
            Toggle::make('is_syarat_perlu')->label('Syarat Perlu (Gatekeeper Unggul)'),
            TextInput::make('skor_minimal_syarat_perlu')->label('Skor Minimal Syarat Perlu')->numeric()->step(0.1)->default(3.0),
            Select::make('standarSpmi')
                ->label('Crosswalk Standar SPMI (Permen 39/2025)')
                ->multiple()
                ->relationship('standarSpmi', 'nama')
                ->getOptionLabelFromRecordUsing(fn ($record): string => "{$record->kode} — {$record->nama}")
                ->preload()
                ->columnSpanFull(),
            Textarea::make('bukti_diharapkan')->label('Daftar Bukti Sahih yang Diharapkan')->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kriteria.versiInstrumen.lembagaAkreditasi.singkatan')->label('LAM')->badge()->color('info'),
                TextColumn::make('kriteria.kode')->label('Kriteria')->badge()->color('gray'),
                TextColumn::make('kode')->label('Butir')->weight('semibold')->searchable()->sortable(),
                TextColumn::make('elemen')->label('Elemen Penilaian')->searchable()->limit(65)->wrap(),
                TextColumn::make('klaster')->label('I/P/O')->badge()->alignCenter(),
                TextColumn::make('bobot')->label('Bobot')->numeric(1)->alignCenter(),
                IconColumn::make('is_syarat_perlu')->label('Syarat Perlu')->boolean()->alignCenter(),
                TextColumn::make('standarSpmi.kode')->label('Crosswalk SPMI')->badge()->color('primary'),
            ])
            ->filters([
                SelectFilter::make('versi')
                    ->label('Versi Instrumen')
                    ->options(fn () => VersiInstrumen::pluck('nama', 'id'))
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('kriteria', fn ($kq) => $kq->where('versi_instrumen_id', $data['value']))
                        : $query),
                SelectFilter::make('klaster')->label('Klaster')->options(KlasterStandar::class),
                SelectFilter::make('tipe_butir')->label('Tipe')->options(TipeButir::class),
                TernaryFilter::make('is_syarat_perlu')->label('Syarat Perlu'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('id');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageButirInstrumens::route('/'),
        ];
    }
}
