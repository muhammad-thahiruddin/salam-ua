<?php

namespace Database\Seeders;

use App\Enums\KlasterStandar;
use App\Enums\TipeButir;
use App\Enums\TipeSkoring;
use App\Models\ButirInstrumen;
use App\Models\KriteriaInstrumen;
use App\Models\LembagaAkreditasi;
use App\Models\StandarSpmi;
use App\Models\VersiInstrumen;
use Illuminate\Database\Seeder;

/**
 * Seeder konfigurasi inti 3 LAM lain (LAMDIK, LAMEMBA, LAMSAMA) yang memperlihatkan
 * dukungan 3 model skoring berbeda pada Mesin Instrumen Multi-LAM.
 * Sisa butir penuh dapat diimpor melalui template Excel Instrumen kapan saja.
 */
class MultiLamCoreSeeder extends Seeder
{
    public function run(): void
    {
        $standarMap = StandarSpmi::pluck('id', 'kode')->all();

        $this->seedLamdik($standarMap);
        $this->seedLamemba($standarMap);
        $this->seedLamsama($standarMap);
    }

    /** @param array<string, int> $standarMap */
    private function seedLamdik(array $standarMap): void
    {
        $lamdik = LembagaAkreditasi::where('kode', 'LAMDIK')->firstOrFail();

        $versi = VersiInstrumen::updateOrCreate(
            ['kode' => 'LAMDIK-IAPSK-3.0-S1'],
            [
                'lembaga_akreditasi_id' => $lamdik->id,
                'nama' => 'IAPSK 3.0 LAMDIK — Program Sarjana (Inti Syarat Perlu)',
                'jenjang' => 'S1',
                'versi' => '3.0',
                'tipe_skoring' => TipeSkoring::Berbobot400,
                'skala_maks' => 400.00,
                'aktif' => true,
                'keterangan' => 'Skala 1–4 berbobot (400) dengan 5 Syarat Perlu Unggul (E.15, E.19, E.35, E.49, E.56, E.64).',
                'aturan_peringkat_json' => [
                    'peringkat' => [
                        ['status' => 'Unggul (5 Tahun)', 'syarat' => ['nilai_akhir >= 361', 'semua_syarat_perlu_lulus']],
                        ['status' => 'Unggul (3 Tahun)', 'syarat' => ['nilai_akhir >= 321', 'semua_syarat_perlu_lulus']],
                        ['status' => 'Terakreditasi', 'syarat' => ['nilai_akhir >= 200']],
                        ['status' => 'Tidak Terakreditasi', 'syarat' => ['lainnya']],
                    ],
                ],
            ]
        );

        $krit = KriteriaInstrumen::updateOrCreate(
            ['versi_instrumen_id' => $versi->id, 'kode' => 'INTI'],
            ['urutan' => 1, 'nama' => 'Elemen Kunci & Syarat Perlu LAMDIK 3.0', 'bobot_total' => 400]
        );

        $items = [
            ['E.15', 'O', 65, true, 'Produktivitas Karya Inovatif & Ilmiah Mahasiswa (>= 15% mhs dalam 5 th)', ['STD-01'], null],
            ['E.19', 'I', 65, true, 'Kualifikasi DTPS: >= 1 Doktor (S3) dan >= 2 minimal Lektor', ['STD-06'], 'jumlah_dtps_doktor >= 2 && jumlah_dtps_min_lektor >= 3 ? 4 : (jumlah_dtps_doktor >= 1 && jumlah_dtps_min_lektor >= 2 ? 3 : 2)'],
            ['E.35', 'P', 65, true, 'Pelaksanaan Perkuliahan Microteaching atau Keterampilan Sejenis', ['STD-02', 'STD-16'], null],
            ['E.49', 'O', 70, true, 'Asesmen, Evaluasi & Tindak Lanjut Ketercapaian CPL', ['STD-01'], null],
            ['E.56', 'O', 70, true, 'Produktivitas Publikasi DTPS (>= 20% DTPS min. Sinta 4 / Internasional 3 th)', ['STD-09'], 'persen_dtps_publikasi_min_sinta4_3th >= 35 ? 4 : (persen_dtps_publikasi_min_sinta4_3th >= 20 ? 3 : 2)'],
            ['E.64', 'P', 65, true, 'Pelaksanaan SPMI Siklus PPEPP secara konsisten', ['STD-04'], null],
        ];

        $this->simpanButir($krit, $items, $standarMap);
    }

