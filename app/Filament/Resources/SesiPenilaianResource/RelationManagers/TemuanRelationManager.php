<?php

namespace App\Filament\Resources\SesiPenilaianResource\RelationManagers;

use App\Enums\KategoriTemuan;
use App\Enums\StatusTemuan;
use App\Models\ButirInstrumen;
use App\Models\StandarSpmi;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TemuanRelationManager extends RelationManager
{
    protected static string $relationship = 'temuan';

    protected static ?string $title = 'Temuan Audit & Permintaan Tindakan Koreksi (PTK)';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('kategori')
                ->label('Kategori Temuan')
                ->options(KategoriTemuan::class)
                ->default(KategoriTemuan::KtsMinor)
                ->required()
                ->native(false),
            Select::make('status')
                ->label('Status')
                ->options(StatusTemuan::class)
                ->default(StatusTemuan::Draf)
                ->required()
                ->native(false),
            Select::make('butir_instrumen_id')
                ->label('Butir Instrumen Terkait')
                ->options(fn () => ButirInstrumen::whereHas('kriteria', fn ($q) => $q->where('versi_instrumen_id', $this->ownerRecord->versi_instrumen_id))
                    ->orderBy('urutan')
                    ->get()
                    ->mapWithKeys(fn ($b) => [$b->id => "[{$b->kode}] " . str($b->elemen)->limit(70)]))
                ->searchable(),
            Select::make('standar_spmi_id')
                ->label('Standar SPMI Terkait')
                ->options(fn () => StandarSpmi::orderBy('urutan')->get()->mapWithKeys(fn ($s) => [$s->id => "{$s->kode} — {$s->nama}"]))
                ->searchable(),
            Textarea::make('uraian_temuan')->label('Uraian Temuan (KTS / OB / Rekomendasi)')->required()->rows(3)->columnSpanFull(),
            Textarea::make('akar_masalah')->label('Akar Masalah (diisi Prodi)')->rows(2)->columnSpanFull(),
            Textarea::make('rencana_perbaikan')->label('Rencana Tindakan Koreksi / PTK')->rows(2)->columnSpanFull(),
            TextInput::make('penanggung_jawab')->label('Penanggung Jawab'),
            DatePicker::make('tenggat_perbaikan')->label('Tenggat Perbaikan')->native(false),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode_temuan')->label('Kode')->badge()->color('gray'),
                TextColumn::make('kategori')->label('Kategori')->badge(),
                TextColumn::make('butir.kode')->label('Butir')->placeholder('—'),
                TextColumn::make('uraian_temuan')->label('Uraian Temuan')->limit(60)->wrap(),
                TextColumn::make('tenggat_perbaikan')->label('Tenggat')->date('d M Y')->placeholder('—'),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->headerActions([CreateAction::make()->label('Catat Temuan')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
