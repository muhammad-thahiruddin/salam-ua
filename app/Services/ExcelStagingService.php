<?php

namespace App\Services;

use App\Enums\BidangKerjaSama;
use App\Enums\DomainImpor;
use App\Enums\JabatanAkademik;
use App\Enums\JenisPublikasi;
use App\Enums\KategoriTridharma;
use App\Enums\PendidikanDosen;
use App\Enums\StatusDosen;
use App\Enums\SumberDana;
use App\Enums\SumberData;
use App\Enums\TingkatKegiatan;
use App\Models\Dosen;
use App\Models\ImporBaris;
use App\Models\ImporBatch;
use App\Models\KerjaSama;
use App\Models\KeuanganProdi;
use App\Models\KonfigurasiKonektor;
use App\Models\PenelitianPkm;
use App\Models\PrestasiMahasiswa;
use App\Models\Prodi;
use App\Models\Publikasi;
use App\Models\RekapMahasiswa;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Reader\XLSX\Reader;

class ExcelStagingService
{
    public function __construct(private readonly ExcelTemplateService $templateService) {}

    /**
     * Membaca berkas .xlsx yang diunggah, memvalidasi tiap baris, dan menyimpannya ke tabel staging.
     */
    public function prosesKeStaging(DomainImpor $domain, string $relativePathDiskLocal, string $namaFileAsli, ?User $pengunggah = null): ImporBatch
    {
        $fullPath = Storage::disk('local')->path($relativePathDiskLocal);
        if (! is_file($fullPath)) {
            throw new \RuntimeException("Berkas impor tidak ditemukan: {$relativePathDiskLocal}");
        }

        $batch = ImporBatch::create([
            'domain' => $domain,
            'nama_file' => $namaFileAsli,
            'path_file' => $relativePathDiskLocal,
            'status' => 'menunggu_validasi',
            'diunggah_oleh' => $pengunggah?->id,
        ]);

        $prodiMap = Prodi::pluck('id', 'kode')->mapWithKeys(fn ($id, $kode) => [strtoupper($kode) => $id])->all();
        $dosenMap = Dosen::whereNotNull('nidn')->pluck('id', 'nidn')->all();

        $headers = [];
        $total = 0;
        $valid = 0;
        $error = 0;
        $nidnTerlihat = [];
        $pesanRingkasan = [];

        $reader = new Reader();
        $reader->open($fullPath);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $nomorBaris => $row) {
                    $values = array_map(static function ($cell): mixed {
                        $val = $cell->getValue();
                        if ($val instanceof \DateTimeInterface) {
                            return $val->format('Y-m-d');
                        }

                        return is_string($val) ? trim($val) : $val;
                    }, $row->getCells());

                    if ($nomorBaris === 1) {
                        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $values);
                        continue;
                    }

                    // Lewati baris kosong seluruhnya
                    $nonKosong = array_filter($values, fn ($v) => $v !== null && $v !== '');
                    if ($nonKosong === []) {
                        continue;
                    }

                    $total++;
                    $payload = [];
                    foreach ($headers as $idx => $kolom) {
                        if ($kolom !== '') {
                            $payload[$kolom] = $values[$idx] ?? null;
                        }
                    }

                    $errors = $this->validasiBaris($domain, $payload, $prodiMap, $dosenMap, $nidnTerlihat);

