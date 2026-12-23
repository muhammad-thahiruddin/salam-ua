<?php

namespace App\Services;

use App\Models\Prodi;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Spatie\Permission\Models\Role;

class ImporUserExcelService
{
    /**
     * Membuat template .xlsx untuk impor massal akun pengelola mutu, prodi, UPPS, dan auditor.
     */
    public function buatTemplate(): string
    {
        $dir = storage_path('app/private/templates');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $path = $dir . DIRECTORY_SEPARATOR . 'template_impor_akun_salam_ua.xlsx';

        $headers = [
            'nama',
            'email',
            'password',
            'peran',
            'kode_unit',
            'kode_prodi',
            'nidn',
            'no_wa',
        ];

        $contohBaris = [
            ['Dr. Ahmad Fauzi, M.Kom.', 'kaprodi.ti@annuqayah.ac.id', 'SalamUA2026!', 'kaprodi', 'FTTD', 'TI', '0712038901', '6281234567890'],
            ['Siti Aminah, M.T.', 'gpm.kb@annuqayah.ac.id', '', 'gpm', 'FTTD', 'KB', '0715049002', '6281298765432'],
            ['Dr. H. Zainul Arifin, M.Pd.', 'dekan.ftk@annuqayah.ac.id', '', 'dekan', 'FTK', '', '0701028001', '6281333444555'],
            ['Dr. Nurul Hasanah, M.Si.', 'auditor.kimia@annuqayah.ac.id', '', 'auditor', 'FST', 'KIM', '0705068503', '6281555666777'],
        ];

        $writer = new Writer();
        $writer->openToFile($path);

        $headerStyle = (new Style())->setFontBold();
        $writer->addRow(Row::fromValues($headers, $headerStyle));

        foreach ($contohBaris as $baris) {
            $writer->addRow(Row::fromValues($baris));
        }

        $writer->close();

        return $path;
    }

    /**
     * Mengimpor akun pengguna dari berkas .xlsx.
     *
     * @return array{dibuat: int, diperbarui: int, dilewati: int, pesan_error: list<string>}
     */
    public function imporDariFile(string $fullPath, string $passwordDefault = 'SalamUA2026!'): array
    {
        if (! is_file($fullPath)) {
            throw new \RuntimeException('Berkas Excel tidak ditemukan.');
        }

        $roleValid = Role::pluck('name')->map(fn ($r) => strtolower((string) $r))->all();
        $unitMap = Unit::all()->keyBy(fn (Unit $u) => strtoupper(trim($u->kode)));
        $prodiMap = Prodi::all()->keyBy(fn (Prodi $p) => strtoupper(trim($p->kode)));

        $dibuat = 0;
        $diperbarui = 0;
        $dilewati = 0;
        $pesanError = [];

        $reader = new Reader();
        $reader->open($fullPath);

        $headers = null;
        $barisKe = 0;

        DB::transaction(function () use (
            $reader,
            &$headers,
            &$barisKe,
            &$dibuat,
            &$diperbarui,
            &$dilewati,
            &$pesanError,
            $roleValid,
            $unitMap,
            $prodiMap,
            $passwordDefault
        ): void {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $barisKe++;
                    $values = array_map(
                        fn ($v): string => is_scalar($v) ? trim((string) $v) : '',
                        $row->toArray()
                    );

                    if ($headers === null) {
                        $headers = array_map(fn ($h) => strtolower(trim($h)), $values);

                        continue;
                    }

                    if (implode('', $values) === '') {
                        continue;
                    }

                    $data = [];
                    foreach ($headers as $idx => $col) {
                        $data[$col] = $values[$idx] ?? '';
                    }

                    $nama = $data['nama'] ?? '';
                    $email = strtolower($data['email'] ?? '');
                    $peranRaw = $data['peran'] ?? '';

                    if ($nama === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $dilewati++;
                        $pesanError[] = "Baris {$barisKe}: nama atau email tidak valid ({$email}).";

                        continue;
                    }

                    $daftarPeran = collect(preg_split('/[;,|]+/', $peranRaw) ?: [])
                        ->map(fn ($r) => strtolower(trim((string) $r)))
                        ->filter(fn ($r) => $r !== '' && in_array($r, $roleValid, true))
                        ->values()
                        ->all();

                    if ($daftarPeran === []) {
                        $dilewati++;
                        $pesanError[] = "Baris {$barisKe} ({$email}): peran '{$peranRaw}' tidak dikenali.";

                        continue;
                    }

                    $kodeUnit = strtoupper($data['kode_unit'] ?? '');
                    $kodeProdi = strtoupper($data['kode_prodi'] ?? '');

                    $prodi = $kodeProdi !== '' ? $prodiMap->get($kodeProdi) : null;
                    $unit = $kodeUnit !== '' ? $unitMap->get($kodeUnit) : null;

                    if ($prodi && ! $unit) {
                        $unit = $prodi->unit;
                    }

                    $existing = User::where('email', $email)->first();
                    $passwordBaru = $data['password'] ?? '';

                    if ($existing) {
                        $update = [
                            'name' => $nama,
                            'unit_id' => $unit?->id ?? $existing->unit_id,
                            'prodi_id' => $prodi?->id ?? ($kodeProdi === '' ? null : $existing->prodi_id),
                            'nidn' => ($data['nidn'] ?? '') !== '' ? $data['nidn'] : $existing->nidn,
                            'no_wa' => ($data['no_wa'] ?? '') !== '' ? $data['no_wa'] : $existing->no_wa,
                        ];

                        if ($passwordBaru !== '' && strlen($passwordBaru) >= 8) {
                            $update['password'] = Hash::make($passwordBaru);
                        }

                        $existing->update($update);
                        $existing->syncRoles($daftarPeran);
                        $diperbarui++;
                    } else {
                        $sandi = strlen($passwordBaru) >= 8 ? $passwordBaru : $passwordDefault;
                        $user = User::create([
                            'name' => $nama,
                            'email' => $email,
                            'password' => Hash::make($sandi),
                            'unit_id' => $unit?->id,
                            'prodi_id' => $prodi?->id,
                            'nidn' => ($data['nidn'] ?? '') !== '' ? $data['nidn'] : null,
                            'no_wa' => ($data['no_wa'] ?? '') !== '' ? $data['no_wa'] : null,
                        ]);
                        $user->syncRoles($daftarPeran);
                        $dibuat++;
                    }
                }

                break; // hanya proses sheet pertama
            }
        });

        $reader->close();

        return [
            'dibuat' => $dibuat,
            'diperbarui' => $diperbarui,
            'dilewati' => $dilewati,
            'pesan_error' => array_slice($pesanError, 0, 8),
        ];
    }
}
