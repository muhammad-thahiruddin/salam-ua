<?php

namespace App\Services;

use App\Enums\JenisSurvei;
use App\Enums\KategoriTemuan;
use App\Models\Prodi;
use App\Models\RekapMahasiswa;
use App\Models\SesiPenilaian;
use App\Models\StandarSpmi;
use App\Models\Survei;
use App\Models\SurveiPartisipasi;
use App\Models\SurveiRespons;
use App\Models\TemuanAudit;
use Illuminate\Support\Facades\DB;

class SurveiService
{
    /**
     * Menyimpan respons secara ANONIM: identitas responden hanya ditulis di tabel partisipasi
     * tanpa penghubung ke tabel respons, dan waktu pengiriman dibulatkan agar tidak dapat dikorelasikan.
     *
     * @param  array<string, mixed>  $jawaban
     */
    public function kirimResponsAnonim(
        Survei $survei,
        string $kodeResponden,
        ?int $prodiId,
        ?string $konteksKelompok,
        array $jawaban
    ): SurveiPartisipasi {
        if (! $survei->sedangDibuka()) {
            throw new \DomainException('Survei sedang ditutup atau belum dibuka.');
        }

        $kodeBersih = trim($kodeResponden);
        if ($kodeBersih === '') {
            throw new \DomainException('Kode responden (NIM / NIDN / Email) wajib diisi.');
        }

        $hash = hash('sha256', strtolower($kodeBersih) . '|' . config('app.key'));

        $sudahIsi = SurveiPartisipasi::where('survei_id', $survei->id)
            ->where('identifier_hash', $hash)
            ->exists();

        if ($sudahIsi) {
            throw new \DomainException('Anda sudah pernah mengisi survei ini.');
        }

        return DB::transaction(function () use ($survei, $hash, $kodeBersih, $prodiId, $konteksKelompok, $jawaban): SurveiPartisipasi {
            // 1. Catat partisipasi saja (untuk cek SIAKAD & QR bukti pengisian)
            $partisipasi = SurveiPartisipasi::create([
                'survei_id' => $survei->id,
                'identifier_hash' => $hash,
                'kode_responden' => $kodeBersih,
                'prodi_id' => $prodiId ?? $survei->prodi_id,
                'selesai_pada' => now(),
            ]);

            // 2. Simpan jawaban di tabel terpisah TANPA FK ke partisipasi/user, dengan urutan acak & timestamp dibulatkan ke jam
            SurveiRespons::create([
                'survei_id' => $survei->id,
                'prodi_id' => $prodiId ?? $survei->prodi_id,
                'konteks_kelompok' => $konteksKelompok ? trim($konteksKelompok) : null,
                'jawaban_json' => $jawaban,
                'urutan_acak' => random_int(1, 999999),
                'dikirim_pada' => now()->startOfHour(),
            ]);

            return $partisipasi;
        });
    }

