<?php

namespace App\Filament\Resources;

use App\Enums\DomainImpor;
use App\Filament\Resources\KonfigurasiKonektorResource\Pages;
use App\Models\KonfigurasiKonektor;
use BackedEnum;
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
use Filament\Tables\Table;
use UnitEnum;

class KonfigurasiKonektorResource extends Resource
{
    protected static ?string $model = KonfigurasiKonektor::class;

    protected static ?string $slug = 'konfigurasi-konektor';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string | UnitEnum | null $navigationGroup = 'Data Induk';

    protected static ?string $navigationLabel = 'Konektor & Fallback';

    protected static ?string $modelLabel = 'Konfigurasi Konektor';

    protected static ?string $pluralModelLabel = 'Konfigurasi Konektor';

    protected static ?int $navigationSort = 9;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('domain')
                ->label('Domain Data')
                ->options(DomainImpor::class)
                ->disabledOn('edit')
                ->required(),
            TextInput::make('unit_pemilik')
                ->label('Unit Pemilik Data')
                ->required()
                ->maxLength(255),
            Select::make('sumber_aktif')
                ->label('Sumber Aktif')
                ->options([
                    'api' => 'API Otomatis (SIAKAD / SISTER / Feeder / SINTA)',
                    'excel' => 'Impor Excel (Staging)',
                    'manual' => 'Input Manual',
                ])
                ->required()
                ->native(false),
            Toggle::make('fallback_otomatis')
                ->label('Izinkan Fallback ke Excel / Manual jika API gagal')
                ->default(true),
            TextInput::make('endpoint_api')
                ->label('URL Endpoint API (Opsional)')
                ->url()
                ->placeholder('Diisi saat integrasi API kampus siap')
                ->columnSpanFull(),
            Textarea::make('catatan')
                ->label('Catatan')
                ->rows(3)
                ->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_tampilan')
                    ->label('Domain Data')
                    ->weight('semibold')
                    ->searchable(),
                TextColumn::make('unit_pemilik')
                    ->label('Unit Pemilik')
                    ->searchable(),
                TextColumn::make('sumber_aktif')
                    ->label('Sumber Aktif')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'api' => 'API Otomatis',
                        'excel' => 'Impor Excel',
                        default => 'Input Manual',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'api' => 'success',
                        'excel' => 'info',
                        default => 'gray',
                    }),
                IconColumn::make('fallback_otomatis')
                    ->label('Fallback')
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('sinkron_terakhir')
                    ->label('Sinkron Terakhir')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Belum pernah'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageKonfigurasiKonektors::route('/'),
        ];
    }
}
