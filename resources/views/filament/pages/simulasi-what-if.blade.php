<x-filament-panels::page>
    @php
        $daftarProdi = $this->getDaftarProdi();
        $hasil = $this->getHasilSimulasi();
        $awal = $hasil['awal'];
        $sim = $hasil['simulasi'];
    @endphp

    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Program Studi</label>
                    <select wire:model.live="prodiId" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        @foreach ($daftarProdi as $pr)
                            <option value="{{ $pr->id }}">{{ $pr->kode }} — {{ $pr->nama }} ({{ $pr->lembagaAkreditasi?->singkatan }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Tahun Sekarang (TS)</label>
                    <input type="number" wire:model.live="tahunTs" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
                <div class="flex items-end">
                    <div class="rounded-lg bg-emerald-50 px-4 py-2 text-sm text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                        Estimasi Kenaikan Poin: <strong>+{{ $hasil['total_kenaikan_poin'] ?? 0 }}</strong> poin ({{ $hasil['versi']?->kode ?? 'Belum ada instrumen aktif' }})
                    </div>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-4 md:grid-cols-4">
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-400">Tambah Doktor (S3)</label>
                    <input type="number" min="0" wire:model.live="tambahDoktor" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-400">Tambah Jafung ≥ Lektor</label>
                    <input type="number" min="0" wire:model.live="tambahLektor" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-400">Tambah % DTPS Pub. Sinta 4</label>
                    <input type="number" min="0" max="100" step="5" wire:model.live="tambahPersenPublikasi" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-400">Tambah Dana Riset/DTPS (Juta)</label>
                    <input type="number" min="0" wire:model.live="tambahDanaPenelitianJuta" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-400">Tambah Dana PkM/DTPS (Juta)</label>
                    <input type="number" min="0" wire:model.live="tambahDanaPkmJuta" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-400">Simulasi IPK Rata-Rata</label>
                    <input type="number" min="0" max="4" step="0.05" wire:model.live="targetIpk" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-400">Simulasi % Lulus Tepat Waktu</label>
                    <input type="number" min="0" max="100" step="5" wire:model.live="targetPersenKtw" class="mt-1 w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
            </div>
        </div>

        @if (! empty($awal))
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h3 class="mb-3 text-sm font-bold text-gray-900 dark:text-white">Dampak Skenario pada Indikator Kuantitatif ({{ $hasil['prodi']?->nama }})</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                        <thead>
                            <tr class="text-left text-xs uppercase text-gray-500">
                                <th class="py-2 pr-4">Butir</th>
                                <th class="py-2 pr-4">Elemen Penilaian</th>
                                <th class="py-2 px-3 text-center">Bobot</th>
                                <th class="py-2 px-3 text-center">Skor Saat Ini</th>
                                <th class="py-2 px-3 text-center">Skor What-If</th>
                                <th class="py-2 pl-3 text-right">Perubahan Poin</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($hasil['butir'] as $row)
                                <tr>
                                    <td class="py-2.5 pr-4 font-mono font-semibold">{{ $row['kode'] }}</td>
                                    <td class="py-2.5 pr-4">{{ $row['elemen'] }}</td>
                                    <td class="py-2.5 px-3 text-center">{{ $row['bobot'] }}</td>
                                    <td class="py-2.5 px-3 text-center">{{ $row['skor_awal'] ?? '—' }}</td>
                                    <td class="py-2.5 px-3 text-center font-bold text-emerald-600">{{ $row['skor_simulasi'] ?? '—' }}</td>
                                    <td class="py-2.5 pl-3 text-right font-semibold {{ $row['selisih_poin'] > 0 ? 'text-emerald-600' : 'text-gray-500' }}">
                                        {{ $row['selisih_poin'] > 0 ? '+' : '' }}{{ $row['selisih_poin'] }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-4 text-center text-gray-500">Belum ada butir kuantitatif berumus pada instrumen LAM prodi ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