    /** @param array<string, int> $standarMap */
    private function seedLamemba(array $standarMap): void
    {
        $lamemba = LembagaAkreditasi::where('kode', 'LAMEMBA')->firstOrFail();

        $versi = VersiInstrumen::updateOrCreate(
            ['kode' => 'LAMEMBA-IAU-S1'],
            [
                'lembaga_akreditasi_id' => $lamemba->id,
                'nama' => 'IAU LAMEMBA — Instrumen Akreditasi Unggul (Biner Melampaui SN Dikti)',
                'jenjang' => 'S1',
                'versi' => 'IAU-611',
                'tipe_skoring' => TipeSkoring::BinerMelampaui,
                'skala_maks' => 100.00,
                'aktif' => true,
                'keterangan' => 'Skoring biner: >= 70% indikator Melampaui SN Dikti (skor >= 3) + seluruh Syarat Perlu terpenuhi.',
                'aturan_peringkat_json' => [
                    'peringkat' => [
                        ['status' => 'Unggul (2 Tahun)', 'syarat' => ['persen_melampaui >= 70', 'semua_syarat_perlu_lulus']],
                        ['status' => 'Terakreditasi', 'syarat' => ['persen_melampaui >= 50']],
                        ['status' => 'Tidak Memenuhi', 'syarat' => ['lainnya']],
                    ],
                ],
            ]
        );

        $krit = KriteriaInstrumen::updateOrCreate(
            ['versi_instrumen_id' => $versi->id, 'kode' => 'INTI'],
            ['urutan' => 1, 'nama' => 'Indikator Pengunci IAU LAMEMBA', 'bobot_total' => 100]
        );

        $items = [
            ['1.1.1', 'O', 20, true, 'Pencapaian Misi, Visi, Tujuan, dan Sasaran (VMTS)', ['STD-04'], null],
            ['2.1.3', 'P', 20, true, 'Sistem Manajemen Mutu Internal (SPMI) konsisten dan efektif', ['STD-04'], null],
            ['T8.SDM', 'I', 20, true, 'Tabel 8 SDM: >= 1 DT Doktor dan >= 40% DT minimal Lektor', ['STD-06'], 'jumlah_dtps_doktor >= 1 && persen_dtps_min_lektor >= 40 ? 4 : 2'],
            ['6.1.1', 'P', 20, true, 'Peta Kurikulum menjamin struktur MK konsisten dengan CPL & VMTS', ['STD-05'], null],
            ['7.1.3', 'O', 20, true, 'Kerja Sama & Rekognisi Penelitian dan PkM dengan Mitra', ['STD-10', 'STD-13'], null],
        ];

        $this->simpanButir($krit, $items, $standarMap);
    }

