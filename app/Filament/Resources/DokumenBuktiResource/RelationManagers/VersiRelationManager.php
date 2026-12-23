<?php

namespace App\Filament\Resources\DokumenBuktiResource\RelationManagers;

use App\Enums\TipePenyimpananBukti;
use App\Models\VersiBukti;
use App\Services\CekTautanBuktiService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VersiRelationManager extends RelationManager
{
    protected static string $relationship = 'versi';

    protected static ?string $title = 'Riwayat Versi Berkas / Tautan';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('tipe_penyimpanan')
                ->label('Mode Penyimpanan')
                ->options(TipePenyimpananBukti::class)
                ->default(TipePenyimpananBukti::Upload)
                ->live()
                ->required()
                ->native(false),
            FileUpload::make('path_file')
                ->label('Unggah Berkas Baru (maks. 20 MB)')
                ->disk('local')
                ->directory('bank-bukti')
                ->visibility('private')
                ->maxSize(20480)
                ->visible(fn (Get $get): bool => ($get('tipe_penyimpanan') instanceof TipePenyimpananBukti ? $get('tipe_penyimpanan')->value : $get('tipe_penyimpanan')) === TipePenyimpananBukti::Upload->value)
                ->required(fn (Get $get): bool => ($get('tipe_penyimpanan') instanceof TipePenyimpananBukti ? $get('tipe_penyimpanan')->value : $get('tipe_penyimpanan')) === TipePenyimpananBukti::Upload->value),
            TextInput::make('url_eksternal')
                ->label('Tautan Google Drive / Eksternal')
                ->url()
                ->visible(fn (Get $get): bool => ($get('tipe_penyimpanan') instanceof TipePenyimpananBukti ? $get('tipe_penyimpanan')->value : $get('tipe_penyimpanan')) === TipePenyimpananBukti::GoogleDrive->value)
                ->required(fn (Get $get): bool => ($get('tipe_penyimpanan') instanceof TipePenyimpananBukti ? $get('tipe_penyimpanan')->value : $get('tipe_penyimpanan')) === TipePenyimpananBukti::GoogleDrive->value),
            TextInput::make('catatan_perubahan')
                ->label('Catatan Revisi')
                ->required()
                ->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nomor_versi')->label('Versi')->prefix('v')->badge()->color('primary'),
                TextColumn::make('tipe_penyimpanan')->label('Mode')->badge(),
                TextColumn::make('catatan_perubahan')->label('Catatan Perubahan')->wrap(),
                TextColumn::make('status_tautan')
                    ->label('Status Tautan')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'aktif' => 'success',
                        'rusak' => 'danger',
                        default => 'gray',
                    }),
                IconColumn::make('is_aktif')->label('Aktif')->boolean()->alignCenter(),
                TextColumn::make('created_at')->label('Diunggah')->dateTime('d M Y H:i'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Unggah Versi Baru')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['is_aktif'] = true;
                        $data['diunggah_oleh'] = auth()->id();

                        return $data;
                    }),
            ])
            ->recordActions([
                Action::make('lihat_versi')
                    ->label('Lihat Berkas')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('primary')
                    ->visible(fn (VersiBukti $record): bool => filled($record->path_file) || filled($record->url_eksternal))
                    ->url(fn (VersiBukti $record): string => route('dokumen-bukti.berkas', ['bukti' => $record->dokumen_bukti_id, 'versi' => $record->id]))
                    ->openUrlInNewTab(),
                Action::make('cek_tautan')
                    ->label('Cek Tautan')
                    ->icon(Heroicon::OutlinedLink)
                    ->visible(fn (VersiBukti $r): bool => $r->tipe_penyimpanan === TipePenyimpananBukti::GoogleDrive)
                    ->action(function (VersiBukti $record, CekTautanBuktiService $svc): void {
                        $status = $svc->periksa($record);
                        Notification::make()
                            ->title($status === 'aktif' ? 'Tautan Aktif' : 'Tautan Rusak')
                            ->color($status === 'aktif' ? 'success' : 'danger')
                            ->send();
                    }),
            ])
            ->defaultSort('nomor_versi', 'desc');
    }
}
