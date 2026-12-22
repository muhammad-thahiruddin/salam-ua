<x-filament-panels::page>
    @php
        $daftarProdi = $this->getDaftarProdi();
        $prodi = $this->getProdiTerpilih();
        $data = $this->getDataMatriks();
        $r = $data['ringkasan'];
    @endphp

    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div class="w-full md:max-w-md">
                    <label for="prodiSelect" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Pilih Program Studi
                    </label>
                    <select id="prodiSelect" wire:model.live="prodiId"
                        class="block w-full rounded-lg border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        @foreach ($daftarProdi as $item)
                            <option value="{{ $item->id }}">
                                {{ $item->kode }} — {{ $item->nama }} ({{ $item->lembagaAkreditasi?->singkatan }})
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($prodi)
                    <div class="text-sm text-gray-600 dark:text-gray-400">
                        <div><strong>UPPS:</strong> {{ $prodi->unit?->nama }}</div>
                        <div><strong>Lembaga Akreditasi:</strong> {{ $prodi->lembagaAkreditasi?->singkatan }}</div>
                    </div>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-900 dark:bg-emerald-950/40">
                <div class="text-xs font-medium text-emerald-700 dark:text-emerald-300">Lengkap (Terverifikasi LPM)</div>
                <div class="mt-1 text-2xl font-bold text-emerald-800 dark:text-emerald-200">{{ $r['hijau'] }} / {{ $r['total_standar'] }}</div>
                <div class="text-xs text-emerald-600 dark:text-emerald-400">{{ $r['persen_hijau'] }}% standar terpenuhi</div>
            </div>
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950/40">
                <div class="text-xs font-medium text-amber-700 dark:text-amber-300">Belum Terverifikasi LPM</div>
                <div class="mt-1 text-2xl font-bold text-amber-800 dark:text-amber-200">{{ $r['kuning'] }}</div>
                <div class="text-xs text-amber-600 dark:text-amber-400">Draf / diajukan / validasi UPM</div>
            </div>
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-900 dark:bg-rose-950/40">
                <div class="text-xs font-medium text-rose-700 dark:text-rose-300">Belum Ada Bukti</div>
                <div class="mt-1 text-2xl font-bold text-rose-800 dark:text-rose-200">{{ $r['merah'] }}</div>
                <div class="text-xs text-rose-600 dark:text-rose-400">Prioritas pengumpulan bukti</div>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Bukti Berlaku</div>
                <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $r['total_bukti'] }}</div>
                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $r['terverifikasi'] }} terverifikasi (termasuk warisan)</div>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                    <thead class="bg-gray-50 dark:bg-gray-800/60">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Kode</th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Darma / Standar SPMI</th>
                            <th class="px-4 py-3 text-center font-semibold text-gray-700 dark:text-gray-300">Status</th>
                            <th class="px-4 py-3 text-center font-semibold text-gray-700 dark:text-gray-300">Bukti (Verif/Total)</th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Dokumen Terkait</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($data['baris'] as $row)
                            @php
                                $badgeClass = match ($row['status']) {
                                    'hijau' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300',
                                    'kuning' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300',
                                    default => 'bg-rose-100 text-rose-800 dark:bg-rose-900/50 dark:text-rose-300',
                                };
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-gray-600 dark:text-gray-400">
                                    {{ $row['standar']->kode }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900 dark:text-white">{{ $row['standar']->nama }}</div>
                                    <div class="text-xs text-gray-500">{{ $row['standar']->darma }} · {{ $row['standar']->kelompok }} · {{ $row['standar']->pasal_rujukan }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeClass }}">
                                        {{ $row['label'] }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center font-semibold text-gray-800 dark:text-gray-200">
                                    {{ $row['terverifikasi'] }} / {{ $row['total'] }}
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">
                                    @if (count($row['contoh_judul']) > 0)
                                        <ul class="list-disc space-y-0.5 pl-4">
                                            @foreach ($row['contoh_judul'] as $judul)
                                                <li>{{ $judul }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span class="italic text-gray-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($data['tag_lam']->isNotEmpty())
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h3 class="mb-3 text-sm font-semibold text-gray-900 dark:text-white">Pemetaan Bukti ke Kode Butir LAM</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs dark:divide-gray-800">
                        <thead>
                            <tr>
                                <th class="px-3 py-2 text-left">Lembaga</th>
                                <th class="px-3 py-2 text-left">Kode Butir</th>
                                <th class="px-3 py-2 text-left">Kode Bukti</th>
                                <th class="px-3 py-2 text-left">Judul</th>
                                <th class="px-3 py-2 text-left">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($data['tag_lam'] as $tag)
                                <tr>
                                    <td class="px-3 py-2 font-semibold">{{ $tag['lembaga'] }}</td>
                                    <td class="px-3 py-2 font-mono">{{ $tag['kode_butir'] }}</td>
                                    <td class="px-3 py-2 font-mono">{{ $tag['kode_bukti'] }}</td>
                                    <td class="px-3 py-2">{{ $tag['judul'] }}</td>
                                    <td class="px-3 py-2">{{ $tag['status'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