                    if ($errors === []) {
                        $valid++;
                        ImporBaris::create([
                            'impor_batch_id' => $batch->id,
                            'nomor_baris' => $nomorBaris,
                            'payload_json' => $payload,
                            'status' => 'valid',
                        ]);
                    } else {
                        $error++;
                        $pesan = implode('; ', $errors);
                        if (count($pesanRingkasan) < 10) {
                            $pesanRingkasan[] = "Baris {$nomorBaris}: {$pesan}";
                        }
                        ImporBaris::create([
                            'impor_batch_id' => $batch->id,
                            'nomor_baris' => $nomorBaris,
                            'payload_json' => $payload,
                            'status' => 'error',
                            'pesan_error' => $pesan,
                        ]);
                    }
                }

                break; // Hanya sheet pertama
            }
        } finally {
            $reader->close();
        }

        $batch->update([
            'total_baris' => $total,
            'baris_valid' => $valid,
            'baris_error' => $error,
            'status' => $valid > 0 ? 'siap_promosi' : 'gagal',
            'ringkasan_error' => $pesanRingkasan !== [] ? implode("\n", $pesanRingkasan) : null,
        ]);

        return $batch->fresh();
    }

    /**
     * Mempromosikan seluruh baris valid pada batch staging ke tabel resmi Data Induk.
     */
    public function promosikan(ImporBatch $batch): int
    {
        if ($batch->status === 'dipromosikan') {
            throw new \DomainException('Batch impor ini sudah pernah dipromosikan.');
        }

        $barisValid = $batch->baris()->where('status', 'valid')->orderBy('nomor_baris')->get();
        if ($barisValid->isEmpty()) {
            throw new \DomainException('Tidak ada baris valid untuk dipromosikan.');
        }

        $prodiMap = Prodi::pluck('id', 'kode')->mapWithKeys(fn ($id, $kode) => [strtoupper($kode) => $id])->all();
        $dosenMap = Dosen::whereNotNull('nidn')->pluck('id', 'nidn')->all();
        $domain = $batch->domain;
        $waktu = now();
        $jumlah = 0;

        DB::transaction(function () use ($barisValid, $domain, $prodiMap, &$dosenMap, $waktu, $batch, &$jumlah): void {
            foreach ($barisValid as $baris) {
                $p = $baris->payload_json;
                $prodiId = $prodiMap[strtoupper((string) ($p['kode_prodi'] ?? ''))] ?? null;

                match ($domain) {
                    DomainImpor::Dosen => $this->simpanDosen($p, $prodiId, $waktu, $dosenMap),
                    DomainImpor::RekapMahasiswa => $this->simpanRekapMahasiswa($p, $prodiId, $waktu),
                    DomainImpor::Publikasi => $this->simpanPublikasi($p, $prodiId, $dosenMap),
                    DomainImpor::PenelitianPkm => $this->simpanPenelitianPkm($p, $prodiId, $dosenMap),
                    DomainImpor::KerjaSama => $this->simpanKerjaSama($p, $prodiId),
                    DomainImpor::PrestasiMahasiswa => $this->simpanPrestasi($p, $prodiId),
                    DomainImpor::KeuanganProdi => $this->simpanKeuangan($p, $prodiId),
                };

                $baris->update(['status' => 'dipromosikan']);
                $jumlah++;
            }

            $batch->update([
                'status' => 'dipromosikan',
                'dipromosikan_pada' => $waktu,
            ]);

            KonfigurasiKonektor::where('domain', $domain->value)->update([
                'sinkron_terakhir' => $waktu,
            ]);
        });

        return $jumlah;
    }

    /**
     * @param  array<string, mixed>  $p
     * @param  array<string, int>  $prodiMap
     * @param  array<string, int>  $dosenMap
     * @param  array<string, bool>  $nidnTerlihat
     * @return list<string>
     */
    private function validasiBaris(DomainImpor $domain, array $p, array $prodiMap, array $dosenMap, array &$nidnTerlihat): array
    {
        $errors = [];
        $kodeProdi = strtoupper(trim((string) ($p['kode_prodi'] ?? '')));

        if ($kodeProdi === '' || ! isset($prodiMap[$kodeProdi])) {
            $errors[] = "kode_prodi '{$kodeProdi}' tidak ditemukan";
        }

        if (in_array($domain, [DomainImpor::RekapMahasiswa, DomainImpor::Publikasi, DomainImpor::PenelitianPkm, DomainImpor::PrestasiMahasiswa, DomainImpor::KeuanganProdi], true)) {
            $tahun = (int) ($p['tahun'] ?? 0);
            if ($tahun < 2000 || $tahun > 2100) {
                $errors[] = 'tahun harus antara 2000–2100';
            }
        }

        if ($domain === DomainImpor::Dosen) {
            if (blank($p['nama'] ?? null)) {
                $errors[] = 'nama dosen wajib diisi';
            }
            $nidn = trim((string) ($p['nidn'] ?? ''));
            if ($nidn !== '') {
                if (isset($nidnTerlihat[$nidn])) {
                    $errors[] = "duplikasi NIDN '{$nidn}' di dalam berkas";
                }
                $nidnTerlihat[$nidn] = true;
            }
            if (! PendidikanDosen::tryFrom((string) ($p['pendidikan_terakhir'] ?? 'S2'))) {
                $errors[] = 'pendidikan_terakhir tidak valid';
            }
            if (! JabatanAkademik::tryFrom((string) ($p['jabatan_akademik'] ?? 'asisten_ahli'))) {
                $errors[] = 'jabatan_akademik tidak valid';
            }
            if (! StatusDosen::tryFrom((string) ($p['status_kepegawaian'] ?? 'dtps'))) {
                $errors[] = 'status_kepegawaian tidak valid';
            }
        }

        if ($domain === DomainImpor::Publikasi) {
            if (blank($p['judul'] ?? null)) {
                $errors[] = 'judul publikasi wajib diisi';
            }
            if (! JenisPublikasi::tryFrom((string) ($p['jenis'] ?? ''))) {
                $errors[] = 'jenis publikasi tidak valid';
            }
        }

        if ($domain === DomainImpor::PenelitianPkm) {
            if (blank($p['judul'] ?? null)) {
                $errors[] = 'judul kegiatan wajib diisi';
            }
            if (! KategoriTridharma::tryFrom((string) ($p['kategori'] ?? ''))) {
                $errors[] = 'kategori harus penelitian atau pkm';
            }
            if (! SumberDana::tryFrom((string) ($p['sumber_dana'] ?? 'internal_pt'))) {
                $errors[] = 'sumber_dana tidak valid';
            }
        }

        if ($domain === DomainImpor::KerjaSama) {
            if (blank($p['mitra'] ?? null)) {
                $errors[] = 'nama mitra wajib diisi';
            }
            if (! TingkatKegiatan::tryFrom((string) ($p['tingkat'] ?? ''))) {
                $errors[] = 'tingkat tidak valid';
            }
            if (! BidangKerjaSama::tryFrom((string) ($p['bidang'] ?? ''))) {
                $errors[] = 'bidang tidak valid';
            }
            if (blank($p['tanggal_mulai'] ?? null) || ! strtotime((string) $p['tanggal_mulai'])) {
                $errors[] = 'tanggal_mulai tidak valid (gunakan YYYY-MM-DD)';
            }
        }

        if ($domain === DomainImpor::PrestasiMahasiswa) {
            if (blank($p['nama_kegiatan'] ?? null) || blank($p['nama_mahasiswa'] ?? null) || blank($p['capaian'] ?? null)) {
                $errors[] = 'nama_kegiatan, nama_mahasiswa, dan capaian wajib diisi';
            }
            if (! TingkatKegiatan::tryFrom((string) ($p['tingkat'] ?? ''))) {
                $errors[] = 'tingkat prestasi tidak valid';
            }
        }

        return $errors;
    }

    private function keBool(mixed $value, bool $default = false): bool
    {
        if ($value === null || $value === '') {
            return $default;
        }
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'ya', 'yes', 'true', 'y'], true);
    }

    private function simpanDosen(array $p, int $prodiId, Carbon $waktu, array &$dosenMap): void
    {
        $nidn = trim((string) ($p['nidn'] ?? '')) ?: null;
        $atribut = [
            'prodi_id' => $prodiId,
            'nama' => (string) $p['nama'],
            'pendidikan_terakhir' => (string) ($p['pendidikan_terakhir'] ?? 'S2'),
            'jabatan_akademik' => (string) ($p['jabatan_akademik'] ?? 'asisten_ahli'),
            'status_kepegawaian' => (string) ($p['status_kepegawaian'] ?? 'dtps'),
            'sertifikat_pendidik' => $this->keBool($p['sertifikat_pendidik'] ?? false),
            'sertifikat_profesi' => $this->keBool($p['sertifikat_profesi'] ?? false),
            'bidang_keahlian' => $p['bidang_keahlian'] ?? null,
            'ewmp' => is_numeric($p['ewmp'] ?? null) ? (float) $p['ewmp'] : null,
            'aktif' => $this->keBool($p['aktif'] ?? true, true),
            'sumber_data' => SumberData::Excel,
            'sinkron_terakhir' => $waktu,
        ];

        $dosen = $nidn
            ? Dosen::updateOrCreate(['nidn' => $nidn], $atribut)
            : Dosen::create(array_merge(['nidn' => null], $atribut));

        if ($nidn) {
            $dosenMap[$nidn] = $dosen->id;
        }
    }

    private function simpanRekapMahasiswa(array $p, int $prodiId, Carbon $waktu): void
    {
        RekapMahasiswa::updateOrCreate(
            ['prodi_id' => $prodiId, 'tahun' => (int) $p['tahun']],
            [
                'daya_tampung' => (int) ($p['daya_tampung'] ?? 0),
                'pendaftar' => (int) ($p['pendaftar'] ?? 0),
                'lulus_seleksi' => (int) ($p['lulus_seleksi'] ?? 0),
                'mahasiswa_baru' => (int) ($p['mahasiswa_baru'] ?? 0),
                'mahasiswa_aktif' => (int) ($p['mahasiswa_aktif'] ?? 0),
                'mahasiswa_asing' => (int) ($p['mahasiswa_asing'] ?? 0),
                'lulusan' => (int) ($p['lulusan'] ?? 0),
                'ipk_rata_rata' => is_numeric($p['ipk_rata_rata'] ?? null) ? (float) $p['ipk_rata_rata'] : null,
                'masa_studi_rata_rata' => is_numeric($p['masa_studi_rata_rata'] ?? null) ? (float) $p['masa_studi_rata_rata'] : null,
                'lulus_tepat_waktu' => (int) ($p['lulus_tepat_waktu'] ?? 0),
                'waktu_tunggu_bulan' => is_numeric($p['waktu_tunggu_bulan'] ?? null) ? (float) $p['waktu_tunggu_bulan'] : null,
                'kesesuaian_bidang_persen' => is_numeric($p['kesesuaian_bidang_persen'] ?? null) ? (float) $p['kesesuaian_bidang_persen'] : null,
                'sumber_data' => SumberData::Excel,
                'sinkron_terakhir' => $waktu,
            ]
        );
    }

    private function simpanPublikasi(array $p, int $prodiId, array $dosenMap): void
    {
        $nidn = trim((string) ($p['nidn_dosen'] ?? ''));
        Publikasi::create([
            'prodi_id' => $prodiId,
            'dosen_id' => $nidn !== '' ? ($dosenMap[$nidn] ?? null) : null,
            'tahun' => (int) $p['tahun'],
            'judul' => (string) $p['judul'],
            'penulis' => $p['penulis'] ?? null,
            'jenis' => (string) $p['jenis'],
            'nama_penerbit_jurnal' => $p['nama_penerbit_jurnal'] ?? null,
            'jumlah_sitasi' => (int) ($p['jumlah_sitasi'] ?? 0),
            'melibatkan_mahasiswa' => $this->keBool($p['melibatkan_mahasiswa'] ?? false),
            'url_doi' => $p['url_doi'] ?? null,
            'sumber_data' => SumberData::Excel,
        ]);
    }

    private function simpanPenelitianPkm(array $p, int $prodiId, array $dosenMap): void
    {
        $nidn = trim((string) ($p['nidn_ketua'] ?? ''));
        PenelitianPkm::create([
            'prodi_id' => $prodiId,
            'ketua_dosen_id' => $nidn !== '' ? ($dosenMap[$nidn] ?? null) : null,
            'kategori' => (string) $p['kategori'],
            'tahun' => (int) $p['tahun'],
            'judul' => (string) $p['judul'],
            'sumber_dana' => (string) ($p['sumber_dana'] ?? 'internal_pt'),
            'jumlah_dana' => (int) ($p['jumlah_dana'] ?? 0),
            'melibatkan_mahasiswa' => $this->keBool($p['melibatkan_mahasiswa'] ?? false),
            'jumlah_mahasiswa' => (int) ($p['jumlah_mahasiswa'] ?? 0),
            'diintegrasikan_pembelajaran' => $this->keBool($p['diintegrasikan_pembelajaran'] ?? false),
            'luaran' => $p['luaran'] ?? null,
            'sumber_data' => SumberData::Excel,
        ]);
    }

    private function simpanKerjaSama(array $p, int $prodiId): void
    {
        $prodi = Prodi::find($prodiId);
        KerjaSama::create([
            'unit_id' => $prodi?->unit_id,
            'prodi_id' => $prodiId,
            'mitra' => (string) $p['mitra'],
            'tingkat' => (string) $p['tingkat'],
            'bidang' => (string) $p['bidang'],
            'jenis_dokumen' => (string) ($p['jenis_dokumen'] ?? 'MoA'),
            'nomor_dokumen' => $p['nomor_dokumen'] ?? null,
            'tanggal_mulai' => Carbon::parse((string) $p['tanggal_mulai'])->toDateString(),
            'tanggal_berakhir' => filled($p['tanggal_berakhir'] ?? null) ? Carbon::parse((string) $p['tanggal_berakhir'])->toDateString() : null,
            'manfaat_implementasi' => $p['manfaat_implementasi'] ?? null,
            'sumber_data' => SumberData::Excel,
        ]);
    }

    private function simpanPrestasi(array $p, int $prodiId): void
    {
        PrestasiMahasiswa::create([
            'prodi_id' => $prodiId,
            'tahun' => (int) $p['tahun'],
            'nama_kegiatan' => (string) $p['nama_kegiatan'],
            'nama_mahasiswa' => (string) $p['nama_mahasiswa'],
            'kategori' => in_array($p['kategori'] ?? 'akademik', ['akademik', 'non_akademik'], true) ? $p['kategori'] : 'akademik',
            'tingkat' => (string) $p['tingkat'],
            'capaian' => (string) $p['capaian'],
            'sumber_data' => SumberData::Excel,
        ]);
    }

    private function simpanKeuangan(array $p, int $prodiId): void
    {
        KeuanganProdi::updateOrCreate(
            ['prodi_id' => $prodiId, 'tahun' => (int) $p['tahun']],
            [
                'dana_operasional_pendidikan' => (int) ($p['dana_operasional_pendidikan'] ?? 0),
                'dana_penelitian' => (int) ($p['dana_penelitian'] ?? 0),
                'dana_pkm' => (int) ($p['dana_pkm'] ?? 0),
                'dana_investasi_sdm' => (int) ($p['dana_investasi_sdm'] ?? 0),
                'dana_investasi_sarpras' => (int) ($p['dana_investasi_sarpras'] ?? 0),
                'sumber_data' => SumberData::Excel,
            ]
        );
    }
}
