<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LembagaAkreditasiResource\Pages;
use App\Models\LembagaAkreditasi;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class LembagaAkreditasiResource extends Resource
{
    protected static ?string $model = LembagaAkreditasi::class;

    protected static ?string $slug = 'lembaga-akreditasi';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string | UnitEnum | null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Lembaga Akreditasi';

    protected static ?string $modelLabel = 'Lembaga Akreditasi';

    protected static ?string $pluralModelLabel = 'Lembaga Akreditasi';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'singkatan';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Lembaga Akreditasi (LAM / BAN-PT)')
                    ->columns(2)
                    ->schema([
                        TextInput::make('kode')
                            ->label('Kode')
                            ->required()
                            ->maxLength(30)
                            ->unique(ignoreRecord: true),
                        TextInput::make('singkatan')
                            ->label('Singkatan')
                            ->required()
                            ->maxLength(50),
                        TextInput::make('nama')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('website')
                            ->label('Website Resmi')
                            ->url()
                            ->maxLength(255)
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
                TextColumn::make('singkatan')
                    ->label('Singkatan')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                TextColumn::make('nama')
                    ->label('Nama Lengkap')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('prodis_count')
                    ->label('Jumlah Prodi')
                    ->counts('prodis')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('website')
                    ->label('Website')
                    ->placeholder('—')
                    ->url(fn (?string $state): ?string => $state, shouldOpenInNewTab: true)
                    ->toggleable(),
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
            ->defaultSort('singkatan');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLembagaAkreditasis::route('/'),
            'create' => Pages\CreateLembagaAkreditasi::route('/create'),
            'edit' => Pages\EditLembagaAkreditasi::route('/{record}/edit'),
        ];
    }
}
