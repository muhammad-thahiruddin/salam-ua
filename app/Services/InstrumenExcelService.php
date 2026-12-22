<?php

namespace App\Services;

use App\Enums\KlasterStandar;
use App\Enums\TipeButir;
use App\Models\ButirInstrumen;
use App\Models\KriteriaInstrumen;
use App\Models\StandarSpmi;
use App\Models\VersiInstrumen;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

class InstrumenExcelService
{
    /**
     * Membuat berkas template .xlsx baku untuk mengimpor butir instrumen LAM baru.
     */
    public function buatTemplate(): string
    {
        $dir = storage_path('app/private/templates');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $path = $dir . DIRECTORY_SEPARATOR . 'template_instrumen_lam.xlsx';
        $headers = [
            'kode_kriteria',
            'nama_kriteria',
            'syarat_rerata_kriteria',
            'syarat_min_butir_kriteria',
            'urutan',
            'kode_butir',
            'elemen',
            'deskriptor',
            'klaster',
            'tahap_ppepp',
            'bobot',
            'tipe_butir',
            'rumus_kuantitatif',
            'is_syarat_perlu',
            'skor_minimal_syarat_perlu',
            'bukti_diharapkan',
            'rubrik_4',
            'rubrik_3',
            'rubrik_2',
            'rubrik_1',
            'kode_standar_spmi',
        ];

        $contoh = [
            'C1',
            'Budaya Mutu',
            3.20,
            3.00,
            1,
            '1.1.A',
            'Penetapan kebijakan, standar, dan indikator tata kelola internal UPPS/PT',
            'Ketersediaan kebijakan, standar, indikator, dan SOP administrasi akademik, keuangan, SDM, dan PPEPP.',
            'I',
            'Penetapan',
            3.0,
            'kualitatif',
            '',
            'ya',
            3.0,
            'SK Kebijakan SPMI, Manual Mutu, SOP Akademik/Keuangan/SDM',
            'Sangat lengkap dan sahih mencakup seluruh aspek.',
            'Lengkap dan sahih mencakup aspek utama.',
            'Cukup lengkap.',
            'Kurang lengkap.',
            'STD-04',
        ];

        $writer = new Writer();
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headers, (new Style())->setFontBold()));
        $writer->addRow(Row::fromValues($contoh));
        $writer->close();

        return $path;
    }

    /**
     * Mengimpor butir instrumen dari berkas Excel ke dalam VersiInstrumen tertentu.
     */
    public function imporKeVersi(VersiInstrumen $versi, string $relativePathDiskLocal): int
    {
        $fullPath = Storage::disk('local')->path($relativePathDiskLocal);
        if (! is_file($fullPath)) {
            throw new \RuntimeException("Berkas instrumen tidak ditemukan: {$relativePathDiskLocal}");
        }

        $standarMap = StandarSpmi::pluck('id', 'kode')->mapWithKeys(fn ($id, $kode) => [strtoupper($kode) => $id])->all();
        $headers = [];
        $barisList = [];

        $reader = new Reader();
        $reader->open($fullPath);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $idx => $row) {
                    $vals = array_map(static fn ($c) => is_string($c->getValue()) ? trim($c->getValue()) : $c->getValue(), $row->getCells());
                    if ($idx === 1) {
                        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $vals);
                        continue;
                    }
                    if (array_filter($vals, fn ($v) => $v !== null && $v !== '') === []) {
                        continue;
                    }
                    $data = [];
                    foreach ($headers as $i => $h) {
                        if ($h !== '') {
                            $data[$h] = $vals[$i] ?? null;
                        }
                    }
                    $barisList[] = $data;
                }
                break;
            }
        } finally {
            $reader->close();
        }

        $jumlah = 0;

        DB::transaction(function () use ($versi, $barisList, $standarMap, &$jumlah): void {
            $kriteriaCache = [];
            $urutanKriteria = (int) ($versi->kriteria()->max('urutan') ?? 0);

            foreach ($barisList as $i => $d) {
                $kodeKrit = trim((string) ($d['kode_kriteria'] ?? ''));
                $kodeButir = trim((string) ($d['kode_butir'] ?? ''));
                if ($kodeKrit === '' || $kodeButir === '') {
                    continue;
                }

                if (! isset($kriteriaCache[$kodeKrit])) {
                    $urutanKriteria++;
                    $kriteriaCache[$kodeKrit] = KriteriaInstrumen::updateOrCreate(
                        ['versi_instrumen_id' => $versi->id, 'kode' => $kodeKrit],
                        [
                            'urutan' => $urutanKriteria,
                            'nama' => (string) ($d['nama_kriteria'] ?: $kodeKrit),
                            'syarat_rerata_minimal' => is_numeric($d['syarat_rerata_kriteria'] ?? null) ? (float) $d['syarat_rerata_kriteria'] : null,
                            'syarat_semua_butir_minimal' => is_numeric($d['syarat_min_butir_kriteria'] ?? null) ? (float) $d['syarat_min_butir_kriteria'] : null,
                        ]
                    );
                }

                /** @var KriteriaInstrumen $krit */
                $krit = $kriteriaCache[$kodeKrit];
                $klaster = KlasterStandar::tryFrom(strtoupper((string) ($d['klaster'] ?? 'P'))) ?? KlasterStandar::Proses;
                $tipe = TipeButir::tryFrom(strtolower((string) ($d['tipe_butir'] ?? 'kualitatif'))) ?? TipeButir::Kualitatif;
                $isSyarat = in_array(strtolower(trim((string) ($d['is_syarat_perlu'] ?? ''))), ['1', 'ya', 'yes', 'true'], true);

                $butir = ButirInstrumen::updateOrCreate(
                    ['kriteria_instrumen_id' => $krit->id, 'kode' => $kodeButir],
                    [
                        'urutan' => is_numeric($d['urutan'] ?? null) ? (int) $d['urutan'] : ($i + 1),
                        'elemen' => (string) ($d['elemen'] ?? $kodeButir),
                        'deskriptor' => $d['deskriptor'] ?: null,
                        'klaster' => $klaster,
                        'tahap_ppepp' => $d['tahap_ppepp'] ?: null,
                        'bobot' => is_numeric($d['bobot'] ?? null) ? (float) $d['bobot'] : 0.0,
                        'tipe_butir' => $tipe,
                        'rumus_kuantitatif' => $d['rumus_kuantitatif'] ?: null,
                        'is_syarat_perlu' => $isSyarat,
                        'skor_minimal_syarat_perlu' => $isSyarat
                            ? (is_numeric($d['skor_minimal_syarat_perlu'] ?? null) ? (float) $d['skor_minimal_syarat_perlu'] : 3.0)
                            : null,
                        'bukti_diharapkan' => $d['bukti_diharapkan'] ?: null,
                        'rubrik_json' => array_filter([
                            '4' => $d['rubrik_4'] ?? null,
                            '3' => $d['rubrik_3'] ?? null,
                            '2' => $d['rubrik_2'] ?? null,
                            '1' => $d['rubrik_1'] ?? null,
                        ], fn ($v) => filled($v)),
                    ]
                );

                // Tautkan crosswalk standar SPMI (bisa dipisah koma, mis. "STD-04,STD-06")
                $kodeStandarRaw = (string) ($d['kode_standar_spmi'] ?? '');
                if ($kodeStandarRaw !== '') {
                    $ids = [];
                    foreach (explode(',', $kodeStandarRaw) as $ks) {
                        $ks = strtoupper(trim($ks));
                        if (isset($standarMap[$ks])) {
                            $ids[] = $standarMap[$ks];
                        }
                    }
                    if ($ids !== []) {
                        $butir->standarSpmi()->syncWithoutDetaching($ids);
                    }
                }

                $jumlah++;
            }

            // Perbarui bobot_total tiap kriteria
            foreach ($versi->kriteria()->with('butir')->get() as $k) {
                $k->update(['bobot_total' => $k->butir->sum('bobot')]);
            }
        });

        return $jumlah;
    }
}
