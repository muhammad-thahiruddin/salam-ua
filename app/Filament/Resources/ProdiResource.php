<?php

namespace App\Filament\Resources;

use App\Enums\JenisUnit;
use App\Enums\Jenjang;
use App\Enums\StatusProdi;
use App\Filament\Resources\ProdiResource\Pages;
use App\Models\Prodi;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ProdiResource extends Resource
{
    protected static ?string $model = Prodi::class;

    protected static ?string $slug = 'prodis';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string | UnitEnum | null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Program Studi';

    protected static ?string $modelLabel = 'Program Studi';

    protected static ?string $pluralModelLabel = 'Program Studi';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Program Studi')
                    ->columns(2)
                    ->schema([
                        Select::make('unit_id')
                            ->label('UPPS (Fakultas / Pascasarjana)')
                            ->relationship(
                                name: 'unit',
                                titleAttribute: 'nama',
                                modifyQueryUsing: fn (Builder $query) => $query->whereIn('jenis', [
                                    JenisUnit::Fakultas->value,
                                    JenisUnit::Pascasarjana->value,
                                ]),
                            )
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('jenjang')
                            ->label('Jenjang')
                            ->options(Jenjang::class)
                            ->default(Jenjang::S1)
                            ->required()
                            ->native(false),
                        TextInput::make('kode')
                            ->label('Kode Internal')
                            ->required()
                            ->maxLength(30)
                            ->unique(ignoreRecord: true),
                        TextInput::make('kode_pddikti')
                            ->label('Kode PDDIKTI')
                            ->maxLength(30)
                            ->placeholder('Opsional'),
                        TextInput::make('nama')
                            ->label('Nama Program Studi')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('lembaga_akreditasi_id')
                            ->label('Lembaga Akreditasi')
                            ->relationship('lembagaAkreditasi', 'singkatan')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('status')
                            ->label('Status')
                            ->options(StatusProdi::class)
                            ->default(StatusProdi::Aktif)
                            ->required()
                            ->native(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')
                    ->label('Kode')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('gray'),
                TextColumn::make('nama')
                    ->label('Nama Program Studi')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Prodi $record): ?string => $record->kode_pddikti ? "PDDIKTI: {$record->kode_pddikti}" : null),
                TextColumn::make('jenjang')
                    ->label('Jenjang')
                    ->badge()
                    ->color('gray')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('unit.kode')
                    ->label('UPPS')
                    ->tooltip(fn (Prodi $record): string => $record->unit?->nama ?? '')
                    ->sortable(),
                TextColumn::make('lembagaAkreditasi.singkatan')
                    ->label('Lembaga Akreditasi')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('unit_id')
                    ->label('Fakultas / UPPS')
                    ->relationship(
                        name: 'unit',
                        titleAttribute: 'nama',
                        modifyQueryUsing: fn (Builder $query) => $query->whereIn('jenis', [
                            JenisUnit::Fakultas->value,
                            JenisUnit::Pascasarjana->value,
                        ]),
                    )
                    ->searchable()
                    ->preload(),
                SelectFilter::make('lembaga_akreditasi_id')
                    ->label('Lembaga Akreditasi')
                    ->relationship('lembagaAkreditasi', 'singkatan')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('jenjang')
                    ->label('Jenjang')
                    ->options(Jenjang::class),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(StatusProdi::class),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProdis::route('/'),
            'create' => Pages\CreateProdi::route('/create'),
            'edit' => Pages\EditProdi::route('/{record}/edit'),
        ];
    }
}
