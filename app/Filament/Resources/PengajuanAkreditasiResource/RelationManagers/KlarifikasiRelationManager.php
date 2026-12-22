<?php

namespace App\Filament\Resources\PengajuanAkreditasiResource\RelationManagers;

use App\Models\DokumenBukti;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KlarifikasiRelationManager extends RelationManager
{
    protected static string $relationship = 'klarifikasi';

    protected static ?string $title = 'Kanal Klarifikasi Asesor & Jawaban Prodi';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('pertanyaan_asesor')->label('Pertanyaan Asesor')->disabled()->rows(2)->columnSpanFull(),
            Textarea::make('jawaban_prodi')->label('Jawaban / Klarifikasi Prodi')->required()->rows(3)->columnSpanFull(),
            Select::make('dokumen_bukti_id')
                ->label('Lampirkan Bukti Pendukung (Opsional)')
                ->options(fn () => DokumenBukti::orderByDesc('id')->pluck('judul', 'id'))
                ->searchable()
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode_butir')->label('Butir')->badge()->color('gray')->placeholder('Umum'),
                TextColumn::make('aksesAsesor.nama_asesor')->label('Asesor')->placeholder('—'),
                TextColumn::make('pertanyaan_asesor')->label('Pertanyaan')->wrap(),
                TextColumn::make('jawaban_prodi')->label('Jawaban Prodi')->placeholder('Belum dijawab')->wrap(),
                TextColumn::make('dijawab_pada')->label('Dijawab')->dateTime('d M Y H:i')->placeholder('—'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Jawab')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['dijawab_oleh'] = auth()->id();
                        $data['dijawab_pada'] = now();

                        return $data;
                    }),
            ]);
    }
}
