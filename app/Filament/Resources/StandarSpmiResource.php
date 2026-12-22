<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StandarSpmiResource\Pages;
use App\Models\StandarSpmi;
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
use Filament\Tables\Table;
use UnitEnum;

class StandarSpmiResource extends Resource
{
    protected static ?string $model = StandarSpmi::class;

    protected static ?string $slug = 'standar-spmi';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string | UnitEnum | null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Standar SPMI (16 Standar)';

    protected static ?string $modelLabel = 'Standar SPMI';

    protected static ?string $pluralModelLabel = 'Standar SPMI';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')
                ->label('Kode Standar')
                ->required()
                ->maxLength(30)
                ->unique(ignoreRecord: true),
            TextInput::make('urutan')
                ->label('Urutan')
                ->numeric()
                ->default(1)
                ->required(),
            Select::make('darma')
                ->label('Darma / Kelompok Utama')
                ->options([
                    'Pendidikan' => 'Pendidikan',
                    'Penelitian' => 'Penelitian',
                    'PkM' => 'PkM',
                    'Tambahan' => 'Tambahan (BAB III)',
                ])
                ->required()
                ->native(false),
            Select::make('kelompok')
                ->label('Klaster Standar')
                ->options([
                    'Luaran' => 'Luaran',
                    'Proses' => 'Proses',
                    'Masukan' => 'Masukan',
                    'Diferensiasi' => 'Diferensiasi Misi',
                    'Suplemen' => 'Suplemen Rumpun',
                ])
                ->required()
                ->native(false),
            TextInput::make('nama')
                ->label('Nama Standar')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            TextInput::make('pasal_rujukan')
                ->label('Pasal Rujukan Permen 39/2025')
                ->maxLength(255)
                ->columnSpanFull(),
            Textarea::make('deskripsi')
                ->label('Deskripsi')
                ->rows(3)
                ->columnSpanFull(),
            Toggle::make('aktif')
                ->label('Aktif')
                ->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')
                    ->label('Kode')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('darma')
                    ->label('Darma')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('kelompok')
                    ->label('Klaster')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Luaran' => 'success',
                        'Proses' => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('nama')
                    ->label('Nama Standar')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('pasal_rujukan')
                    ->label('Rujukan')
                    ->toggleable(),
                TextColumn::make('dokumen_bukti_count')
                    ->label('Bukti Tertaut')
                    ->counts('dokumenBukti')
                    ->alignCenter(),
                IconColumn::make('aktif')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('darma')
                    ->options([
                        'Pendidikan' => 'Pendidikan',
                        'Penelitian' => 'Penelitian',
                        'PkM' => 'PkM',
                        'Tambahan' => 'Tambahan',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('urutan');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageStandarSpmis::route('/'),
        ];
    }
}
