<?php

namespace App\Filament\Resources;

use App\Enums\DomainImpor;
use App\Filament\Resources\ImporBatchResource\Pages;
use App\Filament\Resources\ImporBatchResource\RelationManagers\BarisRelationManager;
use App\Models\ImporBatch;
use App\Services\ExcelStagingService;
use App\Services\ExcelTemplateService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ImporBatchResource extends Resource
{
    protected static ?string $model = ImporBatch::class;

    protected static ?string $slug = 'impor-excel';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string | UnitEnum | null $navigationGroup = 'Data Induk';

    protected static ?string $navigationLabel = 'Impor Excel (Staging)';

    protected static ?string $modelLabel = 'Batch Impor Excel';

    protected static ?string $pluralModelLabel = 'Impor Excel (Staging)';

    protected static ?int $navigationSort = 8;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ringkasan Batch Impor')
                ->columns(3)
                ->schema([
                    TextEntry::make('domain')->label('Domain Data')->badge(),
                    TextEntry::make('nama_file')->label('Nama Berkas'),
                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'dipromosikan' => 'success',
                            'siap_promosi' => 'info',
                            'gagal' => 'danger',
                            default => 'warning',
                        }),
                    TextEntry::make('total_baris')->label('Total Baris'),
                    TextEntry::make('baris_valid')->label('Baris Valid')->color('success'),
                    TextEntry::make('baris_error')->label('Baris Error')->color('danger'),
                    TextEntry::make('pengunggah.name')->label('Diunggah Oleh')->placeholder('—'),
                    TextEntry::make('dipromosikan_pada')->label('Dipromosikan Pada')->dateTime('d M Y H:i')->placeholder('Belum dipromosikan'),
                    TextEntry::make('ringkasan_error')->label('Ringkasan Error (maks. 10 baris)')->placeholder('Tidak ada error')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('domain')->label('Domain')->badge()->color('info')->sortable(),
                TextColumn::make('nama_file')->label('Berkas')->searchable()->limit(40),
                TextColumn::make('total_baris')->label('Total')->alignCenter(),
                TextColumn::make('baris_valid')->label('Valid')->badge()->color('success')->alignCenter(),
                TextColumn::make('baris_error')->label('Error')->badge()->color(fn (int $state): string => $state > 0 ? 'danger' : 'gray')->alignCenter(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'dipromosikan' => 'Dipromosikan',
                        'siap_promosi' => 'Siap Promosi',
                        'gagal' => 'Gagal',
                        default => 'Menunggu Validasi',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'dipromosikan' => 'success',
                        'siap_promosi' => 'info',
                        'gagal' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')->label('Diunggah')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('domain')->options(DomainImpor::class),
                SelectFilter::make('status')->options([
                    'siap_promosi' => 'Siap Promosi',
                    'dipromosikan' => 'Dipromosikan',
                    'gagal' => 'Gagal',
                ]),
            ])
            ->headerActions([
                Action::make('unduh_template')
                    ->label('Unduh Template Excel')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->form([
                        Select::make('domain')
                            ->label('Pilih Domain Data')
                            ->options(DomainImpor::class)
                            ->required()
                            ->native(false),
                    ])
                    ->action(function (array $data, ExcelTemplateService $svc) {
                        $domain = $data['domain'] instanceof DomainImpor ? $data['domain'] : DomainImpor::from($data['domain']);

                        return response()->download($svc->buatFileTemplate($domain));
                    }),
                Action::make('unggah_excel')
                    ->label('Unggah & Validasi Excel')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->color('primary')
                    ->form([
                        Select::make('domain')
                            ->label('Domain Data')
                            ->options(DomainImpor::class)
                            ->required()
                            ->native(false),
                        FileUpload::make('berkas')
                            ->label('Berkas Excel (.xlsx)')
                            ->disk('local')
                            ->directory('impor-excel')
                            ->visibility('private')
                            ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                            ->maxSize(10240)
                            ->required(),
                    ])
                    ->action(function (array $data, ExcelStagingService $svc): void {
                        $domain = $data['domain'] instanceof DomainImpor ? $data['domain'] : DomainImpor::from($data['domain']);
                        $path = $data['berkas'];
                        $batch = $svc->prosesKeStaging($domain, $path, basename($path), auth()->user());

                        Notification::make()
                            ->title('Validasi Staging Selesai')
                            ->body("Total: {$batch->total_baris} baris | Valid: {$batch->baris_valid} | Error: {$batch->baris_error}.")
                            ->color($batch->baris_error > 0 ? 'warning' : 'success')
                            ->send();
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label('Rincian'),
                Action::make('promosikan')
                    ->label('Promosikan ke Data Resmi')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Promosikan Baris Valid ke Data Resmi?')
                    ->modalDescription('Seluruh baris berstatus valid akan dimasukkan atau diperbarui ke tabel resmi Data Induk.')
                    ->visible(fn (ImporBatch $record): bool => $record->status === 'siap_promosi' && $record->baris_valid > 0)
                    ->action(function (ImporBatch $record, ExcelStagingService $svc): void {
                        $jumlah = $svc->promosikan($record);
                        Notification::make()
                            ->title('Promosi Berhasil')
                            ->body("{$jumlah} baris berhasil masuk ke Data Induk resmi.")
                            ->success()
                            ->send();
                    }),
                DeleteAction::make()->visible(fn (ImporBatch $record): bool => $record->status !== 'dipromosikan'),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            BarisRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListImporBatches::route('/'),
            'view' => Pages\ViewImporBatch::route('/{record}'),
        ];
    }
}
