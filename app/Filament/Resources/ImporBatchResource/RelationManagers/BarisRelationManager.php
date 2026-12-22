<?php

namespace App\Filament\Resources\ImporBatchResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BarisRelationManager extends RelationManager
{
    protected static string $relationship = 'baris';

    protected static ?string $title = 'Rincian Baris Staging';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nomor_baris')->label('Baris')->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'dipromosikan' => 'success',
                        'valid' => 'info',
                        default => 'danger',
                    }),
                TextColumn::make('payload_json')
                    ->label('Data')
                    ->formatStateUsing(fn ($state): string => is_array($state) ? json_encode($state, JSON_UNESCAPED_UNICODE) : (string) $state)
                    ->wrap(),
                TextColumn::make('pesan_error')
                    ->label('Pesan Validasi')
                    ->placeholder('OK')
                    ->color('danger')
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'valid' => 'Valid',
                    'error' => 'Error',
                    'dipromosikan' => 'Dipromosikan',
                ]),
            ])
            ->defaultSort('nomor_baris');
    }
}
