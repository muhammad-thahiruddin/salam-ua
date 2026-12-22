<?php

namespace App\Services;

use App\Enums\KategoriTridharma;
use App\Enums\PendidikanDosen;
use App\Enums\StatusDosen;
use App\Enums\StatusValidasiBukti;
use App\Enums\TingkatKegiatan;
use App\Models\DokumenBukti;
use App\Models\Dosen;
use App\Models\KerjaSama;
use App\Models\KeuanganProdi;
use App\Models\PenelitianPkm;
use App\Models\PrestasiMahasiswa;
use App\Models\Prodi;
use App\Models\Publikasi;
use App\Models\RekapMahasiswa;
use App\Models\SnapshotData;
use App\Models\StandarSpmi;
use App\Models\User;

class MetrikProdiCalculator
{
    /**
     * Menghitung seluruh metrik kuantitatif lintas LAM untuk jendela TS-2, TS-1, TS.
     *
     * @return array<string, mixed>
     */
    public function hitung(Prodi $prodi, int $tahunTs): array
    {
        $rentang = [$tahunTs - 2, $tahunTs - 1, $tahunTs];

        // 1. Dosen (DTPS & Praktisi aktif)
        $semuaDosenAktif = Dosen::where('prodi_id', $prodi->id)->where('aktif', true)->get();
        $dtps = $semuaDosenAktif->where('status_kepegawaian', StatusDosen::Dtps);
        $jumlahDtps = $dtps->count();
        $jumlahDoktor = $dtps->where('pendidikan_terakhir', PendidikanDosen::S3)->count();
        $jumlahMinLektor = $dtps->filter(fn (Dosen $d) => $d->jabatan_akademik->isMinimalLektor())->count();
        $jumlahLkGb = $dtps->filter(fn (Dosen $d) => in_array($d->jabatan_akademik->value, ['lektor_kepala', 'guru_besar'], true))->count();
        $jumlahSerdos = $dtps->where('sertifikat_pendidik', true)->count();
        $jumlahPraktisi = $semuaDosenAktif->where('status_kepegawaian', StatusDosen::DosenPraktisi)->count();
        $ewmpRata = $dtps->whereNotNull('ewmp')->avg('ewmp');

        // 2. Mahasiswa & Lulusan
        $rekap3th = RekapMahasiswa::where('prodi_id', $prodi->id)
            ->whereIn('tahun', $rentang)
            ->orderBy('tahun')
            ->get();
        $rekapTs = $rekap3th->firstWhere('tahun', $tahunTs);
        $mhsAktifTs = (int) ($rekapTs?->mahasiswa_aktif ?? 0);
        $pendaftar3th = (int) $rekap3th->sum('pendaftar');
        $maba3th = (int) $rekap3th->sum('mahasiswa_baru');
        $lulusan3th = (int) $rekap3th->sum('lulusan');
        $lulusTepatWaktu3th = (int) $rekap3th->sum('lulus_tepat_waktu');

        // 3. Publikasi & Luaran (3 tahun)
        $publikasi3th = Publikasi::where('prodi_id', $prodi->id)
            ->whereIn('tahun', $rentang)
            ->get();
        $pubMinSinta4 = $publikasi3th->filter(fn (Publikasi $p) => $p->jenis->isTerakreditasiMinSinta4AtauInternasional());
        $dtpsIds = $dtps->pluck('id')->all();
        $dtpsDenganPubMinSinta4 = $pubMinSinta4->whereIn('dosen_id', $dtpsIds)->pluck('dosen_id')->unique()->count();
        $hkiBukuProduk = $publikasi3th->filter(fn (Publikasi $p) => $p->jenis->isHkiAtauBukuAtauProduk())->count();

        // 4. Penelitian & PkM (3 tahun)
        $tridharma3th = PenelitianPkm::where('prodi_id', $prodi->id)
            ->whereIn('tahun', $rentang)
            ->get();
        $penelitian = $tridharma3th->where('kategori', KategoriTridharma::Penelitian);
        $pkm = $tridharma3th->where('kategori', KategoriTridharma::Pkm);

        $totalDanaPenelitian = (int) $penelitian->sum('jumlah_dana');
        $danaPenelitianEksternal = (int) $penelitian->filter(fn (PenelitianPkm $x) => $x->sumber_dana->isEksternal())->sum('jumlah_dana');
        $totalDanaPkm = (int) $pkm->sum('jumlah_dana');

        // 5. Kerja Sama (prodi + fakultas)
        $kerjaSama = KerjaSama::where(function ($q) use ($prodi): void {
            $q->where('prodi_id', $prodi->id)
                ->orWhere(function ($q2) use ($prodi): void {
                    $q2->whereNull('prodi_id')->where('unit_id', $prodi->unit_id);
                });
        })->get();

        // 6. Prestasi Mahasiswa (3 tahun)
        $prestasi3th = PrestasiMahasiswa::where('prodi_id', $prodi->id)
            ->whereIn('tahun', $rentang)
            ->get();

        // 7. Keuangan (3 tahun)
        $keuangan3th = KeuanganProdi::where('prodi_id', $prodi->id)
            ->whereIn('tahun', $rentang)
            ->get();
        $keuanganTs = $keuangan3th->firstWhere('tahun', $tahunTs);
        $totalDanaOperasional3th = (int) $keuangan3th->sum('dana_operasional_pendidikan');

        // 8. Kelengkapan Bank Bukti (termasuk warisan universitas & fakultas)
        $buktiBerlaku = DokumenBukti::berlakuUntukProdi($prodi)->with('standarSpmi:id')->get();
        $buktiTerverifikasi = $buktiBerlaku->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm);
        $standarTerisi = $buktiTerverifikasi->flatMap(fn (DokumenBukti $b) => $b->standarSpmi->pluck('id'))->unique()->count();
        $totalStandarSpmi = StandarSpmi::where('aktif', true)->count();

