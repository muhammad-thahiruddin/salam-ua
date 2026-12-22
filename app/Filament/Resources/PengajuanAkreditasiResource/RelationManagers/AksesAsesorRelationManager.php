<?php

namespace App\Filament\Resources\PengajuanAkreditasiResource\RelationManagers;

use App\Models\AksesAsesor;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AksesAsesorRelationManager extends RelationManager
{
    protected static string $relationship = 'aksesAsesor';

    protected static ?string $title = 'Tautan Akses Asesor Eksternal (Berbatas Waktu & Log Akses)';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama_asesor')->label('Nama Asesor LAM')->required()->maxLength(255),
            TextInput::make('instansi')->label('Instansi / Perguruan Tinggi Asesor')->maxLength(255),
            TextInput::make('email')->label('Email Asesor')->email()->maxLength(255),
            TextInput::make('kode_pin')->label('PIN Akses (6 digit — otomatis jika kosong)')->maxLength(12),
            DateTimePicker::make('berlaku_mulai')->label('Berlaku Mulai')->default(now())->required()->native(false),
            DateTimePicker::make('berlaku_sampai')->label('Berlaku Sampai')->default(now()->addDays(14))->required()->after('berlaku_mulai')->native(false),
            Toggle::make('izinkan_unduh')->label('Izinkan Asesor Mengunduh Berkas')->default(false),
            Toggle::make('aktif')->label('Akses Aktif')->default(true),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_asesor')->label('Asesor')->weight('semibold')->description(fn (AksesAsesor $r): string => $r->instansi ?? ''),
                TextColumn::make('kode_pin')->label('PIN')->badge()->color('warning')->copyable(),
                TextColumn::make('berlaku_sampai')->label('Berlaku s.d.')->dateTime('d M Y H:i'),
                TextColumn::make('logs_count')->label('Log Akses')->counts('logs')->badge()->color('info')->alignCenter(),
                IconColumn::make('setuju_kerahasiaan_pada')->label('NDA')->boolean()->alignCenter(),
                IconColumn::make('aktif')->label('Aktif')->boolean()->alignCenter(),
            ])
            ->headerActions([
                CreateAction::make()->label('Buat Akses Asesor'),
            ])
            ->recordActions([
                Action::make('buka_portal')
                    ->label('Buka Portal')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('success')
                    ->url(fn (AksesAsesor $r): string => $r->urlPortal(), shouldOpenInNewTab: true),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
