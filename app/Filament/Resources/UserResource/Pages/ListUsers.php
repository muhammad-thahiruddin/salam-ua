<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Services\ImporUserExcelService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('unduhTemplateAkun')
                ->label('Unduh Template Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn (ImporUserExcelService $svc) => response()->download($svc->buatTemplate())),

            Action::make('imporAkunExcel')
                ->label('Impor Akun Excel')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('info')
                ->modalHeading('Impor Massal Akun Pengguna (Excel .xlsx)')
                ->modalDescription('Gunakan template Excel untuk membuat/memperbarui akun GPM, Kaprodi, UPM, Dekan, dan Auditor sekaligus. Email yang sudah ada akan diperbarui peran & afiliasinya.')
                ->form([
                    FileUpload::make('file_excel')
                        ->label('Berkas Excel (.xlsx)')
                        ->disk('local')
                        ->directory('impor-users')
                        ->visibility('private')
                        ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                        ->required(),
                    TextInput::make('password_default')
                        ->label('Kata Sandi Default (untuk baris baru yang kolom password-nya kosong)')
                        ->default('SalamUA2026!')
                        ->minLength(8)
                        ->required(),
                ])
                ->action(function (array $data, ImporUserExcelService $svc): void {
                    $fullPath = Storage::disk('local')->path($data['file_excel']);
                    $hasil = $svc->imporDariFile($fullPath, $data['password_default'] ?: 'SalamUA2026!');

                    $ringkasan = "Dibuat: {$hasil['dibuat']} · Diperbarui: {$hasil['diperbarui']} · Dilewati: {$hasil['dilewati']}";
                    if ($hasil['pesan_error'] !== []) {
                        $ringkasan .= "\n" . implode(' | ', $hasil['pesan_error']);
                    }

                    Notification::make()
                        ->title('Impor Akun Pengguna Selesai')
                        ->body($ringkasan)
                        ->color($hasil['dilewati'] > 0 ? 'warning' : 'success')
                        ->persistent($hasil['dilewati'] > 0)
                        ->send();
                }),

            CreateAction::make(),
        ];
    }
}
