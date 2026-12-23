<x-filament-panels::page>
    @php
        $daftarProdi = $this->getDaftarProdi();
        $prodi = $this->getProdiTerpilih();
        $data = $this->getDataMatriks();
        $r = $data['ringkasan'];
        $panelId = \Filament\Facades\Filament::getCurrentPanel()?->getId() ?? 'unit';
        $urlPerButir = \App\Filament\Pages\BuktiPerButirLam::getUrl(panel: $panelId);
    @endphp

    <style>
        .salam-ui {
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
            --s-emerald-sub: #059669;
            --s-amber-bg: #fffbeb;
            --s-amber-border: #fde68a;
            --s-amber-text: #92400e;
            --s-amber-sub: #d97706;
            --s-rose-bg: #fff1f2;
            --s-rose-border: #fecdd3;
            --s-rose-text: #9f1239;
            --s-rose-sub: #e11d48;
            --s-badge-gray-bg: #f1f5f9;
            --s-badge-gray-text: #334155;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            color: var(--s-text);
        }

        html.dark .salam-ui,
        .dark .salam-ui {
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
            --s-emerald-sub: #34d399;
            --s-amber-bg: rgba(245, 158, 11, 0.14);
            --s-amber-border: rgba(245, 158, 11, 0.35);
            --s-amber-text: #fcd34d;
            --s-amber-sub: #fbbf24;
            --s-rose-bg: rgba(244, 63, 94, 0.14);
            --s-rose-border: rgba(244, 63, 94, 0.35);
            --s-rose-text: #fda4af;
            --s-rose-sub: #fb7185;
            --s-badge-gray-bg: #27272a;
            --s-badge-gray-text: #d4d4d8;
        }

        .salam-card {
            background: var(--s-card-bg);
            border: 1px solid var(--s-card-border);
            border-radius: 0.75rem;
            padding: 1.15rem 1.25rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .salam-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1rem;
        }

        .salam-field {
            flex: 1 1 280px;
            max-width: 440px;
        }

        .salam-label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--s-muted);
            margin-bottom: 0.4rem;
        }

        .salam-select {
            width: 100%;
            background: var(--s-input-bg);
            color: var(--s-text);
            border: 1px solid var(--s-input-border);
            border-radius: 0.55rem;
            padding: 0.55rem 0.8rem;
            font-size: 0.875rem;
            line-height: 1.3;
            outline: none;
        }

        .salam-select:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
        }

        .salam-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.65rem;
        }

        .salam-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.35rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.78rem;
            font-weight: 600;
            background: var(--s-badge-gray-bg);
            color: var(--s-badge-gray-text);
            border: 1px solid var(--s-card-border);
        }

        .salam-pill-emerald {
            background: var(--s-emerald-bg);
            color: var(--s-emerald-text);
            border-color: var(--s-emerald-border);
        }

        .salam-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.5rem 0.9rem;
            border-radius: 0.55rem;
            font-size: 0.82rem;
            font-weight: 600;
            background: #059669;
            color: #ffffff !important;
            text-decoration: none;
            transition: background 0.15s ease;
        }

        .salam-btn:hover {
            background: #047857;
        }

        .salam-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }

        @media (max-width: 960px) {
            .salam-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 520px) {
            .salam-kpi-grid {
                grid-template-columns: 1fr;
            }
        }

        .salam-kpi {
            border-radius: 0.75rem;
            padding: 1rem 1.15rem;
            border: 1px solid var(--s-card-border);
            background: var(--s-card-bg);
        }

        .salam-kpi-emerald {
            background: var(--s-emerald-bg);
            border-color: var(--s-emerald-border);
        }

        .salam-kpi-amber {
            background: var(--s-amber-bg);
            border-color: var(--s-amber-border);
        }

        .salam-kpi-rose {
            background: var(--s-rose-bg);
            border-color: var(--s-rose-border);
        }

        .salam-kpi-title {
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--s-muted);
        }

        .salam-kpi-emerald .salam-kpi-title { color: var(--s-emerald-text); }
        .salam-kpi-amber .salam-kpi-title { color: var(--s-amber-text); }
        .salam-kpi-rose .salam-kpi-title { color: var(--s-rose-text); }

        .salam-kpi-val {
            margin-top: 0.35rem;
            font-size: 1.65rem;
            font-weight: 800;
            line-height: 1.15;
            color: var(--s-text);
        }

        .salam-kpi-emerald .salam-kpi-val { color: var(--s-emerald-text); }
        .salam-kpi-amber .salam-kpi-val { color: var(--s-amber-text); }
        .salam-kpi-rose .salam-kpi-val { color: var(--s-rose-text); }

        .salam-kpi-sub {
            margin-top: 0.25rem;
            font-size: 0.75rem;
            color: var(--s-muted);
        }

        .salam-kpi-emerald .salam-kpi-sub { color: var(--s-emerald-sub); }
        .salam-kpi-amber .salam-kpi-sub { color: var(--s-amber-sub); }
        .salam-kpi-rose .salam-kpi-sub { color: var(--s-rose-sub); }

        .salam-progress {
            margin-top: 0.55rem;
            height: 6px;
            width: 100%;
            border-radius: 9999px;
            background: rgba(16, 185, 129, 0.2);
            overflow: hidden;
        }

        .salam-progress > div {
            height: 100%;
            background: #10b981;
            border-radius: 9999px;
        }

        .salam-table-wrap {
            background: var(--s-card-bg);
            border: 1px solid var(--s-card-border);
            border-radius: 0.75rem;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .salam-table-scroll {
            overflow-x: auto;
        }

        .salam-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.855rem;
        }

        .salam-table thead th {
            background: var(--s-soft-bg);
            color: var(--s-muted);
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--s-card-border);
            text-align: left;
            white-space: nowrap;
        }

        .salam-table tbody td {
            padding: 0.8rem 1rem;
            border-bottom: 1px solid var(--s-card-border);
            vertical-align: top;
        }

        .salam-table tbody tr:last-child td {
            border-bottom: none;
        }

        .salam-table tbody tr:hover {
            background: var(--s-hover-bg);
        }

        .salam-code {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.2rem 0.55rem;
            border-radius: 0.375rem;
            background: var(--s-badge-gray-bg);
            color: var(--s-badge-gray-text);
            white-space: nowrap;
        }

        .salam-std-name {
            font-weight: 600;
            color: var(--s-text);
            line-height: 1.35;
        }

        .salam-std-sub {
            margin-top: 0.15rem;
            font-size: 0.75rem;
            color: var(--s-muted);
        }

        .salam-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.22rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.74rem;
            font-weight: 600;
            white-space: nowrap;
            border: 1px solid transparent;
        }

        .salam-badge-hijau {
            background: var(--s-emerald-bg);
            color: var(--s-emerald-text);
            border-color: var(--s-emerald-border);
        }

        .salam-badge-kuning {
            background: var(--s-amber-bg);
            color: var(--s-amber-text);
            border-color: var(--s-amber-border);
        }

        .salam-badge-merah {
            background: var(--s-rose-bg);
            color: var(--s-rose-text);
            border-color: var(--s-rose-border);
        }

        .salam-doc-list {
            margin: 0;
            padding-left: 1.1rem;
            font-size: 0.78rem;
            color: var(--s-muted);
            line-height: 1.45;
        }

        .salam-section-head {
            padding: 0.9rem 1.15rem;
            border-bottom: 1px solid var(--s-card-border);
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--s-text);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
    </style>

    <div class="salam-ui">
        {{-- Filter Prodi & Info UPPS/LAM --}}
        <div class="salam-card">
            <div class="salam-toolbar">
                <div class="salam-field">
                    <label for="prodiSelect" class="salam-label">Pilih Program Studi</label>
                    <select id="prodiSelect" wire:model.live="prodiId" class="salam-select">
                        @foreach ($daftarProdi as $item)
                            <option value="{{ $item->id }}">
                                {{ $item->kode }} — {{ $item->nama }} ({{ $item->lembagaAkreditasi?->singkatan }})
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($prodi)
                    <div class="salam-meta">
                        <span class="salam-pill">UPPS: {{ $prodi->unit?->nama }}</span>
                        <span class="salam-pill salam-pill-emerald">LAM: {{ $prodi->lembagaAkreditasi?->singkatan }}</span>
                        <a href="{{ $urlPerButir }}" class="salam-btn">
                            Kelola Bukti per Butir LAM →
                        </a>
                    </div>
                @endif
            </div>
        </div>

        {{-- 4 Kartu Ringkasan KPI --}}
        <div class="salam-kpi-grid">
            <div class="salam-kpi salam-kpi-emerald">
                <div class="salam-kpi-title">Lengkap (Terverifikasi LPM)</div>
                <div class="salam-kpi-val">{{ $r['hijau'] }} / {{ $r['total_standar'] }}</div>
                <div class="salam-kpi-sub">{{ $r['persen_hijau'] }}% standar terpenuhi</div>
                <div class="salam-progress">
                    <div style="width: {{ min(100, max(0, (float) $r['persen_hijau'])) }}%"></div>
                </div>
            </div>

            <div class="salam-kpi salam-kpi-amber">
                <div class="salam-kpi-title">Belum Terverifikasi LPM</div>
                <div class="salam-kpi-val">{{ $r['kuning'] }}</div>
                <div class="salam-kpi-sub">Draf / diajukan GPM / validasi UPM</div>
            </div>

            <div class="salam-kpi salam-kpi-rose">
                <div class="salam-kpi-title">Belum Ada Bukti</div>
                <div class="salam-kpi-val">{{ $r['merah'] }}</div>
                <div class="salam-kpi-sub">Prioritas pengumpulan bukti</div>
            </div>

            <div class="salam-kpi">
                <div class="salam-kpi-title">Total Bukti Berlaku</div>
                <div class="salam-kpi-val">{{ $r['total_bukti'] }}</div>
                <div class="salam-kpi-sub">{{ $r['terverifikasi'] }} terverifikasi (termasuk warisan)</div>
            </div>
        </div>

        {{-- Tabel Matriks 16 Standar SPMI --}}
        <div class="salam-table-wrap">
            <div class="salam-section-head">
                <span>Peta Kelengkapan 16 Standar SPMI (Permendiktisaintek 39/2025 + Tambahan BAB III)</span>
            </div>
            <div class="salam-table-scroll">
                <table class="salam-table">
                    <thead>
                        <tr>
                            <th style="width: 90px;">Kode</th>
                            <th>Darma / Standar SPMI</th>
                            <th style="text-align: center; width: 220px;">Status</th>
                            <th style="text-align: center; width: 130px;">Bukti (Verif/Total)</th>
                            <th style="width: 30%;">Dokumen Terkait</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['baris'] as $row)
                            @php
                                $badgeClass = match ($row['status']) {
                                    'hijau' => 'salam-badge-hijau',
                                    'kuning' => 'salam-badge-kuning',
                                    default => 'salam-badge-merah',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <span class="salam-code">{{ $row['standar']->kode }}</span>
                                </td>
                                <td>
                                    <div class="salam-std-name">{{ $row['standar']->nama }}</div>
                                    <div class="salam-std-sub">
                                        {{ $row['standar']->darma }} · {{ $row['standar']->kelompok }} · {{ $row['standar']->pasal_rujukan }}
                                    </div>
                                </td>
                                <td style="text-align: center;">
                                    <span class="salam-badge {{ $badgeClass }}">{{ $row['label'] }}</span>
                                </td>
                                <td style="text-align: center; font-weight: 700; white-space: nowrap;">
                                    {{ $row['terverifikasi'] }} / {{ $row['total'] }}
                                </td>
                                <td>
                                    @if (count($row['contoh_judul']) > 0)
                                        <ul class="salam-doc-list">
                                            @foreach ($row['contoh_judul'] as $judul)
                                                <li>{{ $judul }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span style="color: var(--s-muted); font-style: italic;">Belum ada dokumen</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pemetaan Bukti ke Kode Butir LAM --}}
        @if ($data['tag_lam']->isNotEmpty())
            <div class="salam-table-wrap">
                <div class="salam-section-head">
                    <span>Ringkasan Pemetaan Bukti ke Kode Butir LAM ({{ $data['tag_lam']->count() }} tautan)</span>
                </div>
                <div class="salam-table-scroll">
                    <table class="salam-table">
                        <thead>
                            <tr>
                                <th>Lembaga</th>
                                <th>Kode Butir</th>
                                <th>Kode Bukti</th>
                                <th>Judul Dokumen</th>
                                <th>Status Validasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['tag_lam'] as $tag)
                                <tr>
                                    <td style="font-weight: 600;">{{ $tag['lembaga'] }}</td>
                                    <td><span class="salam-code">{{ $tag['kode_butir'] }}</span></td>
                                    <td><span class="salam-code">{{ $tag['kode_bukti'] }}</span></td>
                                    <td>{{ $tag['judul'] }}</td>
                                    <td>{{ $tag['status'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
