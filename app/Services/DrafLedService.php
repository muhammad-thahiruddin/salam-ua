<?php

namespace App\Services;

use App\Enums\StatusValidasiBukti;
use App\Models\DokumenBukti;
use App\Models\PengajuanAkreditasi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class DrafLedService
{
    /**
     * Membangun draf Laporan Evaluasi Diri (LED) terstruktur per kriteria LAM dari
     * Data Induk (Snapshot TS), hasil Sesi AMI/Simulasi, dan Bank Bukti terverifikasi LPM.
     *
     * @return array<string, mixed>
     */
    public function bangunDanSimpan(PengajuanAkreditasi $pengajuan): array
    {
        $pengajuan->loadMissing([
            'prodi.unit',
            'lembagaAkreditasi',
            'versiInstrumen.kriteria.butir.standarSpmi',
            'snapshotData',
            'sesiPenilaian.skorButir',
        ]);

        $metrik = $pengajuan->snapshotData?->metrik_json ?? [];
        $skorByButir = $pengajuan->sesiPenilaian
            ? $pengajuan->sesiPenilaian->skorButir->keyBy('butir_instrumen_id')
            : collect();

        $semuaBukti = $pengajuan->prodi
            ? DokumenBukti::berlakuUntukProdi($pengajuan->prodi)
                ->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)
                ->with(['standarSpmi', 'tagButir'])
                ->get()
            : DokumenBukti::where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)
                ->with(['standarSpmi', 'tagButir'])
                ->get();

        $namaObjek = $pengajuan->prodi?->nama ?? 'Universitas Annuqayah (APT)';
        $namaUpps = $pengajuan->prodi?->unit?->nama ?? 'Universitas Annuqayah';
        $namaLam = $pengajuan->lembagaAkreditasi?->singkatan ?? 'LAM';

        $kriteriaHasil = [];
        $totalBuktiTertaut = 0;

        foreach ($pengajuan->versiInstrumen->kriteria as $krit) {
            $buktiKriteria = collect();
            $skorList = [];
            $butirPrioritas = [];
            $catatanProdiList = [];

            foreach ($krit->butir as $butir) {
                $stdIds = $butir->standarSpmi->pluck('id')->all();
                $buktiButir = $semuaBukti->filter(function (DokumenBukti $b) use ($butir, $pengajuan, $stdIds): bool {
                    $viaTag = $b->tagButir->contains(
                        fn ($t) => (int) $t->lembaga_akreditasi_id === (int) $pengajuan->lembaga_akreditasi_id
                            && strcasecmp($t->kode_butir, $butir->kode) === 0
                    );
                    $viaSpmi = $stdIds !== [] && $b->standarSpmi->whereIn('id', $stdIds)->isNotEmpty();

                    return $viaTag || $viaSpmi;
                });

                $buktiKriteria = $buktiKriteria->merge($buktiButir);

                $sb = $skorByButir->get($butir->id);
                $skor = $sb?->skorEfektif();
                if ($skor !== null) {
                    $skorList[] = $skor;
                    if ($skor < 3.0) {
                        $butirPrioritas[] = [
                            'kode' => $butir->kode,
                            'elemen' => str($butir->elemen)->limit(110)->toString(),
                            'skor' => $skor,
                            'is_syarat_perlu' => (bool) $butir->is_syarat_perlu,
                        ];
                    }
                } elseif ($butir->is_syarat_perlu) {
                    $butirPrioritas[] = [
                        'kode' => $butir->kode,
                        'elemen' => str($butir->elemen)->limit(110)->toString(),
                        'skor' => null,
                        'is_syarat_perlu' => true,
                    ];
                }

                if ($sb && filled($sb->catatan_prodi)) {
                    $catatanProdiList[] = "[{$butir->kode}] {$sb->catatan_prodi}";
                }
            }

            $buktiUnik = $buktiKriteria->unique('id')->values();
            $totalBuktiTertaut += $buktiUnik->count();
            $rerata = $skorList !== [] ? round(array_sum($skorList) / count($skorList), 2) : null;

            $daftarBukti = $buktiUnik->take(15)->map(fn (DokumenBukti $b) => [
                'kode' => $b->kode_bukti,
                'judul' => $b->judul,
                'lingkup' => $b->cakupan?->getLabel() ?? '-',
            ])->all();

            $narasi = $this->susunNarasiKriteria(
                $namaObjek,
                $namaUpps,
                $namaLam,
                $pengajuan->tahun_ts,
                $krit->kode,
                $krit->nama,
                $krit->butir->count(),
                $rerata,
                $buktiUnik->count(),
                $daftarBukti,
                $butirPrioritas,
                $catatanProdiList,
                $metrik,
            );

            $kriteriaHasil[$krit->kode] = [
                'kode' => $krit->kode,
                'nama' => $krit->nama,
                'bobot_total' => (float) $krit->bobot_total,
                'jumlah_butir' => $krit->butir->count(),
                'rerata_skor' => $rerata,
                'jumlah_bukti_terverifikasi' => $buktiUnik->count(),
                'daftar_bukti' => $daftarBukti,
                'butir_prioritas' => $butirPrioritas,
                'narasi_evaluasi' => $narasi,
                'diperkaya_ai' => false,
            ];
        }

        $nilaiSesi = $pengajuan->sesiPenilaian?->nilai_akhir;
        $prediksiSesi = $pengajuan->sesiPenilaian?->prediksi_peringkat ?? 'Belum disimulasikan';

        $ringkasanEksekutif = "Laporan Evaluasi Diri (LED) ini disusun secara sistematis oleh {$namaObjek} ({$namaUpps}, Universitas Annuqayah) "
            . "sebagai bagian dari pengajuan akreditasi {$namaLam} menggunakan instrumen {$pengajuan->versiInstrumen?->nama} untuk Tahun Sekarang (TS) {$pengajuan->tahun_ts}. "
            . ($metrik !== []
                ? 'Berdasarkan Snapshot Data Induk terbekukan, program studi didukung oleh ' . ($metrik['jumlah_dtps'] ?? 0) . ' DTPS ('
                    . ($metrik['persen_dtps_doktor'] ?? 0) . '% Doktor/S3, ' . ($metrik['persen_dtps_min_lektor'] ?? 0)
                    . '% jabatan minimal Lektor), rasio mahasiswa terhadap DTPS sebesar ' . ($metrik['rasio_mhs_per_dtps'] ?? 0)
                    . ', total ' . ($metrik['total_publikasi_3th'] ?? 0) . ' publikasi dalam 3 tahun terakhir, serta rerata IPK lulusan '
                    . ($metrik['ipk_rata_rata_3th'] ?? 0) . '. '
                : 'Snapshot Data Induk TS belum ditautkan; harap tautkan Snapshot Data TS terbekukan sebelum finalisasi LED. ')
            . ($nilaiSesi !== null
                ? "Hasil evaluasi internal/simulasi terbaru mencatat nilai {$nilaiSesi} dengan prediksi peringkat \"{$prediksiSesi}\". "
                : '')
            . "Sebanyak {$semuaBukti->count()} dokumen bukti terverifikasi LPM (termasuk dokumen induk Universitas dan UPPS) tersedia pada Bank Bukti SIMUTU-UA untuk memverifikasi ketercapaian standar.";

        $draf = [
            'dibuat_pada' => now()->toDateTimeString(),
            'kode_pengajuan' => $pengajuan->kode,
            'prodi' => $namaObjek,
            'upps' => $namaUpps,
            'lembaga' => $namaLam,
            'versi_instrumen' => $pengajuan->versiInstrumen?->nama,
            'tahun_ts' => $pengajuan->tahun_ts,
            'nilai_simulasi' => $nilaiSesi,
            'prediksi_simulasi' => $prediksiSesi,
            'total_bukti_terverifikasi' => $semuaBukti->count(),
            'ringkasan_eksekutif' => $ringkasanEksekutif,
            'metrik_lkps' => $metrik,
            'kriteria' => $kriteriaHasil,
        ];

        $pengajuan->update(['draf_led_json' => $draf]);

        return $draf;
    }

    public function unduhPdf(PengajuanAkreditasi $pengajuan): Response
    {
        $draf = is_array($pengajuan->draf_led_json) && ! empty($pengajuan->draf_led_json['kriteria'])
            ? $pengajuan->draf_led_json
            : $this->bangunDanSimpan($pengajuan);

        $pengajuan->loadMissing(['prodi.unit', 'lembagaAkreditasi', 'versiInstrumen']);

        $pdf = Pdf::loadView('pdf.draf-led', [
            'pengajuan' => $pengajuan,
            'draf' => $draf,
            'kopPath' => public_path('images/lpm/kop_surat_lpm.png'),
        ])->setPaper('a4');

        $kode = $pengajuan->prodi?->kode ?? 'APT';
        $lam = $pengajuan->lembagaAkreditasi?->kode ?? 'LAM';

        return $pdf->download("Draf_LED_{$kode}_{$lam}_TS{$pengajuan->tahun_ts}.pdf");
    }

    public function unduhWord(PengajuanAkreditasi $pengajuan): Response
    {
        $draf = is_array($pengajuan->draf_led_json) && ! empty($pengajuan->draf_led_json['kriteria'])
            ? $pengajuan->draf_led_json
            : $this->bangunDanSimpan($pengajuan);

        $pengajuan->loadMissing(['prodi.unit', 'lembagaAkreditasi', 'versiInstrumen']);

        $html = view('pdf.draf-led', [
            'pengajuan' => $pengajuan,
            'draf' => $draf,
            'kopPath' => null,
            'modeWord' => true,
        ])->render();

        $kode = $pengajuan->prodi?->kode ?? 'APT';
        $lam = $pengajuan->lembagaAkreditasi?->kode ?? 'LAM';

        return response($html, 200, [
            'Content-Type' => 'application/msword; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"Draf_LED_{$kode}_{$lam}_TS{$pengajuan->tahun_ts}.doc\"",
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $daftarBukti
     * @param  array<int, array<string, mixed>>  $butirPrioritas
     * @param  array<int, string>  $catatanProdiList
     * @param  array<string, mixed>  $metrik
     */
    private function susunNarasiKriteria(
        string $namaObjek,
        string $namaUpps,
        string $namaLam,
        int $tahunTs,
        string $kodeKrit,
        string $namaKrit,
        int $jumlahButir,
        ?float $rerata,
        int $jumlahBukti,
        array $daftarBukti,
        array $butirPrioritas,
        array $catatanProdiList,
        array $metrik,
    ): string {
        $paragraf = [];

        $paragraf[] = "Pada {$namaKrit} ({$jumlahButir} butir penilaian {$namaLam}), {$namaObjek} di bawah pengelolaan {$namaUpps} "
            . "melaksanakan siklus PPEPP secara berkelanjutan pada periode TS {$tahunTs}. "
            . ($rerata !== null
                ? "Berdasarkan asesmen internal/simulasi terakhir, kriteria ini memperoleh rerata skor {$rerata} dari skala 4,00."
                : 'Penilaian skor internal untuk kriteria ini masih dalam proses pelengkapan oleh tim GPM/UPM.');

        // Sisipkan data kuantitatif kontekstual sesuai nama kriteria
        $namaLower = mb_strtolower($namaKrit);
        if ($metrik !== []) {
            if (str_contains($namaLower, 'dosen') || str_contains($namaLower, 'sdm') || str_contains($namaLower, 'sumber daya')) {
                $paragraf[] = 'Capaian kuantitatif SDM menunjukkan ' . ($metrik['jumlah_dtps'] ?? 0) . ' DTPS dengan kualifikasi Doktor sebesar '
                    . ($metrik['persen_dtps_doktor'] ?? 0) . '%, jabatan akademik minimal Lektor ' . ($metrik['persen_dtps_min_lektor'] ?? 0)
                    . '%, kepemilikan sertifikat pendidik ' . ($metrik['persen_dtps_serdos'] ?? 0) . '%, dan beban kerja EWMP rerata '
                    . ($metrik['ewmp_rata_rata'] ?? 0) . ' SKS.';
            } elseif (str_contains($namaLower, 'penelitian') || str_contains($namaLower, 'pkm') || str_contains($namaLower, 'pengabdian') || str_contains($namaLower, 'luaran')) {
                $paragraf[] = 'Produktivitas Tridharma selama 3 tahun terakhir mencatat ' . ($metrik['jumlah_penelitian_3th'] ?? 0)
                    . ' judul penelitian (pelibatan mahasiswa ' . ($metrik['persen_penelitian_libatkan_mhs'] ?? 0) . '%), '
                    . ($metrik['jumlah_pkm_3th'] ?? 0) . ' kegiatan PkM, ' . ($metrik['total_publikasi_3th'] ?? 0)
                    . ' publikasi ilmiah (' . ($metrik['total_sitasi_3th'] ?? 0) . ' sitasi), dan '
                    . ($metrik['total_hki_buku_produk_3th'] ?? 0) . ' luaran HKI/buku/produk.';
            } elseif (str_contains($namaLower, 'mahasiswa') || str_contains($namaLower, 'pendidikan') || str_contains($namaLower, 'pembelajaran')) {
                $paragraf[] = 'Kinerja akademik mahasiswa dan lulusan 3 tahun terakhir memperlihatkan rasio mahasiswa per DTPS sebesar '
                    . ($metrik['rasio_mhs_per_dtps'] ?? 0) . ', rerata IPK lulusan ' . ($metrik['ipk_rata_rata_3th'] ?? 0)
                    . ', ketepatan waktu lulus ' . ($metrik['persen_lulus_tepat_waktu'] ?? 0)
                    . '%, waktu tunggu kerja pertama ' . ($metrik['waktu_tunggu_rata_rata_bulan'] ?? 0)
                    . ' bulan, serta kesesuaian bidang kerja ' . ($metrik['kesesuaian_bidang_rata_rata_persen'] ?? 0) . '%.';
            }
        }

        if ($catatanProdiList !== []) {
            $paragraf[] = 'Ringkasan evaluasi diri prodi pada butir terkait: ' . implode(' ', array_slice($catatanProdiList, 0, 4));
        }

        if ($jumlahBukti > 0) {
            $cuplikanBukti = collect($daftarBukti)->take(5)->map(fn ($b) => "{$b['kode']} ({$b['judul']})")->implode('; ');
            $paragraf[] = "Ketercapaian kriteria ini didukung oleh {$jumlahBukti} dokumen bukti terverifikasi LPM di Bank Bukti SIMUTU-UA, antara lain: {$cuplikanBukti}.";
        } else {
            $paragraf[] = 'Catatan kelengkapan: belum ditemukan dokumen bukti berstatus Terverifikasi LPM yang ditautkan pada kriteria ini. Tim GPM/UPM perlu segera melengkapi dan mengajukan verifikasi dokumen.';
        }

        if ($butirPrioritas !== []) {
            $kodePrioritas = collect($butirPrioritas)->take(5)->pluck('kode')->implode(', ');
            $paragraf[] = "Rencana tindak lanjut peningkatan mutu difokuskan pada penguatan butir prioritas ({$kodePrioritas}) melalui penyusunan PTK terukur dan pemantauan pada Rapat Tinjauan Manajemen (RTM).";
        } else {
            $paragraf[] = 'Rencana pengembangan berkelanjutan diarahkan pada pelampauan standar secara konsisten melalui benchmarking eksternal dan penguatan budaya mutu di lingkungan Universitas Annuqayah.';
        }

        return implode("\n\n", $paragraf);
    }
}