    /**
     * Menghitung analisis agregat survei dengan penegakan ambang anonimitas (default minimal 5 respons).
     *
     * @return array<string, mixed>
     */
    public function analisis(Survei $survei, ?int $prodiId = null, ?string $konteks = null): array
    {
        $query = SurveiRespons::where('survei_id', $survei->id);
        if ($prodiId) {
            $query->where('prodi_id', $prodiId);
        }
        if ($konteks !== null && $konteks !== '') {
            $query->where('konteks_kelompok', $konteks);
        }

        $respons = $query->orderBy('urutan_acak')->get();
        $jumlah = $respons->count();
        $ambang = max(1, (int) $survei->ambang_anonimitas);

        // Ambang anonimitas ditegakkan saat menampilkan rincian per kelompok/dosen atau prodi
        if ($jumlah > 0 && $jumlah < $ambang && ($konteks !== null || $prodiId !== null)) {
            return [
                'jumlah_respons' => $jumlah,
                'ambang_anonimitas' => $ambang,
                'terlindungi_anonimitas' => true,
                'indeks_kepuasan_persen' => null,
                'rerata_keseluruhan' => null,
                'per_pertanyaan' => [],
                'butir_rendah' => [],
                'tracer' => null,
            ];
        }

        $pertanyaans = $survei->pertanyaan()->orderBy('urutan')->get();
        $perPertanyaan = [];
        $butirRendah = [];
        $skorLikertSemua = [];
        $skalaMax = 4.0;

        foreach ($pertanyaans as $p) {
            $nilaiNumerik = [];
            foreach ($respons as $r) {
                $val = $r->jawaban_json[$p->kode] ?? null;
                if (is_numeric($val)) {
                    $nilaiNumerik[] = (float) $val;
                }
            }

            if ($p->tipe === 'likert_5') {
                $skalaMax = 5.0;
            }

            $rerata = count($nilaiNumerik) > 0 ? round(array_sum($nilaiNumerik) / count($nilaiNumerik), 2) : null;
            $persen = ($rerata !== null && in_array($p->tipe, ['likert_4', 'likert_5'], true))
                ? round(($rerata / ($p->tipe === 'likert_5' ? 5.0 : 4.0)) * 100, 1)
                : null;

            if ($rerata !== null && in_array($p->tipe, ['likert_4', 'likert_5'], true)) {
                $skorLikertSemua[] = $rerata;
                if ($rerata < (float) $survei->ambang_ptk) {
                    $butirRendah[] = [
                        'kode' => $p->kode,
                        'dimensi' => $p->dimensi,
                        'teks' => $p->teks,
                        'rerata' => $rerata,
                        'ambang' => (float) $survei->ambang_ptk,
                    ];
                }
            }

            $perPertanyaan[] = [
                'kode' => $p->kode,
                'dimensi' => $p->dimensi,
                'teks' => $p->teks,
                'tipe' => $p->tipe,
                'n' => count($nilaiNumerik),
                'rerata' => $rerata,
                'persen' => $persen,
            ];
        }

        $rerataKeseluruhan = count($skorLikertSemua) > 0 ? round(array_sum($skorLikertSemua) / count($skorLikertSemua), 2) : null;
        $indeksPersen = $rerataKeseluruhan !== null ? round(($rerataKeseluruhan / $skalaMax) * 100, 1) : null;

        // Ekstrak agregat khusus Tracer Study (kode standar: TR_WAKTU_TUNGGU & TR_KESESUAIAN)
        $tracer = null;
        if ($survei->jenis === JenisSurvei::TracerStudy && $jumlah > 0) {
            $waktuTunggu = [];
            $sesuaiCount = 0;
            $totalSesuaiResp = 0;

            foreach ($respons as $r) {
                $wt = $r->jawaban_json['TR_WAKTU_TUNGGU'] ?? null;
                if (is_numeric($wt)) {
                    $waktuTunggu[] = (float) $wt;
                }
                $ks = $r->jawaban_json['TR_KESESUAIAN'] ?? null;
                if (is_numeric($ks)) {
                    $totalSesuaiResp++;
                    if ((float) $ks >= 3.0) {
                        $sesuaiCount++;
                    }
                }
            }

            $tracer = [
                'waktu_tunggu_rata_rata_bulan' => count($waktuTunggu) > 0 ? round(array_sum($waktuTunggu) / count($waktuTunggu), 2) : null,
                'kesesuaian_bidang_persen' => $totalSesuaiResp > 0 ? round(($sesuaiCount / $totalSesuaiResp) * 100, 2) : null,
            ];
        }

        return [
            'jumlah_respons' => $jumlah,
            'ambang_anonimitas' => $ambang,
            'terlindungi_anonimitas' => false,
            'indeks_kepuasan_persen' => $indeksPersen,
            'rerata_keseluruhan' => $rerataKeseluruhan,
            'per_pertanyaan' => $perPertanyaan,
            'butir_rendah' => $butirRendah,
            'tracer' => $tracer,
        ];
    }

    /**
     * Membuat usulan PTK otomatis di Register Temuan Audit untuk setiap butir survei yang skornya di bawah ambang.
     */
    public function buatUsulanPtkDariSurvei(Survei $survei, SesiPenilaian $sesiTarget): int
    {
        $hasil = $this->analisis($survei);
        $standar04 = StandarSpmi::where('kode', 'STD-04')->first();
        $dibuat = 0;

        foreach ($hasil['butir_rendah'] as $b) {
            TemuanAudit::create([
                'sesi_penilaian_id' => $sesiTarget->id,
                'standar_spmi_id' => $standar04?->id,
                'kategori' => KategoriTemuan::Observasi,
                'uraian_temuan' => "[Survei: {$survei->judul}] Butir {$b['kode']} ({$b['dimensi']}) memperoleh rata-rata {$b['rerata']} (di bawah ambang {$b['ambang']}): {$b['teks']}",
                'referensi_standar' => "Hasil Survei {$survei->slug}",
            ]);
            $dibuat++;
        }

        return $dibuat;
    }

    /**
     * Menyinkronkan agregat Tracer Study ke Data Induk (rekap_mahasiswa) untuk digunakan LKPS.
     */
    public function sinkronkanTracerKeDataInduk(Survei $survei, Prodi $prodi): ?RekapMahasiswa
    {
        if ($survei->jenis !== JenisSurvei::TracerStudy) {
            throw new \DomainException('Hanya survei jenis Tracer Study yang dapat disinkronkan ke Rekap Mahasiswa.');
        }

        $hasil = $this->analisis($survei, $prodi->id);
        if ($hasil['terlindungi_anonimitas'] || ! $hasil['tracer']) {
            return null;
        }

        return RekapMahasiswa::updateOrCreate(
            ['prodi_id' => $prodi->id, 'tahun' => $survei->tahun],
            [
                'waktu_tunggu_bulan' => $hasil['tracer']['waktu_tunggu_rata_rata_bulan'],
                'kesesuaian_bidang_persen' => $hasil['tracer']['kesesuaian_bidang_persen'],
            ]
        );
    }
}
