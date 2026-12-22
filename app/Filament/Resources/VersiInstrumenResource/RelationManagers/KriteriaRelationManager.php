<?php

namespace App\Filament\Resources\VersiInstrumenResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KriteriaRelationManager extends RelationManager
{
    protected static string $relationship = 'kriteria';

    protected static ?string $title = 'Struktur Kriteria & Ambang Kunci';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')->label('Kode Kriteria')->required()->maxLength(30),
            TextInput::make('urutan')->label('Urutan')->numeric()->default(1)->required(),
            TextInput::make('nama')->label('Nama Kriteria')->required()->maxLength(255)->columnSpanFull(),
            TextInput::make('bobot_total')->label('Bobot Total')->numeric()->default(0),
            TextInput::make('syarat_rerata_minimal')->label('Syarat Rerata Minimal (mis. 3.20)')->numeric()->step(0.01),
            TextInput::make('syarat_semua_butir_minimal')->label('Syarat Min. Tiap Butir (mis. 3.00)')->numeric()->step(0.01),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')->label('Kode')->badge()->color('gray'),
                TextColumn::make('nama')->label('Nama Kriteria')->wrap(),
                TextColumn::make('butir_count')->label('Butir')->counts('butir')->alignCenter(),
                TextColumn::make('bobot_total')->label('Bobot')->numeric(1)->alignCenter(),
                TextColumn::make('syarat_rerata_minimal')->label('Min. Rerata')->placeholder('—')->badge()->color('warning')->alignCenter(),
                TextColumn::make('syarat_semua_butir_minimal')->label('Min. Butir')->placeholder('—')->badge()->color('danger')->alignCenter(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('urutan');
    }
}
