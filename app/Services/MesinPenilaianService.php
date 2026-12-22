<?php

namespace App\Services;

use App\Enums\TipeButir;
use App\Enums\TipeSkoring;
use App\Models\SesiPenilaian;
use App\Models\SkorButir;

class MesinPenilaianService
{
    public function __construct(private readonly RumusEvaluatorService $evaluator) {}

    /**
     * Menghitung skor otomatis (bila ada Snapshot TS & rumus), mengagregasi nilai akhir,
     * memeriksa syarat perlu & ambang kriteria kunci, lalu menentukan prediksi status akreditasi.
     *
     * @return array<string, mixed>
     */
    public function hitungDanSimpan(SesiPenilaian $sesi): array
    {
        $sesi->loadMissing([
            'versiInstrumen.kriteria.butir',
            'snapshotData',
            'skorButir.butir.kriteria',
        ]);

        // Pastikan seluruh butir ada di lembar kerja
        if ($sesi->skorButir->isEmpty()) {
            $sesi->inisialisasiLembarKerja();
            $sesi->load('skorButir.butir.kriteria');
        }

        $metrik = $sesi->snapshotData?->metrik_json ?? [];

        // 1. Hitung skor otomatis untuk butir kuantitatif yang memiliki rumus
        if ($metrik !== []) {
            foreach ($sesi->skorButir as $sb) {
                $butir = $sb->butir;
                if ($butir && $butir->tipe_butir === TipeButir::KuantitatifOtomatis && filled($butir->rumus_kuantitatif)) {
                    $nilaiAuto = $this->evaluator->evaluasiSkor($butir->rumus_kuantitatif, $metrik);
                    if ($nilaiAuto !== null) {
                        $sb->update(['skor_otomatis' => $nilaiAuto]);
                    }
                }
            }
            $sesi->load('skorButir.butir.kriteria');
        }

        $versi = $sesi->versiInstrumen;
        $skorByButir = $sesi->skorButir->keyBy('butir_instrumen_id');

        $totalBobotAktif = 0.0;
        $totalNilaiTertimbang = 0.0;
        $jumlahAktif = 0;
        $jumlahTerisi = 0;
        $jumlahNa = 0;
        $jumlahMelampaui = 0; // skor >= 3
        $jumlahSkorTotal = 0.0;

        $gagalSyaratPerlu = [];
        $gagalKriteriaKunci = [];
        $rekapKriteria = [];
        $rekapKlaster = [
            'I' => ['jumlah' => 0, 'terisi' => 0, 'sum_skor' => 0.0, 'bobot' => 0.0, 'nilai' => 0.0],
            'P' => ['jumlah' => 0, 'terisi' => 0, 'sum_skor' => 0.0, 'bobot' => 0.0, 'nilai' => 0.0],
            'O' => ['jumlah' => 0, 'terisi' => 0, 'sum_skor' => 0.0, 'bobot' => 0.0, 'nilai' => 0.0],
        ];

        foreach ($versi->kriteria as $kriteria) {
            $kAktif = 0;
            $kTerisi = 0;
            $kSumSkor = 0.0;
            $kMinSkor = null;
            $kBobotAktif = 0.0;
            $kNilai = 0.0;
            $kButirGagalMin = [];

            foreach ($kriteria->butir as $butir) {
                /** @var SkorButir|null $sb */
                $sb = $skorByButir->get($butir->id);
                if ($sb && $sb->is_na) {
                    $jumlahNa++;
                    continue;
                }

                $jumlahAktif++;
                $kAktif++;
                $bobot = (float) $butir->bobot;
                $totalBobotAktif += $bobot;
                $kBobotAktif += $bobot;

                $klasterKey = $butir->klaster->value;
                if (isset($rekapKlaster[$klasterKey])) {
                    $rekapKlaster[$klasterKey]['jumlah']++;
                    $rekapKlaster[$klasterKey]['bobot'] += $bobot;
                }

                $skor = $sb?->skorEfektif();
                if ($skor !== null) {
                    $jumlahTerisi++;
                    $kTerisi++;
                    $kSumSkor += $skor;
                    $jumlahSkorTotal += $skor;
                    $kMinSkor = $kMinSkor === null ? $skor : min($kMinSkor, $skor);

                    if ($skor >= 3.0) {
                        $jumlahMelampaui++;
                    }

                    $kontribusi = ($skor / 4.0) * $bobot;
                    $totalNilaiTertimbang += $kontribusi;
                    $kNilai += $kontribusi;

                    if (isset($rekapKlaster[$klasterKey])) {
                        $rekapKlaster[$klasterKey]['terisi']++;
                        $rekapKlaster[$klasterKey]['sum_skor'] += $skor;
                        $rekapKlaster[$klasterKey]['nilai'] += $kontribusi;
                    }
                }

                // Cek syarat perlu per butir
                if ($butir->is_syarat_perlu) {
                    $minButir = (float) ($butir->skor_minimal_syarat_perlu ?? 3.0);
                    if ($skor === null || $skor < $minButir) {
                        $gagalSyaratPerlu[] = [
                            'kode' => $butir->kode,
                            'kriteria' => $kriteria->kode,
                            'elemen' => str($butir->elemen)->limit(110)->toString(),
                            'skor' => $skor,
                            'minimal' => $minButir,
                        ];
                    }
                }

                // Cek syarat semua butir minimal di kriteria kunci (mis. LAM INFOKOM C1, C2, C3 >= 3.00)
                if ($kriteria->syarat_semua_butir_minimal !== null) {
                    $minKritButir = (float) $kriteria->syarat_semua_butir_minimal;
                    if ($skor === null || $skor < $minKritButir) {
                        $kButirGagalMin[] = $butir->kode;
                    }
                }
            }

            $rerataKriteria = $kTerisi > 0 ? round($kSumSkor / $kTerisi, 2) : 0.0;
            $lulusKriteria = true;

            if ($kriteria->syarat_rerata_minimal !== null && $rerataKriteria < (float) $kriteria->syarat_rerata_minimal) {
                $lulusKriteria = false;
                $gagalKriteriaKunci[] = [
                    'kriteria' => "{$kriteria->kode} ({$kriteria->nama})",
                    'alasan' => "Rerata {$rerataKriteria} < minimal {$kriteria->syarat_rerata_minimal}",
                ];
            }

            if ($kriteria->syarat_semua_butir_minimal !== null && $kButirGagalMin !== []) {
                $lulusKriteria = false;
                $gagalKriteriaKunci[] = [
                    'kriteria' => "{$kriteria->kode} ({$kriteria->nama})",
                    'alasan' => 'Butir di bawah ' . $kriteria->syarat_semua_butir_minimal . ': ' . implode(', ', array_slice($kButirGagalMin, 0, 8)) . (count($kButirGagalMin) > 8 ? ' ...' : ''),
                ];
            }

            $rekapKriteria[$kriteria->kode] = [
                'nama' => $kriteria->nama,
                'butir_aktif' => $kAktif,
                'butir_terisi' => $kTerisi,
                'rerata' => $rerataKriteria,
                'skor_min' => $kMinSkor,
                'bobot_aktif' => round($kBobotAktif, 2),
                'nilai_tertimbang' => round($kNilai, 2),
                'lulus_syarat_kunci' => $lulusKriteria,
            ];
        }

        // Normalisasi nilai akhir bila ada butir N/A pada prodi baru
        $skalaMaks = (float) ($versi->skala_maks ?: 400);
        $nilaiAkhir = match ($versi->tipe_skoring) {
            TipeSkoring::Berbobot400 => $totalBobotAktif > 0
                ? round(($totalNilaiTertimbang / $totalBobotAktif) * $skalaMaks, 2)
                : 0.0,
            TipeSkoring::BinerMelampaui => $jumlahAktif > 0
                ? round(($jumlahMelampaui / $jumlahAktif) * 100, 2)
                : 0.0,
            TipeSkoring::OrdinalKualitatif => $jumlahTerisi > 0
                ? round($jumlahSkorTotal / $jumlahTerisi, 2)
                : 0.0,
        };

        $persenMelampaui = $jumlahAktif > 0 ? round(($jumlahMelampaui / $jumlahAktif) * 100, 2) : 0.0;
        $rerataKeseluruhan = $jumlahTerisi > 0 ? round($jumlahSkorTotal / $jumlahTerisi, 2) : 0.0;

        $konteksAturan = [
            'nilai_akhir' => $nilaiAkhir,
            'persen_melampaui' => $persenMelampaui,
            'rerata_keseluruhan' => $rerataKeseluruhan,
            'jumlah_terisi' => $jumlahTerisi,
            'jumlah_aktif' => $jumlahAktif,
            'jumlah_gagal_syarat_perlu' => count($gagalSyaratPerlu),
            'jumlah_gagal_kriteria_kunci' => count($gagalKriteriaKunci),
            'semua_syarat_perlu_lulus' => count($gagalSyaratPerlu) === 0 && $jumlahTerisi > 0,
            'semua_kriteria_kunci_lulus' => count($gagalKriteriaKunci) === 0 && $jumlahTerisi > 0,
        ];

        $prediksi = $this->tentukanPeringkat($versi->aturan_peringkat_json ?? [], $konteksAturan);

        $hasil = [
            'tipe_skoring' => $versi->tipe_skoring->value,
            'nilai_akhir' => $nilaiAkhir,
            'skala_maks' => $skalaMaks,
            'persen_melampaui' => $persenMelampaui,
            'rerata_keseluruhan' => $rerataKeseluruhan,
            'butir_aktif' => $jumlahAktif,
            'butir_terisi' => $jumlahTerisi,
            'butir_na' => $jumlahNa,
            'prediksi_peringkat' => $prediksi,
            'semua_syarat_perlu_lulus' => $konteksAturan['semua_syarat_perlu_lulus'],
            'semua_kriteria_kunci_lulus' => $konteksAturan['semua_kriteria_kunci_lulus'],
            'gagal_syarat_perlu' => $gagalSyaratPerlu,
            'gagal_kriteria_kunci' => $gagalKriteriaKunci,
            'rekap_kriteria' => $rekapKriteria,
            'rekap_klaster' => $rekapKlaster,
            'dihitung_pada' => now()->toDateTimeString(),
        ];

        $sesi->update([
            'nilai_akhir' => $nilaiAkhir,
            'prediksi_peringkat' => $prediksi,
            'hasil_evaluasi_json' => $hasil,
        ]);

        return $hasil;
    }

    /**
     * @param  array<string, mixed>  $aturanJson
     * @param  array<string, mixed>  $konteks
     */
    private function tentukanPeringkat(array $aturanJson, array $konteks): string
    {
        if (($konteks['jumlah_terisi'] ?? 0) === 0) {
            return 'Belum Dinilai';
        }

        $daftarPeringkat = $aturanJson['peringkat'] ?? [];

        foreach ($daftarPeringkat as $aturan) {
            $syaratList = $aturan['syarat'] ?? [];
            $cocok = true;

            foreach ($syaratList as $ekspresi) {
                if (! $this->evaluator->evaluasiKondisi((string) $ekspresi, $konteks)) {
                    $cocok = false;
                    break;
                }
            }

            if ($cocok) {
                return (string) ($aturan['status'] ?? 'Terakreditasi');
            }
        }

        return 'Belum Terdefinisi';
    }
}
