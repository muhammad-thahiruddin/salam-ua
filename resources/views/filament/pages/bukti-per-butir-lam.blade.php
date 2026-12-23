<x-filament-panels::page>
    @php
        $daftarProdi = $this->getDaftarProdi();
        $prodi = $this->getProdiTerpilih();
        $versi = $this->getVersiAktif();
        $r = $this->getRingkasanButir();
    @endphp

    <style>
        .salam-bpb {
            --s-card-bg: #ffffff;
            --s-card-border: #e2e8f0;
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
            gap: 1.15rem;
            margin-bottom: 1.25rem;
            color: var(--s-text);
        }

        html.dark .salam-bpb,
        .dark .salam-bpb {
            --s-card-bg: #18181b;
            --s-card-border: #27272a;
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

        .salam-bpb-card {
            background: var(--s-card-bg);
            border: 1px solid var(--s-card-border);
            border-radius: 0.75rem;
            padding: 1.1rem 1.25rem;
        }

        .salam-bpb-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1rem;
        }

        .salam-bpb-field {
            flex: 1 1 280px;
            max-width: 440px;
        }

        .salam-bpb-label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--s-muted);
            margin-bottom: 0.35rem;
        }

        .salam-bpb-select {
            width: 100%;
            background: var(--s-input-bg);
            color: var(--s-text);
            border: 1px solid var(--s-input-border);
            border-radius: 0.55rem;
            padding: 0.52rem 0.78rem;
            font-size: 0.875rem;
            outline: none;
        }

        .salam-bpb-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            align-items: center;
        }

        .salam-bpb-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.32rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.77rem;
            font-weight: 600;
            background: var(--s-badge-gray-bg);
            color: var(--s-badge-gray-text);
            border: 1px solid var(--s-card-border);
        }

        .salam-bpb-pill-em {
            background: var(--s-emerald-bg);
            color: var(--s-emerald-text);
            border-color: var(--s-emerald-border);
        }

        .salam-bpb-kpis {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.9rem;
        }

        @media (max-width: 960px) {
            .salam-bpb-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 520px) {
            .salam-bpb-kpis { grid-template-columns: 1fr; }
        }

        .salam-bpb-kpi {
            background: var(--s-card-bg);
            border: 1px solid var(--s-card-border);
            border-radius: 0.75rem;
            padding: 0.95rem 1.1rem;
        }

        .salam-bpb-kpi-em { background: var(--s-emerald-bg); border-color: var(--s-emerald-border); }
        .salam-bpb-kpi-am { background: var(--s-amber-bg); border-color: var(--s-amber-border); }
        .salam-bpb-kpi-ro { background: var(--s-rose-bg); border-color: var(--s-rose-border); }

        .salam-bpb-ktitle { font-size: 0.75rem; font-weight: 600; color: var(--s-muted); }
        .salam-bpb-kpi-em .salam-bpb-ktitle, .salam-bpb-kpi-em .salam-bpb-kval { color: var(--s-emerald-text); }
        .salam-bpb-kpi-am .salam-bpb-ktitle, .salam-bpb-kpi-am .salam-bpb-kval { color: var(--s-amber-text); }
        .salam-bpb-kpi-ro .salam-bpb-ktitle, .salam-bpb-kpi-ro .salam-bpb-kval { color: var(--s-rose-text); }

        .salam-bpb-kval { margin-top: 0.3rem; font-size: 1.55rem; font-weight: 800; line-height: 1.15; }
        .salam-bpb-ksub { margin-top: 0.22rem; font-size: 0.74rem; color: var(--s-muted); }
        .salam-bpb-kpi-em .salam-bpb-ksub { color: var(--s-emerald-sub); }
        .salam-bpb-kpi-am .salam-bpb-ksub { color: var(--s-amber-sub); }
        .salam-bpb-kpi-ro .salam-bpb-ksub { color: var(--s-rose-sub); }
    </style>

    <div class="salam-bpb">
        <div class="salam-bpb-card">
            <div class="salam-bpb-bar">
                <div class="salam-bpb-field">
                    <label for="prodiButirSelect" class="salam-bpb-label">Pilih Program Studi</label>
                    <select id="prodiButirSelect" wire:model.live="prodiId" class="salam-bpb-select">
                        @foreach ($daftarProdi as $item)
                            <option value="{{ $item->id }}">
                                {{ $item->kode }} — {{ $item->nama }} ({{ $item->lembagaAkreditasi?->singkatan }})
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($prodi)
                    <div class="salam-bpb-pills">
                        <span class="salam-bpb-pill">UPPS: {{ $prodi->unit?->nama }}</span>
                        <span class="salam-bpb-pill salam-bpb-pill-em">
                            Instrumen: {{ $versi?->kode ?? 'Belum ada instrumen aktif' }}
                        </span>
                    </div>
                @endif
            </div>
        </div>

        <div class="salam-bpb-kpis">
            <div class="salam-bpb-kpi">
                <div class="salam-bpb-ktitle">Total Butir Instrumen LAM</div>
                <div class="salam-bpb-kval">{{ $r['total'] }}</div>
                <div class="salam-bpb-ksub">{{ $versi?->nama ?? '—' }}</div>
            </div>
            <div class="salam-bpb-kpi salam-bpb-kpi-em">
                <div class="salam-bpb-ktitle">Terverifikasi LPM</div>
                <div class="salam-bpb-kval">{{ $r['hijau'] }} / {{ $r['total'] }}</div>
                <div class="salam-bpb-ksub">{{ $r['persen_hijau'] }}% butir siap tayang di Portal Asesor</div>
            </div>
            <div class="salam-bpb-kpi salam-bpb-kpi-am">
                <div class="salam-bpb-ktitle">Menunggu Verifikasi</div>
                <div class="salam-bpb-kval">{{ $r['kuning'] }}</div>
                <div class="salam-bpb-ksub">Sudah ada bukti (Draf / Diajukan GPM / UPM)</div>
            </div>
            <div class="salam-bpb-kpi salam-bpb-kpi-ro">
                <div class="salam-bpb-ktitle">Belum Ada Bukti</div>
                <div class="salam-bpb-kval">{{ $r['merah'] }}</div>
                <div class="salam-bpb-ksub">Klik "Unggah" atau "Kaitkan Bank Bukti" di tabel</div>
            </div>
        </div>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
