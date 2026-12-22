<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LogNotifikasiResource\Pages;
use App\Models\LogNotifikasi;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class LogNotifikasiResource extends Resource
{
    protected static ?string $model = LogNotifikasi::class;

    protected static ?string $slug = 'log-notifikasi';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string | UnitEnum | null $navigationGroup = 'Pengguna';

    protected static ?string $navigationLabel = 'Log Notifikasi & WA';

    protected static ?string $modelLabel = 'Log Notifikasi';

    protected static ?string $pluralModelLabel = 'Log Notifikasi & WhatsApp';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('kanal')
                    ->label('Kanal')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'whatsapp' => 'success',
                        'in_app' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('user.name')->label('Penerima')->placeholder('—')->searchable(),
                TextColumn::make('tujuan')->label('Tujuan')->searchable(),
                TextColumn::make('judul')->label('Judul')->searchable()->limit(40),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'terkirim' => 'success',
                        'simulasi_lokal' => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('respon_gateway')->label('Keterangan / Respon')->limit(45)->toggleable(),
            ])
            ->filters([
                SelectFilter::make('kanal')->options([
                    'in_app' => 'In-App (Filament)',
                    'whatsapp' => 'WhatsApp Gateway',
                    'email' => 'Email',
                ]),
                SelectFilter::make('status')->options([
                    'terkirim' => 'Terkirim',
                    'simulasi_lokal' => 'Simulasi Lokal',
                    'gagal' => 'Gagal',
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageLogNotifikasis::route('/'),
        ];
    }
}
