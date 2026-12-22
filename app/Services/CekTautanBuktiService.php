<?php

namespace App\Services;

use App\Enums\TipePenyimpananBukti;
use App\Models\VersiBukti;
use Illuminate\Support\Facades\Http;

class CekTautanBuktiService
{
    public function periksa(VersiBukti $versi): string
    {
        if ($versi->tipe_penyimpanan !== TipePenyimpananBukti::GoogleDrive || blank($versi->url_eksternal)) {
            return 'belum_dicek';
        }

        $status = 'rusak';

        try {
            $resp = Http::timeout(8)->withOptions(['allow_redirects' => true])->head($versi->url_eksternal);
            if ($resp->successful()) {
                $status = 'aktif';
            } else {
                $getResp = Http::timeout(8)->withOptions(['allow_redirects' => true])->get($versi->url_eksternal);
                if ($getResp->successful()) {
                    $status = 'aktif';
                }
            }
        } catch (\Throwable) {
            $status = 'rusak';
        }

        $versi->update([
            'status_tautan' => $status,
            'terakhir_dicek_pada' => now(),
        ]);

        return $status;
    }
}
