<?php

namespace App\Filament\Resources;

use App\Enums\JenisUnit;
use App\Filament\Resources\UnitResource\Pages;
use App\Models\Unit;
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
use UnitEnum;

class UnitResource extends Resource
{
    protected static ?string $model = Unit::class;

    protected static ?string $slug = 'units';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string | UnitEnum | null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Unit & UPPS';

    protected static ?string $modelLabel = 'Unit';

    protected static ?string $pluralModelLabel = 'Unit & UPPS';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Unit Organisasi')
                    ->columns(2)
                    ->schema([
                        TextInput::make('kode')
                            ->label('Kode Unit')
                            ->required()
                            ->maxLength(30)
                            ->unique(ignoreRecord: true),
                        Select::make('jenis')
                            ->label('Jenis Unit')
                            ->options(JenisUnit::class)
                            ->required()
                            ->native(false),
                        TextInput::make('nama')
                            ->label('Nama Unit')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('parent_id')
                            ->label('Unit Induk')
                            ->relationship('parent', 'nama')
                            ->searchable()
                            ->preload()
                            ->placeholder('Tidak ada (tingkat tertinggi)')
                            ->columnSpanFull(),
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
                    ->label('Nama Unit')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('jenis')
                    ->label('Jenis')
                    ->badge()
                    ->sortable(),
                TextColumn::make('parent.kode')
                    ->label('Induk')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('prodis_count')
                    ->label('Jumlah Prodi')
                    ->counts('prodis')
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('jenis')
                    ->label('Jenis Unit')
                    ->options(JenisUnit::class),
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
            'index' => Pages\ListUnits::route('/'),
            'create' => Pages\CreateUnit::route('/create'),
            'edit' => Pages\EditUnit::route('/{record}/edit'),
        ];
    }
}
