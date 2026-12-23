<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALAM-UA — Sistem Administrasi Layanan Akreditasi dan Mutu Universitas Annuqayah</title>
    <link rel="icon" type="image/png" href="{{ asset('images/lpm/logo_ua.png') }}">
    <style>
        :root {
            --bg: #f8fafc;
            --bg-elev: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #475569;
            --hero-from: #064e3b;
            --hero-to: #065f46;
            --gold: #d97706;
            --gold-soft: #fffbeb;
            --em-soft: #ecfdf5;
            --em-text: #065f46;
            --teal-soft: #f0fdfa;
            --teal-text: #0f766e;
            --ind-soft: #eef2ff;
            --ind-text: #3730a3;
            --amb-soft: #fffbeb;
            --amb-text: #b45309;
            --shadow: 0 10px 28px -12px rgba(15, 23, 42, 0.14);
        }

        html.dark {
            --bg: #09090b;
            --bg-elev: #18181b;
            --border: #27272a;
            --text: #f4f4f5;
            --muted: #a1a1aa;
            --hero-from: #022c22;
            --hero-to: #064e3b;
            --em-soft: rgba(16, 185, 129, 0.14);
            --em-text: #6ee7b7;
            --teal-soft: rgba(20, 184, 166, 0.14);
            --teal-text: #5eead4;
            --ind-soft: rgba(99, 102, 241, 0.15);
            --ind-text: #a5b4fc;
            --amb-soft: rgba(245, 158, 11, 0.15);
            --amb-text: #fcd34d;
            --shadow: 0 10px 28px -12px rgba(0, 0, 0, 0.6);
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Hero Banner */
        .hero {
            background: linear-gradient(135deg, var(--hero-from) 0%, var(--hero-to) 68%, #047857 100%);
            color: #ffffff;
            border-bottom: 4px solid var(--gold);
            position: relative;
            overflow: hidden;
        }

        .hero-inner {
            max-width: 1120px;
            margin: 0 auto;
            padding: 1.35rem 1.25rem 2.75rem;
            position: relative;
            z-index: 1;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 2.1rem;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }

        .brand-logo {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            background: #ffffff;
            padding: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            flex-shrink: 0;
        }

        .brand-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .brand-org {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #fde68a;
        }

        .brand-lpm {
            font-size: 1rem;
            font-weight: 800;
            color: #ffffff;
        }

        .top-actions {
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .chip-stat {
            display: inline-flex;
            align-items: center;
            padding: 0.35rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.76rem;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #ecfdf5;
        }

        .theme-btn {
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.26);
            color: #ffffff;
            border-radius: 9999px;
            padding: 0.36rem 0.78rem;
            font-size: 0.76rem;
            font-weight: 600;
            cursor: pointer;
        }

        .theme-btn:hover { background: rgba(255, 255, 255, 0.24); }

        .hero-kicker {
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            color: #fde68a;
            margin-bottom: 0.35rem;
        }

        .hero h1 {
            margin: 0;
            font-size: clamp(2rem, 4vw, 2.85rem);
            font-weight: 900;
            letter-spacing: -0.02em;
            line-height: 1.1;
        }

        .hero-sub {
            margin: 0.55rem 0 1.25rem;
            font-size: clamp(0.98rem, 1.8vw, 1.15rem);
            color: #d1fae5;
            max-width: 760px;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.75rem;
            margin: 1.35rem 0 1.25rem;
        }

        .btn-hero-primary {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.72rem 1.35rem;
            border-radius: 0.7rem;
            background: #f59e0b;
            color: #0f172a;
            font-size: 0.92rem;
            font-weight: 800;
            text-decoration: none;
            box-shadow: 0 8px 20px -6px rgba(245, 158, 11, 0.55);
            transition: transform 0.15s ease, background 0.15s ease;
        }

        .btn-hero-primary:hover {
            background: #fbbf24;
            transform: translateY(-1px);
        }

        .btn-hero-secondary {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.72rem 1.2rem;
            border-radius: 0.7rem;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #ffffff;
            font-size: 0.88rem;
            font-weight: 700;
            text-decoration: none;
        }

        .btn-hero-secondary:hover {
            background: rgba(255, 255, 255, 0.24);
        }

        .pillars {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
        }

        .pillar {
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.3rem 0.72rem;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }

        /* Main Container */
        .main {
            max-width: 1120px;
            width: 100%;
            margin: -1.6rem auto 2.5rem;
            padding: 0 1.25rem;
            position: relative;
            z-index: 2;
            flex: 1;
        }

        .portal-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }

        @media (max-width: 980px) {
            .portal-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 560px) {
            .portal-grid { grid-template-columns: 1fr; }
        }

        .portal-card {
            background: var(--bg-elev);
            border: 1px solid var(--border);
            border-radius: 1rem;
            padding: 1.3rem 1.25rem;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: var(--shadow);
            transition: transform 0.16s ease, border-color 0.16s ease;
        }

        .portal-card:hover {
            transform: translateY(-3px);
            border-color: #10b981;
        }

        .card-badge {
            display: inline-flex;
            align-self: flex-start;
            padding: 0.26rem 0.68rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            margin-bottom: 0.85rem;
        }

        .b-em { background: var(--em-soft); color: var(--em-text); }
        .b-te { background: var(--teal-soft); color: var(--teal-text); }
        .b-in { background: var(--ind-soft); color: var(--ind-text); }
        .b-am { background: var(--amb-soft); color: var(--amb-text); }

        .portal-card h2 {
            margin: 0 0 0.4rem;
            font-size: 1.06rem;
            font-weight: 800;
            color: var(--text);
        }

        .portal-card p {
            margin: 0 0 1.05rem;
            font-size: 0.84rem;
            color: var(--muted);
            line-height: 1.5;
        }

        .card-cta {
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.82rem;
            font-weight: 700;
            padding-top: 0.75rem;
            border-top: 1px solid var(--border);
        }

        .cta-em { color: var(--em-text); }
        .cta-te { color: var(--teal-text); }
        .cta-in { color: var(--ind-text); }
        .cta-am { color: var(--amb-text); }

        /* Secondary Row: QR Verification + Assessor Info */
        .info-grid {
            margin-top: 1.25rem;
            display: grid;
            grid-template-columns: 1.3fr 1fr;
            gap: 1rem;
        }

        @media (max-width: 820px) {
            .info-grid { grid-template-columns: 1fr; }
        }

        .panel-box {
            background: var(--bg-elev);
            border: 1px solid var(--border);
            border-radius: 1rem;
            padding: 1.25rem 1.35rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .panel-box h3 {
            margin: 0 0 0.35rem;
            font-size: 0.96rem;
            font-weight: 800;
        }

        .panel-box p {
            margin: 0 0 0.85rem;
            font-size: 0.83rem;
            color: var(--muted);
        }

        .verify-form {
            display: flex;
            gap: 0.55rem;
            flex-wrap: wrap;
        }

        .verify-input {
            flex: 1 1 220px;
            padding: 0.58rem 0.85rem;
            border-radius: 0.6rem;
            border: 1px solid var(--border);
            background: var(--bg);
            color: var(--text);
            font-size: 0.85rem;
            outline: none;
        }

        .verify-input:focus { border-color: #10b981; }

        .verify-btn {
            background: #059669;
            color: #ffffff;
            border: none;
            border-radius: 0.6rem;
            padding: 0.58rem 1.1rem;
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
        }

        .verify-btn:hover { background: #047857; }

        footer {
            border-top: 1px solid var(--border);
            background: var(--bg-elev);
            padding: 1rem 1.25rem;
            text-align: center;
            font-size: 0.79rem;
            color: var(--muted);
        }
    </style>
    <script>
        (function () {
            const saved = localStorage.getItem('salam_theme');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
</head>
<body>
    <header class="hero">
        <div class="hero-inner">
            <div class="topbar">
                <div class="brand">
                    <div class="brand-logo">
                        <img src="{{ asset('images/lpm/logo_ua.png') }}" alt="Logo Universitas Annuqayah">
                    </div>
                    <div>
                        <div class="brand-org">Universitas Annuqayah · Guluk-Guluk, Sumenep</div>
                        <div class="brand-lpm">Lembaga Penjaminan Mutu (LPM)</div>
                    </div>
                </div>
                <div class="top-actions">
                    <span class="chip-stat">8 UPPS · 23 Prodi · 9 LAM + APT</span>
                    <button type="button" id="themeToggle" class="theme-btn">Mode Terang / Gelap</button>
                    <a href="{{ route('login') }}" class="btn-hero-primary" style="padding: 0.38rem 0.95rem; font-size: 0.8rem;">Masuk →</a>
                </div>
            </div>

            <div class="hero-kicker">Portal Terpadu Penjaminan Mutu &amp; Akreditasi</div>
            <h1>SALAM-UA</h1>
            <p class="hero-sub">
                Sistem Administrasi Layanan Akreditasi dan Mutu Universitas Annuqayah — satu pintu masuk untuk Pimpinan, LPM, Dekan/UPM, Kaprodi/GPM, dan Auditor Internal; otomatis diarahkan ke panel sesuai peran.
            </p>
            <div class="hero-actions">
                <a href="{{ route('login') }}" class="btn-hero-primary">Masuk SALAM-UA (Satu Pintu) →</a>
                <a href="{{ url('/survei') }}" class="btn-hero-secondary">Isi Survei / EDOM Anonim</a>
            </div>
            <div class="pillars">
                <span class="pillar">1. PPEPP / SPMI</span>
                <span class="pillar">2. AMI Multi-LAM (500 Butir)</span>
                <span class="pillar">3. Simulasi, LKPS &amp; Draf LED</span>
                <span class="pillar">4. Portal Asesor Read-Only</span>
                <span class="pillar">5. Survei Anonim &amp; EDOM</span>
            </div>
        </div>
    </header>

    <main class="main">
        <section class="portal-grid" aria-label="Pilihan Portal SALAM-UA">
            <a href="{{ url('/admin') }}" class="portal-card">
                <div>
                    <span class="card-badge b-em">LPM &amp; Pimpinan</span>
                    <h2>Panel LPM &amp; Rektorat</h2>
                    <p>Kelola Master Data 23 Prodi, Heatmap Kesiapan Akreditasi, Mesin 10 Instrumen Multi-LAM, Siklus AMI Massal, Verifikasi Bukti LPM, dan RTM.</p>
                </div>
                <div class="card-cta cta-em">
                    <span>Masuk Panel /admin</span>
                    <span>→</span>
                </div>
            </a>

            <a href="{{ url('/unit') }}" class="portal-card">
                <div>
                    <span class="card-badge b-te">UPPS &amp; Prodi</span>
                    <h2>Portal Fakultas &amp; Prodi</h2>
                    <p>Ruang kerja Dekan, UPM, Kaprodi, GPM &amp; Unit Data untuk Data Induk, Snapshot TS, Bank Bukti, Bukti per Butir LAM, PTK, dan Simulasi What-If.</p>
                </div>
                <div class="card-cta cta-te">
                    <span>Masuk Portal /unit</span>
                    <span>→</span>
                </div>
            </a>

            <a href="{{ url('/audit') }}" class="portal-card">
                <div>
                    <span class="card-badge b-in">Auditor Internal</span>
                    <h2>Portal Auditor &amp; Asesor</h2>
                    <p>Lembar Kerja Penilaian Butir digital, Simulasi AK 2 Asesor &amp; Rekonsiliasi, Asisten Mutu AI, Register Temuan PTK, dan Berita Acara PDF ber-QR.</p>
                </div>
                <div class="card-cta cta-in">
                    <span>Masuk Portal /audit</span>
                    <span>→</span>
                </div>
            </a>

            <a href="{{ url('/survei') }}" class="portal-card">
                <div>
                    <span class="card-badge b-am">Publik Tanpa Login</span>
                    <h2>Survei &amp; Kuesioner Anonim</h2>
                    <p>Pengisian EDOM, Survei Kepuasan Mahasiswa/Dosen/Tendik, Pemahaman VMTS, Tracer Study Alumni, dan Mitra — anonim sejati &amp; bukti ber-QR.</p>
                </div>
                <div class="card-cta cta-am">
                    <span>Buka Portal /survei</span>
                    <span>→</span>
                </div>
            </a>
        </section>

        <section class="info-grid">
            <div class="panel-box">
                <h3>Verifikasi Keaslian Dokumen Resmi LPM (QR Code)</h3>
                <p>Masukkan kode token verifikasi yang tertera di bawah QR Code pada Berita Acara AMI, Surat Tugas Auditor, atau Formulir Temuan resmi SALAM-UA.</p>
                <form class="verify-form" id="verifyForm">
                    <input type="text" id="verifyToken" class="verify-input" placeholder="Masukkan token verifikasi dokumen..." required>
                    <button type="submit" class="verify-btn">Cek Keaslian</button>
                </form>
            </div>

            <div class="panel-box">
                <h3>Akses Portal Asesor Eksternal LAM / BAN-PT</h3>
                <p>Asesor eksternal tidak memerlukan akun login. Silakan buka tautan khusus berbatas waktu (<code style="font-family: ui-monospace, monospace;">/asesor/{token}</code>) beserta <strong>PIN 6 digit</strong> yang dikirimkan secara resmi oleh LPM Universitas Annuqayah.</p>
                <div style="font-size: 0.78rem; color: var(--em-text); font-weight: 600;">
                    Dilindungi Pakta Kerahasiaan (NDA), Watermark Dinamis &amp; Log Akses Otomatis
                </div>
            </div>
        </section>
    </main>

    <footer>
        <strong>SALAM-UA</strong> — Sistem Administrasi Layanan Akreditasi dan Mutu · Lembaga Penjaminan Mutu (LPM) Universitas Annuqayah · {{ date('Y') }}
    </footer>

    <script>
        document.getElementById('themeToggle')?.addEventListener('click', function () {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('salam_theme', isDark ? 'dark' : 'light');
        });

        document.getElementById('verifyForm')?.addEventListener('submit', function (e) {
            e.preventDefault();
            const token = (document.getElementById('verifyToken')?.value || '').trim();
            if (token) {
                window.location.href = '{{ url('/verifikasi') }}/' + encodeURIComponent(token);
            }
        });
    </script>
</body>
</html>
