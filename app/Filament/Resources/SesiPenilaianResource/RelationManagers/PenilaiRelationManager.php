<?php

namespace App\Filament\Resources\SesiPenilaianResource\RelationManagers;

use App\Models\PenilaiSesi;
use App\Models\User;
use App\Services\DokumenPdfService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PenilaiRelationManager extends RelationManager
{
    protected static string $relationship = 'penilai';

    protected static ?string $title = 'Tim Auditor / Asesor (Cek Konflik Kepentingan & Jadwal)';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')
                ->label('Auditor / Asesor Internal')
                ->options(fn () => User::role(['auditor', 'asesor_internal', 'lpm', 'super_admin'])->orderBy('name')->pluck('name', 'id'))
                ->searchable()
                ->required(),
            Select::make('peran')
                ->label('Peran')
                ->options([
                    'ketua_auditor' => 'Ketua Auditor',
                    'anggota_auditor' => 'Anggota Auditor',
                    'asesor_1' => 'Asesor Simulasi 1',
                    'asesor_2' => 'Asesor Simulasi 2',
                ])
                ->default('ketua_auditor')
                ->required()
                ->native(false),
            TextInput::make('nomor_surat_tugas')
                ->label('Nomor Surat Tugas (Opsional, otomatis jika kosong)')
                ->maxLength(255)
                ->columnSpanFull(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('Nama Auditor')->weight('semibold'),
                TextColumn::make('user.unit.kode')->label('Homebase UPPS')->badge()->color('gray')->placeholder('—'),
                TextColumn::make('peran')->label('Peran')->badge()->color('info'),
                TextColumn::make('nomor_surat_tugas')->label('Nomor Surat Tugas')->placeholder('Otomatis saat cetak'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tugaskan Auditor')
                    ->visible(fn (): bool => Filament::getCurrentPanel()?->getId() === 'admin')
                    ->using(function (array $data): ?PenilaiSesi {
                        try {
                            return PenilaiSesi::create(array_merge($data, [
                                'sesi_penilaian_id' => $this->ownerRecord->id,
                            ]));
                        } catch (\DomainException $e) {
                            Notification::make()
                                ->title('Penugasan Ditolak')
                                ->body($e->getMessage())
                                ->danger()
                                ->persistent()
                                ->send();

                            $this->halt();
                        }
                    }),
            ])
            ->recordActions([
                Action::make('surat_tugas')
                    ->label('Surat Tugas PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('success')
                    ->action(fn (PenilaiSesi $record, DokumenPdfService $pdf) => $pdf->suratTugas($record)),
                DeleteAction::make()->visible(fn (): bool => Filament::getCurrentPanel()?->getId() === 'admin'),
            ]);
    }
}
