<?php

namespace App\Filament\Resources\SurveiResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PertanyaanRelationManager extends RelationManager
{
    protected static string $relationship = 'pertanyaan';

    protected static ?string $title = 'Daftar Pertanyaan Survei';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')->label('Kode')->required()->maxLength(30),
            TextInput::make('urutan')->label('Urutan')->numeric()->default(1)->required(),
            TextInput::make('dimensi')->label('Dimensi / Aspek')->maxLength(100),
            Select::make('tipe')
                ->label('Tipe Jawaban')
                ->options([
                    'likert_4' => 'Skala Likert 1–4',
                    'likert_5' => 'Skala Likert 1–5',
                    'angka' => 'Angka Numerik',
                    'isian' => 'Isian Teks Bebas',
                ])
                ->default('likert_4')
                ->required()
                ->native(false),
            Textarea::make('teks')->label('Teks Pertanyaan')->required()->rows(2)->columnSpanFull(),
            Toggle::make('wajib')->label('Wajib Diisi')->default(true),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('urutan')->label('#'),
                TextColumn::make('kode')->label('Kode')->badge()->color('gray'),
                TextColumn::make('dimensi')->label('Dimensi'),
                TextColumn::make('teks')->label('Pertanyaan')->wrap(),
                TextColumn::make('tipe')->label('Tipe')->badge()->color('info'),
                IconColumn::make('wajib')->label('Wajib')->boolean()->alignCenter(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('urutan');
    }
}