    /** @param array<string, int> $standarMap */
    private function seedLamsama(array $standarMap): void
    {
        $lamsama = LembagaAkreditasi::where('kode', 'LAMSAMA')->firstOrFail();

        $versi = VersiInstrumen::updateOrCreate(
            ['kode' => 'LAMSAMA-IAPS-3.1-S1'],
            [
                'lembaga_akreditasi_id' => $lamsama->id,
                'nama' => 'IAPS 3.1 LAMSAMA — Program Sarjana (Rubrik Kualitatif 4 Tingkat)',
                'jenjang' => 'S1',
                'versi' => '3.1',
                'tipe_skoring' => TipeSkoring::OrdinalKualitatif,
                'skala_maks' => 4.00,
                'aktif' => true,
                'keterangan' => 'Rubrik Kualitatif (4=Baik Sekali, 3=Baik, 2=Cukup, 1=Kurang) sesuai Permen 39/2025.',
                'aturan_peringkat_json' => [
                    'peringkat' => [
                        ['status' => 'Unggul (2 Tahun)', 'syarat' => ['nilai_akhir >= 3.20', 'semua_syarat_perlu_lulus']],
                        ['status' => 'Terakreditasi', 'syarat' => ['nilai_akhir >= 2.00']],
                        ['status' => 'Tidak Terakreditasi', 'syarat' => ['lainnya']],
                    ],
                ],
            ]
        );

        $krit = KriteriaInstrumen::updateOrCreate(
            ['versi_instrumen_id' => $versi->id, 'kode' => 'INTI'],
            ['urutan' => 1, 'nama' => 'Indikator Syarat Perlu LAMSAMA 3.1', 'bobot_total' => 100]
        );

        $items = [
            ['A.3', 'P', 20, true, 'SPMI 5 Aspek (Organ, 4 Perangkat, PPEPP, Efektivitas, External Benchmarking)', ['STD-04'], null],
            ['B.8', 'I', 15, true, 'Kurikulum OBE 7 Tahapan, RPS Relevan Pasar Kerja & Kebijakan AI Generatif', ['STD-05'], null],
            ['B.16', 'I', 20, true, 'Kualifikasi DTPS (>= 50% Doktor, > 70% min Lektor, > 90% Serdos, ada Praktisi)', ['STD-06'], 'persen_dtps_doktor >= 50 && persen_dtps_min_lektor > 70 && persen_dtps_serdos > 90 ? 4 : (persen_dtps_doktor >= 25 && persen_dtps_min_lektor >= 50 ? 3 : 2)'],
            ['C.24', 'I', 15, true, 'Kecukupan Dana Penelitian DTPS (>= Rp 10 juta/DTPS/tahun, dominan eksternal)', ['STD-11'], 'rata_dana_penelitian_per_dtps_per_tahun >= 20000000 ? 4 : (rata_dana_penelitian_per_dtps_per_tahun >= 10000000 ? 3 : 2)'],
            ['D.28', 'I', 15, true, 'Kecukupan Fasilitas & Dana PkM DTPS (>= Rp 3 juta/DTPS/tahun)', ['STD-14'], 'rata_dana_pkm_per_dtps_per_tahun >= 5000000 ? 4 : (rata_dana_pkm_per_dtps_per_tahun >= 3000000 ? 3 : 2)'],
            ['E.31', 'O', 15, true, 'Pelaksanaan, Analisis & Tindak Lanjut Tracer Study', ['STD-01'], null],
        ];

        $this->simpanButir($krit, $items, $standarMap);
    }

    /**
     * @param  list<array{0:string,1:string,2:int|float,3:bool,4:string,5:list<string>,6:?string}>  $items
     * @param  array<string, int>  $standarMap
     */
    private function simpanButir(KriteriaInstrumen $krit, array $items, array $standarMap): void
    {
        foreach ($items as $idx => $item) {
            [$kode, $klaster, $bobot, $syarat, $elemen, $spmiCodes, $rumus] = $item;
            $butir = ButirInstrumen::updateOrCreate(
                ['kriteria_instrumen_id' => $krit->id, 'kode' => $kode],
                [
                    'urutan' => $idx + 1,
                    'elemen' => $elemen,
                    'klaster' => KlasterStandar::from($klaster),
                    'bobot' => $bobot,
                    'tipe_butir' => $rumus ? TipeButir::KuantitatifOtomatis : TipeButir::Kualitatif,
                    'rumus_kuantitatif' => $rumus,
                    'is_syarat_perlu' => $syarat,
                    'skor_minimal_syarat_perlu' => $syarat ? 3.00 : null,
                ]
            );

            $stdIds = array_values(array_filter(array_map(fn ($c) => $standarMap[$c] ?? null, $spmiCodes)));
            if ($stdIds !== []) {
                $butir->standarSpmi()->sync($stdIds);
            }
        }
    }
}
