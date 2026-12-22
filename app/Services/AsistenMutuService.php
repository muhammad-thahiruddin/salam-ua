<?php

namespace App\Services;

use App\Enums\StatusValidasiBukti;
use App\Models\PengajuanAkreditasi;
use App\Models\SesiPenilaian;
use Illuminate\Support\Facades\Http;

class AsistenMutuService
{
    public function __construct(
        private readonly MesinPenilaianService $mesinPenilaian,
        private readonly DrafLedService $drafLedService,
    ) {}

    public function geminiTersedia(): bool
    {
        return filled(config('services.gemini.api_key'));
    }

    /**
     * Menganalisis kesenjangan mutu pada Sesi AMI / Simulasi Akreditasi:
     * mendeteksi syarat perlu gagal, kriteria terlemah, bukti kurang, dan menyusun rekomendasi RTL.
     * Memanfaatkan Gemini API bila GEMINI_API_KEY diatur; otomatis fallback ke analisis heuristik lokal.
     *
     * @return array<string, mixed>
     */
    public function analisisKesenjanganSesi(SesiPenilaian $sesi): array
    {
        $sesi->loadMissing([
            'prodi.unit',
            'versiInstrumen.lembagaAkreditasi',
            'skorButir.butir.kriteria',
            'skorButir.dokumenBukti',
            'temuan',
        ]);

        $hasil = is_array($sesi->hasil_evaluasi_json) && ! empty($sesi->hasil_evaluasi_json['rekap_kriteria'])
            ? $sesi->hasil_evaluasi_json
            : $this->mesinPenilaian->hitungDanSimpan($sesi);

        $butirTanpaBuktiSahih = [];
        $butirSkorRendah = [];
        $butirSelisihTinggi = [];

        foreach ($sesi->skorButir as $sb) {
            if ($sb->is_na || ! $sb->butir) {
                continue;
            }

            $skor = $sb->skorEfektif();
            $jumlahBuktiSahih = $sb->dokumenBukti
                ->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)
                ->count();

            if ($sb->butir->is_syarat_perlu && $jumlahBuktiSahih === 0) {
                $butirTanpaBuktiSahih[] = "{$sb->butir->kode} ({$sb->butir->kriteria?->kode})";
            }

            if ($skor !== null && $skor < 3.0) {
                $butirSkorRendah[] = [
                    'kode' => $sb->butir->kode,
                    'kriteria' => $sb->butir->kriteria?->kode,
                    'skor' => $skor,
                    'bobot' => (float) $sb->butir->bobot,
                    'syarat_perlu' => (bool) $sb->butir->is_syarat_perlu,
                    'elemen' => str($sb->butir->elemen)->limit(90)->toString(),
                ];
            }

            if ($sb->perluRekonsiliasi()) {
                $butirSelisihTinggi[] = "{$sb->butir->kode} (A1={$sb->skor_asesor_1}, A2={$sb->skor_asesor_2})";
            }
        }

        // Urutkan butir skor rendah berdasarkan syarat perlu + bobot terbesar
        usort($butirSkorRendah, function (array $a, array $b): int {
            if ($a['syarat_perlu'] !== $b['syarat_perlu']) {
                return $b['syarat_perlu'] <=> $a['syarat_perlu'];
            }

            return $b['bobot'] <=> $a['bobot'];
        });

        $kriteriaTerlemah = collect($hasil['rekap_kriteria'] ?? [])
            ->filter(fn ($k) => ($k['butir_terisi'] ?? 0) > 0)
            ->sortBy('rerata')
            ->take(3)
            ->map(fn ($k, $kode) => "{$kode} ({$k['nama']}): rerata {$k['rerata']}")
            ->values()
            ->all();

        $rekomendasi = [];
        $gagalSp = $hasil['gagal_syarat_perlu'] ?? [];
        $gagalKk = $hasil['gagal_kriteria_kunci'] ?? [];

        if ($gagalSp !== []) {
            $kodeSp = collect($gagalSp)->take(6)->pluck('kode')->implode(', ');
            $rekomendasi[] = "PRIORITAS 1 (Syarat Perlu Unggul): Perbaiki segera " . count($gagalSp)
                . " butir syarat perlu yang masih < 3.00 ({$kodeSp}) agar tidak menahan peringkat akreditasi.";
        }

        if ($gagalKk !== []) {
            $daftarKk = collect($gagalKk)->map(fn ($x) => "{$x['kriteria']} — {$x['alasan']}")->implode('; ');
            $rekomendasi[] = "PRIORITAS 2 (Ambang Kriteria Kunci): Penuhi syarat ambang kriteria kunci: {$daftarKk}.";
        }

        if ($butirSelisihTinggi !== []) {
            $rekomendasi[] = 'REKONSILIASI 2 ASESOR: Terdapat ' . count($butirSelisihTinggi)
                . ' butir dengan selisih Asesor 1 & 2 >= 1.00 (' . implode(', ', array_slice($butirSelisihTinggi, 0, 5))
                . '). Lakukan forum rekonsiliasi sebelum penetapan skor final.';
        }

