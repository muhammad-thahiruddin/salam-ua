<?php

namespace App\Filament\Resources\DokumenBuktiResource\Pages;

use App\Enums\TipePenyimpananBukti;
use App\Filament\Resources\DokumenBuktiResource;
use App\Models\VersiBukti;
use Filament\Resources\Pages\CreateRecord;

class CreateDokumenBukti extends CreateRecord
{
    protected static string $resource = DokumenBuktiResource::class;

    /** @var array<string, mixed> */
    protected array $versiAwal = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->versiAwal = [
            'tipe_penyimpanan' => $data['v1_tipe_penyimpanan'] ?? TipePenyimpananBukti::Upload->value,
            'path_file' => $data['v1_path_file'] ?? null,
            'url_eksternal' => $data['v1_url_eksternal'] ?? null,
            'catatan_perubahan' => $data['v1_catatan_perubahan'] ?? 'Unggahan awal',
        ];

        unset(
            $data['v1_tipe_penyimpanan'],
            $data['v1_path_file'],
            $data['v1_url_eksternal'],
            $data['v1_catatan_perubahan'],
        );

        $data['diunggah_oleh'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        if (filled($this->versiAwal['path_file']) || filled($this->versiAwal['url_eksternal'])) {
            VersiBukti::create([
                'dokumen_bukti_id' => $this->record->id,
                'nomor_versi' => 1,
                'tipe_penyimpanan' => $this->versiAwal['tipe_penyimpanan'],
                'path_file' => $this->versiAwal['path_file'],
                'url_eksternal' => $this->versiAwal['url_eksternal'],
                'catatan_perubahan' => $this->versiAwal['catatan_perubahan'],
                'diunggah_oleh' => auth()->id(),
                'is_aktif' => true,
            ]);
        }
    }
}