        $pct = fn (float|int $bagian, float|int $total): float => $total > 0 ? round(($bagian / $total) * 100, 2) : 0.0;
        $div = fn (float|int $a, float|int $b): float => $b > 0 ? round($a / $b, 2) : 0.0;

        return [
            'prodi_kode' => $prodi->kode,
            'prodi_nama' => $prodi->nama,
            'lembaga_akreditasi' => $prodi->lembagaAkreditasi?->singkatan,
            'tahun_ts' => $tahunTs,
            'rentang_tahun' => $rentang,

            // Dosen
            'jumlah_dtps' => $jumlahDtps,
            'jumlah_dtps_doktor' => $jumlahDoktor,
            'persen_dtps_doktor' => $pct($jumlahDoktor, $jumlahDtps),
            'jumlah_dtps_min_lektor' => $jumlahMinLektor,
            'persen_dtps_min_lektor' => $pct($jumlahMinLektor, $jumlahDtps),
            'jumlah_dtps_lektor_kepala_gb' => $jumlahLkGb,
            'jumlah_dtps_serdos' => $jumlahSerdos,
            'persen_dtps_serdos' => $pct($jumlahSerdos, $jumlahDtps),
            'jumlah_dosen_praktisi' => $jumlahPraktisi,
            'ewmp_rata_rata' => $ewmpRata !== null ? round((float) $ewmpRata, 2) : 0.0,

            // Mahasiswa & Lulusan
            'mahasiswa_aktif_ts' => $mhsAktifTs,
            'rasio_mhs_per_dtps' => $div($mhsAktifTs, $jumlahDtps),
            'pendaftar_3th' => $pendaftar3th,
            'mahasiswa_baru_3th' => $maba3th,
            'rasio_pendaftar_terhadap_maba' => $div($pendaftar3th, $maba3th),
            'lulusan_3th' => $lulusan3th,
            'ipk_rata_rata_3th' => round((float) ($rekap3th->whereNotNull('ipk_rata_rata')->avg('ipk_rata_rata') ?? 0), 2),
            'masa_studi_rata_rata_3th' => round((float) ($rekap3th->whereNotNull('masa_studi_rata_rata')->avg('masa_studi_rata_rata') ?? 0), 2),
            'persen_lulus_tepat_waktu' => $pct($lulusTepatWaktu3th, $lulusan3th),
            'waktu_tunggu_rata_rata_bulan' => round((float) ($rekap3th->whereNotNull('waktu_tunggu_bulan')->avg('waktu_tunggu_bulan') ?? 0), 2),
            'kesesuaian_bidang_rata_rata_persen' => round((float) ($rekap3th->whereNotNull('kesesuaian_bidang_persen')->avg('kesesuaian_bidang_persen') ?? 0), 2),

            // Publikasi & Luaran
            'total_publikasi_3th' => $publikasi3th->count(),
            'publikasi_min_sinta4_atau_int_3th' => $pubMinSinta4->count(),
            'persen_dtps_publikasi_min_sinta4_3th' => $pct($dtpsDenganPubMinSinta4, $jumlahDtps),
            'total_sitasi_3th' => (int) $publikasi3th->sum('jumlah_sitasi'),
            'total_hki_buku_produk_3th' => $hkiBukuProduk,
            'publikasi_bersama_mhs_3th' => $publikasi3th->where('melibatkan_mahasiswa', true)->count(),

            // Penelitian & PkM
            'jumlah_penelitian_3th' => $penelitian->count(),
            'total_dana_penelitian_3th' => $totalDanaPenelitian,
            'rata_dana_penelitian_per_dtps_per_tahun' => $jumlahDtps > 0 ? (int) round($totalDanaPenelitian / ($jumlahDtps * 3)) : 0,
            'persen_dana_penelitian_eksternal' => $pct($danaPenelitianEksternal, $totalDanaPenelitian),
            'persen_penelitian_libatkan_mhs' => $pct($penelitian->where('melibatkan_mahasiswa', true)->count(), $penelitian->count()),
            'jumlah_pkm_3th' => $pkm->count(),
            'total_dana_pkm_3th' => $totalDanaPkm,
            'rata_dana_pkm_per_dtps_per_tahun' => $jumlahDtps > 0 ? (int) round($totalDanaPkm / ($jumlahDtps * 3)) : 0,
            'persen_pkm_libatkan_mhs' => $pct($pkm->where('melibatkan_mahasiswa', true)->count(), $pkm->count()),
            'jumlah_integrasi_pembelajaran_3th' => $tridharma3th->where('diintegrasikan_pembelajaran', true)->count(),

            // Kerja Sama & Prestasi
            'total_kerja_sama' => $kerjaSama->count(),
            'kerja_sama_lokal' => $kerjaSama->where('tingkat', TingkatKegiatan::LokalWilayah)->count(),
            'kerja_sama_nasional' => $kerjaSama->where('tingkat', TingkatKegiatan::Nasional)->count(),
            'kerja_sama_internasional' => $kerjaSama->where('tingkat', TingkatKegiatan::Internasional)->count(),
            'total_prestasi_3th' => $prestasi3th->count(),
            'prestasi_lokal_3th' => $prestasi3th->where('tingkat', TingkatKegiatan::LokalWilayah)->count(),
            'prestasi_nasional_3th' => $prestasi3th->where('tingkat', TingkatKegiatan::Nasional)->count(),
            'prestasi_internasional_3th' => $prestasi3th->where('tingkat', TingkatKegiatan::Internasional)->count(),

            // Keuangan
            'total_dana_operasional_3th' => $totalDanaOperasional3th,
            'dana_operasional_per_mhs_ts' => $mhsAktifTs > 0 ? (int) round(((int) ($keuanganTs?->dana_operasional_pendidikan ?? 0)) / $mhsAktifTs) : 0,

            // Bank Bukti
            'bukti_berlaku_total' => $buktiBerlaku->count(),
            'bukti_terverifikasi_lpm' => $buktiTerverifikasi->count(),
            'standar_spmi_terisi' => $standarTerisi,
            'standar_spmi_total' => $totalStandarSpmi,
            'persen_kelengkapan_standar_bukti' => $pct($standarTerisi, $totalStandarSpmi),
        ];
    }

    public function buatSnapshot(Prodi $prodi, int $tahunTs, string $nama, ?User $pembuat = null, ?string $catatan = null, bool $langsungBekukan = false): SnapshotData
    {
        $metrik = $this->hitung($prodi, $tahunTs);

        return SnapshotData::create([
            'prodi_id' => $prodi->id,
            'tahun_ts' => $tahunTs,
            'nama_snapshot' => $nama,
            'status' => $langsungBekukan ? 'beku' : 'aktif',
            'metrik_json' => $metrik,
            'catatan' => $catatan,
            'dibuat_oleh' => $pembuat?->id,
            'dibekukan_pada' => $langsungBekukan ? now() : null,
        ]);
    }

    public function segarkanSnapshot(SnapshotData $snapshot): SnapshotData
    {
        if ($snapshot->isBeku()) {
            throw new \DomainException('Snapshot yang sudah dibekukan tidak dapat diubah.');
        }

        $snapshot->update([
            'metrik_json' => $this->hitung($snapshot->prodi, $snapshot->tahun_ts),
        ]);

        return $snapshot->fresh();
    }

    public function bekukanSnapshot(SnapshotData $snapshot): SnapshotData
    {
        if ($snapshot->isBeku()) {
            return $snapshot;
        }

        $snapshot->update([
            'metrik_json' => $this->hitung($snapshot->prodi, $snapshot->tahun_ts),
            'status' => 'beku',
            'dibekukan_pada' => now(),
        ]);

        return $snapshot->fresh();
    }
}
