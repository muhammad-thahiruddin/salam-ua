<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SALAM-UA Universitas Annuqayah</title>
    <link rel="icon" type="image/png" href="{{ asset('images/lpm/logo_ua.png') }}">
    <style>
        :root {
            --bg: #f8fafc;
            --card: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
            --input-bg: #ffffff;
            --input-border: #cbd5e1;
            --hero-from: #064e3b;
            --hero-to: #047857;
            --em-soft: #ecfdf5;
            --em-text: #065f46;
            --err-bg: #fef2f2;
            --err-border: #fecaca;
            --err-text: #991b1b;
            --shadow: 0 20px 45px -20px rgba(15, 23, 42, 0.22);
        }

        html.dark {
            --bg: #09090b;
            --card: #18181b;
            --border: #27272a;
            --text: #f4f4f5;
            --muted: #a1a1aa;
            --input-bg: #09090b;
            --input-border: #3f3f46;
            --hero-from: #022c22;
            --hero-to: #064e3b;
            --em-soft: rgba(16, 185, 129, 0.14);
            --em-text: #6ee7b7;
            --err-bg: rgba(239, 68, 68, 0.14);
            --err-border: rgba(239, 68, 68, 0.35);
            --err-text: #fca5a5;
            --shadow: 0 24px 55px -20px rgba(0, 0, 0, 0.75);
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg);
            color: var(--text);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem;
        }

        .login-wrap {
            width: 100%;
            max-width: 440px;
        }

        .login-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 1.1rem;
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        .login-head {
            background: linear-gradient(135deg, var(--hero-from) 0%, var(--hero-to) 100%);
            border-bottom: 3px solid #d97706;
            padding: 1.65rem 1.75rem 1.45rem;
            text-align: center;
            color: #ffffff;
            position: relative;
        }

        .logo-badge {
            width: 60px;
            height: 60px;
            margin: 0 auto 0.75rem;
            border-radius: 14px;
            background: #ffffff;
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.25);
        }

        .logo-badge img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .login-head h1 {
            margin: 0;
            font-size: 1.55rem;
            font-weight: 900;
            letter-spacing: -0.01em;
        }

        .login-head p {
            margin: 0.3rem 0 0;
            font-size: 0.8rem;
            color: #d1fae5;
            line-height: 1.4;
        }

        .login-body {
            padding: 1.65rem 1.75rem 1.75rem;
        }

        .info-note {
            background: var(--em-soft);
            color: var(--em-text);
            border-radius: 0.65rem;
            padding: 0.65rem 0.85rem;
            font-size: 0.79rem;
            line-height: 1.45;
            margin-bottom: 1.25rem;
        }

        .alert-err {
            background: var(--err-bg);
            border: 1px solid var(--err-border);
            color: var(--err-text);
            border-radius: 0.65rem;
            padding: 0.7rem 0.9rem;
            font-size: 0.82rem;
            font-weight: 600;
            margin-bottom: 1.15rem;
        }

        .field {
            margin-bottom: 1rem;
        }

        .field label {
            display: block;
            font-size: 0.82rem;
            font-weight: 600;
            margin-bottom: 0.38rem;
            color: var(--text);
        }

        .input-group {
            position: relative;
        }

        .field input[type="email"],
        .field input[type="password"],
        .field input[type="text"] {
            width: 100%;
            padding: 0.65rem 0.85rem;
            border-radius: 0.6rem;
            border: 1px solid var(--input-border);
            background: var(--input-bg);
            color: var(--text);
            font-size: 0.9rem;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .field input:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
        }

        .toggle-pass {
            position: absolute;
            right: 0.65rem;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: var(--muted);
            font-size: 0.76rem;
            font-weight: 600;
            cursor: pointer;
            padding: 0.25rem 0.4rem;
        }

        .toggle-pass:hover { color: var(--text); }

        .row-between {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 0.2rem 0 1.25rem;
            font-size: 0.82rem;
        }

        .remember-lbl {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            color: var(--muted);
            cursor: pointer;
        }

        .remember-lbl input {
            accent-color: #059669;
            width: 15px;
            height: 15px;
        }

        .btn-submit {
            width: 100%;
            padding: 0.74rem 1rem;
            border: none;
            border-radius: 0.65rem;
            background: #059669;
            color: #ffffff;
            font-size: 0.92rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s ease;
        }

        .btn-submit:hover { background: #047857; }

        .login-foot {
            margin-top: 1.15rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.8rem;
            color: var(--muted);
            padding: 0 0.25rem;
        }

        .login-foot a {
            color: var(--em-text);
            text-decoration: none;
            font-weight: 600;
        }

        .login-foot a:hover { text-decoration: underline; }

        .theme-link {
            background: transparent;
            border: none;
            color: var(--muted);
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            padding: 0;
        }

        .theme-link:hover { color: var(--text); }
    </style>
    <script>
        (function () {
            const saved = localStorage.getItem('salam_theme') || localStorage.getItem('theme');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
</head>
<body>
    <div class="login-wrap">
        <div class="login-card">
            <div class="login-head">
                <div class="logo-badge">
                    <img src="{{ asset('images/lpm/logo_ua.png') }}" alt="Logo Universitas Annuqayah">
                </div>
                <h1>SALAM-UA</h1>
                <p>Sistem Administrasi Layanan Akreditasi &amp; Mutu<br>Lembaga Penjaminan Mutu Universitas Annuqayah</p>
            </div>

            <div class="login-body">
                <div class="info-note">
                    <strong>Satu Pintu Masuk:</strong> Setelah login, sistem otomatis mengarahkan Anda ke panel yang sesuai dengan peran (<strong>LPM/Pimpinan</strong>, <strong>Fakultas/Prodi</strong>, atau <strong>Auditor Internal</strong>).
                </div>

                @if ($errors->any())
                    <div class="alert-err" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}">
                    @csrf

                    <div class="field">
                        <label for="email">Alamat Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            placeholder="nama@annuqayah.ac.id"
                            autocomplete="email"
                            required
                            autofocus
                        >
                    </div>

                    <div class="field">
                        <label for="password">Kata Sandi</label>
                        <div class="input-group">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                placeholder="Masukkan kata sandi"
                                autocomplete="current-password"
                                style="padding-right: 4.2rem;"
                                required
                            >
                            <button type="button" id="togglePass" class="toggle-pass">Lihat</button>
                        </div>
                    </div>

                    <div class="row-between">
                        <label class="remember-lbl">
                            <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                            <span>Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    <button type="submit" class="btn-submit">Masuk ke SALAM-UA</button>
                </form>
            </div>
        </div>

        <div class="login-foot">
            <a href="{{ url('/') }}">← Kembali ke Beranda</a>
            <a href="{{ url('/survei') }}">Survei Anonim</a>
            <button type="button" id="themeToggle" class="theme-link">Terang / Gelap</button>
        </div>
    </div>

    <script>
        document.getElementById('togglePass')?.addEventListener('click', function () {
            const input = document.getElementById('password');
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            this.textContent = show ? 'Tutup' : 'Lihat';
        });

        document.getElementById('themeToggle')?.addEventListener('click', function () {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('salam_theme', isDark ? 'dark' : 'light');
        });
    </script>
</body>
</html>
