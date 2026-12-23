<x-filament-panels::page>
    @php
        $daftarProdi = $this->getDaftarProdi();
        $hasil = $this->getHasilSimulasi();
        $awal = $hasil['awal'];
    @endphp

    <style>
        .salam-wi {
            --s-card-bg: #ffffff;
            --s-card-border: #e2e8f0;
            --s-soft-bg: #f8fafc;
            --s-hover-bg: #f1f5f9;
            --s-text: #0f172a;
            --s-muted: #64748b;
            --s-input-bg: #ffffff;
            --s-input-border: #cbd5e1;
            --s-emerald-bg: #ecfdf5;
            --s-emerald-border: #a7f3d0;
            --s-emerald-text: #065f46;
            --s-badge-gray-bg: #f1f5f9;
            --s-badge-gray-text: #334155;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            color: var(--s-text);
        }

        html.dark .salam-wi,
        .dark .salam-wi {
            --s-card-bg: #18181b;
            --s-card-border: #27272a;
            --s-soft-bg: #27272a;
            --s-hover-bg: rgba(255, 255, 255, 0.04);
            --s-text: #f4f4f5;
            --s-muted: #a1a1aa;
            --s-input-bg: #09090b;
            --s-input-border: #3f3f46;
            --s-emerald-bg: rgba(16, 185, 129, 0.14);
            --s-emerald-border: rgba(16, 185, 129, 0.35);
            --s-emerald-text: #6ee7b7;
            --s-badge-gray-bg: #27272a;
            --s-badge-gray-text: #d4d4d8;
        }

        .salam-wi-card {
            background: var(--s-card-bg);
            border: 1px solid var(--s-card-border);
            border-radius: 0.75rem;
            padding: 1.25rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .salam-wi-grid3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .salam-wi-grid4 {
            margin-top: 1.25rem;
            padding-top: 1.15rem;
            border-top: 1px solid var(--s-card-border);
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.9rem;
        }

        @media (max-width: 960px) {
            .salam-wi-grid3, .salam-wi-grid4 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 540px) {
            .salam-wi-grid3, .salam-wi-grid4 {
                grid-template-columns: 1fr;
            }
        }

        .salam-wi-label {
            display: block;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--s-muted);
            margin-bottom: 0.35rem;
        }

        .salam-wi-input {
            width: 100%;
            box-sizing: border-box;
            background: var(--s-input-bg);
            color: var(--s-text);
            border: 1px solid var(--s-input-border);
            border-radius: 0.55rem;
            padding: 0.52rem 0.75rem;
            font-size: 0.875rem;
            outline: none;
        }

        .salam-wi-input:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
        }

        .salam-wi-banner {
            background: var(--s-emerald-bg);
            border: 1px solid var(--s-emerald-border);
            color: var(--s-emerald-text);
            border-radius: 0.6rem;
            padding: 0.6rem 0.9rem;
            font-size: 0.84rem;
            line-height: 1.35;
        }

        .salam-wi-table-wrap {
            background: var(--s-card-bg);
            border: 1px solid var(--s-card-border);
            border-radius: 0.75rem;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .salam-wi-head {
            padding: 0.9rem 1.2rem;
            border-bottom: 1px solid var(--s-card-border);
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--s-text);
        }

        .salam-wi-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.855rem;
        }

        .salam-wi-table thead th {
            background: var(--s-soft-bg);
            color: var(--s-muted);
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--s-card-border);
            text-align: left;
            white-space: nowrap;
        }

        .salam-wi-table tbody td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--s-card-border);
            vertical-align: top;
        }

        .salam-wi-table tbody tr:last-child td {
            border-bottom: none;
        }

        .salam-wi-table tbody tr:hover {
            background: var(--s-hover-bg);
        }

        .salam-wi-code {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.76rem;
            font-weight: 700;
            padding: 0.2rem 0.5rem;
            border-radius: 0.375rem;
            background: var(--s-badge-gray-bg);
            color: var(--s-badge-gray-text);
        }
    </style>

    <div class="salam-wi">
        <div class="salam-wi-card">
            <div class="salam-wi-grid3">
                <div>
                    <label class="salam-wi-label">Program Studi</label>
                    <select wire:model.live="prodiId" class="salam-wi-input">
                        @foreach ($daftarProdi as $pr)
                            <option value="{{ $pr->id }}">{{ $pr->kode }} — {{ $pr->nama }} ({{ $pr->lembagaAkreditasi?->singkatan }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="salam-wi-label">Tahun Sekarang (TS)</label>
                    <input type="number" wire:model.live="tahunTs" class="salam-wi-input">
                </div>
                <div>
                    <div class="salam-wi-banner">
                        Estimasi Kenaikan Poin: <strong>+{{ $hasil['total_kenaikan_poin'] ?? 0 }}</strong> poin<br>
                        <span style="font-size: 0.74rem; opacity: 0.9;">Instrumen: {{ $hasil['versi']?->kode ?? 'Belum ada instrumen aktif' }}</span>
                    </div>
                </div>
            </div>

            <div class="salam-wi-grid4">
                <div>
                    <label class="salam-wi-label">Tambah Doktor (S3)</label>
                    <input type="number" min="0" wire:model.live="tambahDoktor" class="salam-wi-input">
                </div>
                <div>
                    <label class="salam-wi-label">Tambah Jafung ≥ Lektor</label>
                    <input type="number" min="0" wire:model.live="tambahLektor" class="salam-wi-input">
                </div>
                <div>
                    <label class="salam-wi-label">Tambah % DTPS Pub. Sinta 4</label>
                    <input type="number" min="0" max="100" step="5" wire:model.live="tambahPersenPublikasi" class="salam-wi-input">
                </div>
                <div>
                    <label class="salam-wi-label">Tambah Dana Riset/DTPS (Juta)</label>
                    <input type="number" min="0" wire:model.live="tambahDanaPenelitianJuta" class="salam-wi-input">
                </div>
                <div>
                    <label class="salam-wi-label">Tambah Dana PkM/DTPS (Juta)</label>
                    <input type="number" min="0" wire:model.live="tambahDanaPkmJuta" class="salam-wi-input">
                </div>
                <div>
                    <label class="salam-wi-label">Simulasi IPK Rata-Rata</label>
                    <input type="number" min="0" max="4" step="0.05" wire:model.live="targetIpk" class="salam-wi-input">
                </div>
                <div>
                    <label class="salam-wi-label">Simulasi % Lulus Tepat Waktu</label>
                    <input type="number" min="0" max="100" step="5" wire:model.live="targetPersenKtw" class="salam-wi-input">
                </div>
            </div>
        </div>

        @if (! empty($awal))
            <div class="salam-wi-table-wrap">
                <div class="salam-wi-head">
                    Dampak Skenario pada Indikator Kuantitatif ({{ $hasil['prodi']?->nama }})
                </div>
                <div style="overflow-x: auto;">
                    <table class="salam-wi-table">
                        <thead>
                            <tr>
                                <th style="width: 90px;">Butir</th>
                                <th>Elemen Penilaian</th>
                                <th style="text-align: center; width: 80px;">Bobot</th>
                                <th style="text-align: center; width: 115px;">Skor Saat Ini</th>
                                <th style="text-align: center; width: 115px;">Skor What-If</th>
                                <th style="text-align: right; width: 135px;">Perubahan Poin</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($hasil['butir'] as $row)
                                <tr>
                                    <td><span class="salam-wi-code">{{ $row['kode'] }}</span></td>
                                    <td>{{ $row['elemen'] }}</td>
                                    <td style="text-align: center;">{{ $row['bobot'] }}</td>
                                    <td style="text-align: center;">{{ $row['skor_awal'] ?? '—' }}</td>
                                    <td style="text-align: center; font-weight: 700; color: #10b981;">{{ $row['skor_simulasi'] ?? '—' }}</td>
                                    <td style="text-align: right; font-weight: 700; color: {{ $row['selisih_poin'] > 0 ? '#10b981' : 'var(--s-muted)' }};">
                                        {{ $row['selisih_poin'] > 0 ? '+' : '' }}{{ $row['selisih_poin'] }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 1.5rem; color: var(--s-muted);">
                                        Belum ada butir kuantitatif berumus pada instrumen LAM prodi ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
