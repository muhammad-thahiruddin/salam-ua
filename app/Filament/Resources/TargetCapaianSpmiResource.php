<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TargetCapaianSpmiResource\Pages;
use App\Models\DokumenBukti;
use App\Models\TargetCapaianSpmi;
use App\Support\ScopeAksesUnit;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class TargetCapaianSpmiResource extends Resource
{
    protected static ?string $model = TargetCapaianSpmi::class;

    protected static ?string $slug = 'target-capaian-spmi';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCheckCircle;

    protected static string | UnitEnum | null $navigationGroup = 'PPEPP / SPMI';

    protected static ?string $navigationLabel = 'Target & Monev Capaian';

    protected static ?string $modelLabel = 'Target & Capaian SPMI';

    protected static ?string $pluralModelLabel = 'Target & Monev Capaian SPMI';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['standarSpmi', 'prodi']);

        if (Filament::getCurrentPanel()?->getId() === 'unit') {
            return ScopeAksesUnit::terapkanPadaProdi($query);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('standar_spmi_id')
                ->label('Standar SPMI')
                ->relationship('standarSpmi', 'nama')
                ->getOptionLabelFromRecordUsing(fn ($record): string => "{$record->kode} — {$record->nama}")
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
            Select::make('prodi_id')
                ->label('Program Studi (Kosongkan untuk Target Universitas)')
                ->relationship('prodi', 'nama', fn (Builder $query) => ScopeAksesUnit::opsiProdiQuery($query))
                ->searchable()
                ->preload(),
            TextInput::make('tahun')->label('Tahun')->numeric()->default((int) now()->year)->required(),
            TextInput::make('indikator')->label('Indikator Kinerja')->required()->maxLength(255)->columnSpanFull(),
            TextInput::make('target_nilai')->label('Target')->numeric()->step(0.01)->required(),
            TextInput::make('capaian_nilai')->label('Capaian Aktual')->numeric()->step(0.01),
            TextInput::make('satuan')->label('Satuan (%, orang, Rp, skor)')->maxLength(40),
            Select::make('dokumen_bukti_id')
                ->label('Bukti Capaian (Bank Bukti)')
                ->options(fn () => DokumenBukti::orderByDesc('id')->pluck('judul', 'id'))
                ->searchable(),
            Textarea::make('catatan')->label('Catatan Evaluasi & Tindak Lanjut')->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('standarSpmi.kode')->label('Standar')->badge()->color('gray')->sortable(),
                TextColumn::make('prodi.kode')->label('Unit/Prodi')->placeholder('Univ')->badge()->color('info'),
                TextColumn::make('tahun')->label('Tahun')->sortable(),
                TextColumn::make('indikator')->label('Indikator')->searchable()->wrap(),
                TextColumn::make('target_nilai')->label('Target')->alignEnd(),
                TextColumn::make('capaian_nilai')->label('Capaian')->placeholder('—')->alignEnd(),
                TextColumn::make('status_monev')
                    ->label('Monev')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'melampaui' => 'Melampaui',
                        'tercapai' => 'Tercapai',
                        'belum_tercapai' => 'Belum Tercapai',
                        default => 'Belum Dilaporkan',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'melampaui' => 'success',
                        'tercapai' => 'info',
                        'belum_tercapai' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status_monev')->options([
                    'melampaui' => 'Melampaui',
                    'tercapai' => 'Tercapai',
                    'belum_tercapai' => 'Belum Tercapai',
                    'belum_dilaporkan' => 'Belum Dilaporkan',
                ]),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('tahun', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageTargetCapaianSpmis::route('/')];
    }
}
