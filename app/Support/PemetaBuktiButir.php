<?php

namespace App\Support;

use App\Enums\CakupanBukti;
use App\Enums\KerahasiaanBukti;
use App\Enums\StatusValidasiBukti;
use App\Enums\TipePenyimpananBukti;
use App\Models\ButirInstrumen;
use App\Models\DokumenBukti;
use App\Models\Prodi;
use App\Models\TagButirBukti;
use App\Models\VersiBukti;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PemetaBuktiButir
{
    /**
     * Saring dokumen bukti yang cocok untuk suatu butir LAM melalui 3 sumber:
     * 1) Tag langsung kode butir LAM (tag_butir_bukti)
     * 2) Crosswalk Standar SPMI (dokumen_bukti_standar_spmi ∩ butir_standar_spmi)
     * 3) Tautan langsung pada Lembar Kerja Sesi AMI/Simulasi (skor_butir_bukti)
     *
     * @param  Collection<int, DokumenBukti>  $semuaBukti
     * @param  array<int, int>  $buktiIdsDariSkorButir
     * @return Collection<int, DokumenBukti>
     */
    public static function saringUntukButir(
        Collection $semuaBukti,
        ButirInstrumen $butir,
        int $lembagaAkreditasiId,
        array $buktiIdsDariSkorButir = [],
    ): Collection {
        $stdIds = $butir->standarSpmi->pluck('id')->all();

        return $semuaBukti->filter(function (DokumenBukti $bukti) use ($butir, $lembagaAkreditasiId, $stdIds, $buktiIdsDariSkorButir): bool {
            $viaTag = $bukti->tagButir->contains(
                fn ($tag): bool => (int) $tag->lembaga_akreditasi_id === $lembagaAkreditasiId
                    && strcasecmp(trim((string) $tag->kode_butir), trim((string) $butir->kode)) === 0
            );

            if ($viaTag) {
                return true;
            }

            if ($buktiIdsDariSkorButir !== [] && in_array((int) $bukti->id, $buktiIdsDariSkorButir, true)) {
                return true;
            }

            return $stdIds !== [] && $bukti->standarSpmi->whereIn('id', $stdIds)->isNotEmpty();
        })->values();
    }

    /**
     * Buat dokumen baru di Bank Bukti beserta Versi 1, lalu tautkan langsung ke butir LAM
     * dan Standar SPMI crosswalk-nya dalam satu transaksi.
     *
     * @param  array<string, mixed>  $data
     */
    public static function unggahDanTautkanUntukButir(Prodi $prodi, ButirInstrumen $butir, array $data): DokumenBukti
    {
        return DB::transaction(function () use ($prodi, $butir, $data): DokumenBukti {
            $cakupanVal = $data['cakupan'] ?? CakupanBukti::Prodi->value;
            $cakupan = $cakupanVal instanceof CakupanBukti ? $cakupanVal : CakupanBukti::from((string) $cakupanVal);

            $ajukan = (bool) ($data['ajukan_sekarang'] ?? true);

            $dokumen = DokumenBukti::create([
                'judul' => $data['judul'],
                'kategori' => $data['kategori'],
                'cakupan' => $cakupan,
                'unit_id' => $cakupan === CakupanBukti::Universitas ? null : $prodi->unit_id,
                'prodi_id' => $cakupan === CakupanBukti::Prodi ? $prodi->id : null,
                'tahun' => (int) ($data['tahun'] ?? now()->year),
                'kerahasiaan' => KerahasiaanBukti::Asesor,
                'status_validasi' => $ajukan ? StatusValidasiBukti::DiajukanGpm : StatusValidasiBukti::Draf,
                'diunggah_oleh' => auth()->id(),
                'deskripsi' => $data['keterangan'] ?? null,
            ]);

            $tipeVal = $data['tipe_penyimpanan'] ?? TipePenyimpananBukti::Upload->value;
            $tipe = $tipeVal instanceof TipePenyimpananBukti ? $tipeVal : TipePenyimpananBukti::from((string) $tipeVal);

            if (filled($data['path_file'] ?? null) || filled($data['url_eksternal'] ?? null)) {
                VersiBukti::create([
                    'dokumen_bukti_id' => $dokumen->id,
                    'nomor_versi' => 1,
                    'tipe_penyimpanan' => $tipe,
                    'path_file' => $tipe === TipePenyimpananBukti::Upload ? ($data['path_file'] ?? null) : null,
                    'url_eksternal' => $tipe === TipePenyimpananBukti::GoogleDrive ? ($data['url_eksternal'] ?? null) : null,
                    'catatan_perubahan' => 'Diunggah langsung untuk butir ' . $butir->kode,
                    'diunggah_oleh' => auth()->id(),
                    'is_aktif' => true,
                ]);
            }

            TagButirBukti::firstOrCreate(
                [
                    'dokumen_bukti_id' => $dokumen->id,
                    'lembaga_akreditasi_id' => $prodi->lembaga_akreditasi_id,
                    'kode_butir' => $butir->kode,
                ],
                [
                    'keterangan' => $data['keterangan'] ?? null,
                ]
            );

            $butir->loadMissing('standarSpmi:id');
            $stdIds = $butir->standarSpmi->pluck('id')->all();
            if ($stdIds !== []) {
                $dokumen->standarSpmi()->syncWithoutDetaching($stdIds);
            }

            return $dokumen;
        });
    }
}