        if ($butirTanpaBuktiSahih !== []) {
            $rekomendasi[] = 'KELENGKAPAN BUKTI SAHIH: ' . count($butirTanpaBuktiSahih)
                . ' butir Syarat Perlu belum memiliki bukti berstatus Terverifikasi LPM ('
                . implode(', ', array_slice($butirTanpaBuktiSahih, 0, 6)) . '). Segera unggah & verifikasi di Bank Bukti.';
        }

        if ($butirSkorRendah !== []) {
            $topBobot = collect($butirSkorRendah)->take(5)->map(fn ($b) => "{$b['kode']} (skor {$b['skor']}, bobot {$b['bobot']})")->implode(', ');
            $rekomendasi[] = "DONGKRAK NILAI TERTINGGI: Fokuskan RTL pada butir berbobot besar yang masih < 3.00: {$topBobot}.";
        }

        if ($rekomendasi === []) {
            $rekomendasi[] = 'Kinerja mutu sangat baik: seluruh syarat perlu lulus dan tidak ditemukan butir di bawah 3.00. Pertahankan kelengkapan bukti terverifikasi LPM menjelang Asesmen Lapangan.';
        }

        $ringkasanLokal = "Analisis Kesenjangan Mutu — {$sesi->prodi?->nama} ({$sesi->versiInstrumen?->lembagaAkreditasi?->singkatan})\n"
            . "Nilai Akhir: {$hasil['nilai_akhir']} | Prediksi: {$hasil['prediksi_peringkat']} | Terisi: {$hasil['butir_terisi']}/{$hasil['butir_aktif']} butir\n"
            . ($kriteriaTerlemah !== [] ? 'Kriteria Terlemah: ' . implode(' ; ', $kriteriaTerlemah) . "\n" : '')
            . "\nRekomendasi Tindak Lanjut Prioritas:\n- " . implode("\n- ", $rekomendasi);

        $mode = 'heuristik_lokal';
        $ringkasanAkhir = $ringkasanLokal;

        if ($this->geminiTersedia()) {
            $prompt = "Anda adalah Asisten Penjaminan Mutu Perguruan Tinggi untuk LPM Universitas Annuqayah. "
                . "Berikan analisis kesenjangan yang tajam, ringkas (maksimal 220 kata), dalam bahasa Indonesia formal, "
                . "berdasarkan data evaluasi resmi berikut tanpa mengarang angka:\n\n{$ringkasanLokal}";
            $aiText = $this->panggilGemini($prompt);
            if ($aiText !== null) {
                $mode = 'gemini_ai';
                $ringkasanAkhir = $aiText;
            }
        }

