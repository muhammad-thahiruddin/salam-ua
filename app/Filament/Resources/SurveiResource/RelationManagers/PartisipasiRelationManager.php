<?php

namespace App\Filament\Resources\SurveiResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PartisipasiRelationManager extends RelationManager
{
    protected static string $relationship = 'partisipasi';

    protected static ?string $title = 'Log Partisipasi (Hanya Status Pengisian — Tanpa Jawaban)';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode_responden')->label('NIM / NIDN / Email')->searchable(),
                TextColumn::make('prodi.kode')->label('Prodi')->badge()->color('gray')->placeholder('—'),
                TextColumn::make('token_bukti')->label('Token Bukti QR')->copyable(),
                TextColumn::make('selesai_pada')->label('Selesai Mengisi')->dateTime('d M Y H:i')->sortable(),
            ])
            ->defaultSort('selesai_pada', 'desc');
    }
}