        return [
            'mode' => $mode,
            'nilai_akhir' => $hasil['nilai_akhir'],
            'prediksi_peringkat' => $hasil['prediksi_peringkat'],
            'jumlah_gagal_syarat_perlu' => count($gagalSp),
            'jumlah_gagal_kriteria_kunci' => count($gagalKk),
            'butir_tanpa_bukti_sahih' => $butirTanpaBuktiSahih,
            'butir_selisih_tinggi' => $butirSelisihTinggi,
            'kriteria_terlemah' => $kriteriaTerlemah,
            'rekomendasi_prioritas' => $rekomendasi,
            'ringkasan_teks' => $ringkasanAkhir,
        ];
    }

    /**
     * Merangkum daftar Temuan AMI dan menyusun rancangan Rencana Tindak Lanjut (RTL/PTK).
     */
    public function ringkasTemuanDanSaranRtl(SesiPenilaian $sesi): string
    {
        $sesi->loadMissing(['prodi', 'temuan.standarSpmi']);

        if ($sesi->temuan->isEmpty()) {
            return "Belum terdapat temuan tercatat pada sesi {$sesi->prodi?->nama}. Lakukan evaluasi diri dan verifikasi lapangan terlebih dahulu.";
        }

        $baris = $sesi->temuan->map(fn ($t) => "- [{$t->kode_temuan} | {$t->kategori->getLabel()} | {$t->status->getLabel()}] {$t->uraian_temuan}")->implode("\n");

        $drafLokal = "Ringkasan Temuan & Saran RTL — {$sesi->prodi?->nama} ({$sesi->temuan->count()} temuan)\n"
            . "{$baris}\n\n"
            . "Saran Rencana Tindak Lanjut (RTL) Terstruktur:\n"
            . "1. Lakukan analisis akar masalah bersama Kaprodi, GPM, dan UPM dalam 7 hari kerja.\n"
            . "2. Tetapkan penanggung jawab tunggal dan tenggat penyelesaian maksimal 30–60 hari pada Register PTK.\n"
            . "3. Unggah bukti perbaikan (SK/Notula/RPS/Laporan) ke Bank Bukti hingga status Terverifikasi LPM.\n"
            . "4. Bawa temuan KTS Mayor yang membutuhkan kebijakan/anggaran fakultas atau universitas ke agenda RTM.";

        if ($this->geminiTersedia()) {
            $prompt = "Sebagai konsultan SPMI & AMI Universitas Annuqayah, rangkum temuan audit berikut dan usulkan langkah PTK/RTL "
                . "yang spesifik & operasional (maks 180 kata, bahasa Indonesia):\n\n{$drafLokal}";
            $aiText = $this->panggilGemini($prompt);
            if ($aiText !== null) {
                return $aiText;
            }
        }

        return $drafLokal;
    }

    /**
     * Memperkaya narasi draf LED (per kriteria atau keseluruhan) dengan analisis SWOT/PPEPP.
     *
     * @return array{mode: string, draf: array<string, mixed>, ringkasan: string}
     */
    public function perkayaNarasiLed(PengajuanAkreditasi $pengajuan, ?string $kodeKriteria = null): array
    {
        $draf = is_array($pengajuan->draf_led_json) && ! empty($pengajuan->draf_led_json['kriteria'])
            ? $pengajuan->draf_led_json
            : $this->drafLedService->bangunDanSimpan($pengajuan);

        $mode = 'heuristik_lokal';
        $targetKode = $kodeKriteria !== null ? [$kodeKriteria] : array_keys($draf['kriteria'] ?? []);
        $diperbarui = 0;

        foreach ($targetKode as $kode) {
            if (! isset($draf['kriteria'][$kode])) {
                continue;
            }

            $krit = $draf['kriteria'][$kode];
            $narasiDasar = (string) ($krit['narasi_evaluasi'] ?? '');

            if ($this->geminiTersedia()) {
                $prompt = "Sempurnakan narasi draf Laporan Evaluasi Diri (LED) akreditasi perguruan tinggi berikut agar lebih analitis "
                    . "(memuat evaluasi ketercapaian PPEPP, kekuatan, area perbaikan, dan strategi pengembangan berkelanjutan) "
                    . "tanpa mengubah angka faktual. Bahasa Indonesia akademik formal, 2-3 paragraf:\n\n"
                    . "Kriteria: {$krit['kode']} - {$krit['nama']}\n{$narasiDasar}";
                $aiText = $this->panggilGemini($prompt);
                if ($aiText !== null) {
                    $draf['kriteria'][$kode]['narasi_evaluasi'] = $aiText;
                    $draf['kriteria'][$kode]['diperkaya_ai'] = true;
                    $mode = 'gemini_ai';
                    $diperbarui++;
                    continue;
                }
            }

            // Fallback heuristik analitis (SWOT + PPEPP) saat offline/tanpa API key
            $rerata = $krit['rerata_skor'];
            $kekuatan = ($krit['jumlah_bukti_terverifikasi'] ?? 0) > 0
                ? "Tersedianya {$krit['jumlah_bukti_terverifikasi']} dokumen bukti terverifikasi LPM serta dukungan tata kelola SPMI terpadu."
                : 'Tersedianya kerangka standar SPMI 16 standar Universitas Annuqayah sebagai acuan perbaikan.';
            $peluang = $rerata !== null && $rerata >= 3.2
                ? 'Berpotensi kuat melampaui SN Dikti untuk mendukung peringkat Unggul melalui penguatan konsistensi dokumentasi.'
                : 'Memerlukan akselerasi pemenuhan butir prioritas dan verifikasi bukti sahih melalui siklus PTK dan RTM.';

            $tambahan = "\n\nAnalisis Evaluasi Strategis (PPEPP): Kekuatan utama pada kriteria ini adalah {$kekuatan} "
                . "Sementara itu, proyeksi peningkatan mutu menunjukkan bahwa kriteria ini {$peluang}";

            if (! str_contains($narasiDasar, 'Analisis Evaluasi Strategis (PPEPP):')) {
                $draf['kriteria'][$kode]['narasi_evaluasi'] = trim($narasiDasar) . $tambahan;
            }
            $draf['kriteria'][$kode]['diperkaya_ai'] = true;
            $diperbarui++;
        }

        $draf['diperkaya_pada'] = now()->toDateTimeString();
        $draf['mode_pengayaan'] = $mode;
        $pengajuan->update(['draf_led_json' => $draf]);

        return [
            'mode' => $mode,
            'draf' => $draf,
            'ringkasan' => "{$diperbarui} kriteria LED diperkaya menggunakan mode " . ($mode === 'gemini_ai' ? 'Gemini AI' : 'Analisis Heuristik Lokal') . '.',
        ];
    }

    private function panggilGemini(string $prompt): ?string
    {
        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model', 'gemini-2.5-flash');

        if (blank($apiKey)) {
            return null;
        }

        try {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
            $response = Http::timeout(20)->post($url, [
                'contents' => [
                    ['parts' => [['text' => $prompt]]],
                ],
            ]);

            if (! $response->successful()) {
                return null;
            }

            $text = $response->json('candidates.0.content.parts.0.text');

            return is_string($text) && trim($text) !== '' ? trim($text) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
