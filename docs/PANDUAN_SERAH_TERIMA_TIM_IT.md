# Panduan Serah Terima & Review Teknis — SALAM-UA (Untuk Tim IT Universitas Annuqayah)

Dokumen ini disusun oleh **Lembaga Penjaminan Mutu (LPM) Universitas Annuqayah** sebagai pengantar teknis untuk **Tim IT** dalam melakukan *code review*, uji coba di *staging*, integrasi dengan sistem kampus (SIAKAD/Neo Feeder/WA Gateway), serta *deployment* ke server produksi.

Dokumen spesifikasi fungsional dan arsitektur lengkap tersedia pada [`blueprint_salam_ua.md`](blueprint_salam_ua.md).

---

## 1. Ringkasan Sistem & Stack Teknologi

**SALAM-UA** (*Sistem Administrasi Layanan Akreditasi dan Mutu Universitas Annuqayah*) mencakup 5 pilar mutu:
1. **PPEPP / SPMI (M3)**: 4 Perangkat SPMI berversi, Target & Monev Capaian 16 Standar SPMI, Rapat Tinjauan Manajemen (RTM).
2. **Data Induk (M0) & Bank Bukti Hybrid (M1)**: 7 domain data induk dengan *staging* impor Excel & Snapshot TS terbekukan; Bank Bukti hybrid (unggah privat maks. 20 MB + tautan Google Drive), pewarisan bukti Universitas/Fakultas, validasi berjenjang (`Draf → GPM → UPM → LPM`) dengan pemisahan kewenangan.
3. **Mesin Instrumen Multi-LAM (M2) & AMI (M4)**: 10 versi instrumen (500 butir) mencakup **100% dari 9 Lembaga Akreditasi + APT Institusi**, rumus kuantitatif otomatis, blokir konflik kepentingan *homebase* & bentrok jadwal auditor, lembar kerja 2 asesor + rekonsiliasi, PTK, serta cetak PDF berkop LPM + QR Code verifikasi (`/verifikasi/{token}`).
4. **Simulasi Akreditasi (M5) & Portal Asesor Eksternal (M6)**: Simulasi *What-If*, ekspor LKPS Excel 7 *sheet*, Generator Draf LED (PDF/Word), Asisten Mutu AI (Gemini API opsional + heuristik lokal), Portal Asesor *read-only* berbatas waktu (`/asesor/{token}`) dengan PIN 6 digit, NDA, watermark dinamis, log akses, klarifikasi, dan ekspor Paket ZIP berindeks.
5. **Kuesioner & Survei Anonim (M7)**: 7 templat survei ramah HP (`/survei`), anonimitas sejati (tabel `survei_partisipasi` terpisah total tanpa relasi ke `survei_respons`), ambang anonimitas minimal 5 respons, Bukti QR, ringkasan publik, sinkronisasi Tracer Study, dan **API status untuk SIAKAD**.

### Spesifikasi Teknologi
- **Backend & UI**: PHP `8.3+` · Laravel `12` · Filament `4` (3 panel terpisah: `/admin`, `/unit`, `/audit`)
- **Database**: **DB-agnostic** — berjalan di **MySQL 8 / MariaDB 10.6+** (produksi) maupun **SQLite** (pengembangan lokal)
- **Ekstensi PHP Wajib**: `curl`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql` (dan/atau `pdo_sqlite`), `zip`
- **Paket Utama** (`composer.lock` disertakan agar versi deterministik):
  - `filament/filament:^4.0`
  - `spatie/laravel-permission:^8.6` (RBAC 12 peran)
  - `spatie/laravel-activitylog:^4.9` (audit log perubahan data)
  - `barryvdh/laravel-dompdf:^3.0` (cetak PDF resmi berkop)
  - `symfony/expression-language:^7.0` (mesin rumus kuantitatif & aturan peringkat LAM)
  - `openspout/openspout` & `chillerlan/php-qrcode` (impor/ekspor `.xlsx` & QR Code)

---

## 2. Instalasi Cepat (Lokal / Staging / Produksi)

Paket ZIP ini **sengaja tidak menyertakan** `vendor/`, `.env`, `database/database.sqlite`, maupun *log* lokal agar bersih dan aman.

```bash
cd salam-ua

# 1. Pasang dependensi PHP sesuai composer.lock
composer install --no-interaction

# 2. Salin konfigurasi lingkungan & buat APP_KEY
cp .env.example .env
php artisan key:generate
```

### Konfigurasi Database (Pilih MySQL untuk Staging/Produksi)
Edit berkas `.env`:
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://salam.ua.ac.id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=salam_ua
DB_USERNAME=salam_user
DB_PASSWORD=password_kuat_anda
```
*(Untuk coba cepat di lokal memakai SQLite, cukup biarkan `DB_CONNECTION=sqlite` dan buat berkas kosong `database/database.sqlite`.)*

### Migrasi, Seeding & Verifikasi
```bash
# 3. Jalankan migrasi & seeder master data riil UA (tanpa data fiktif operasional)
php artisan migrate --seed

# 4. Pastikan direktori publik & cache siap
php artisan storage:link
php artisan optimize:clear

# 5. Jalankan seluruh pengujian otomatis (36 tes, 420+ asersi — menggunakan SQLite :memory:)
php artisan test
```

> **Opsional (Data Demo Pilot Prodi Teknologi Informasi):**
> Jika Tim IT ingin melihat contoh data terisi (Dosen, Mahasiswa, Publikasi, Snapshot TS, Bank Bukti) untuk uji coba:
> ```bash
> php artisan db:seed --class=PilotTiDemoSeeder
> ```

---

## 3. Daftar Panel, Rute & Akun Bawaan

### Panel & Portal
| Jalur URL | Fungsi | Peran yang Diizinkan |
| :--- | :--- | :--- |
| `/admin` | Panel LPM, Master Data, Mesin Instrumen, Heatmap 23 Prodi | `super_admin`, `lpm`, `pimpinan_univ` |
| `/unit` | Portal Fakultas & Prodi (Data Induk, Bank Bukti, AMI, Simulasi) | `super_admin`, `lpm`, `dekan`, `upm`, `kaprodi`, `gpm`, `unit_data` |
| `/audit` | Portal Auditor / Asesor Internal (Lembar Kerja, PTK) | `super_admin`, `lpm`, `auditor`, `asesor_internal` |
| `/survei` | Portal Kuesioner Anonim Publik (Ramah HP) | Publik (Mahasiswa/Dosen/Tendik/Alumni/Mitra) |
| `/asesor/{token}` | Portal Asesor Eksternal LAM (*Read-Only* + PIN + NDA + Watermark) | Asesor Eksternal Berbatas Waktu |
| `/verifikasi/{token}` | Verifikasi Keaslian Dokumen PDF Resmi (QR Code) | Publik |
| `GET /api/survei/status` | API Cek Status Pengisian Survei untuk SIAKAD | Sistem SIAKAD (Header `X-API-KEY`) |

### Akun Bawaan Seeder (`AdminUserSeeder`)
Semua akun bawaan memakai kata sandi default `password` (dapat dioverride via env `SEED_ADMIN_PASSWORD`, `SEED_UPM_PASSWORD`, `SEED_GPM_PASSWORD`, `SEED_AUDITOR_PASSWORD` sebelum seeding). **Wajib ubah kata sandi sebelum go-live.**

| Email | Peran | Lingkup |
| :--- | :--- | :--- |
| `admin@annuqayah.ac.id` | `super_admin` | Seluruh Panel |
| `upm.fttd@annuqayah.ac.id` | `upm` | Fakultas FTTD (`/unit`) |
| `gpm.ti@annuqayah.ac.id` | `gpm` | Prodi Teknologi Informasi (`/unit`) |
| `gpm.pai@annuqayah.ac.id` | `gpm` | Prodi PAI (`/unit`) |
| `auditor.fst@annuqayah.ac.id` | `auditor` | Homebase FST (`/audit`) |
| `auditor.fttd@annuqayah.ac.id` | `auditor` | Homebase FTTD (`/audit`) |

---

## 4. Kontrak Integrasi untuk Pengembangan Lanjutan Tim IT

Seluruh integrasi eksternal dirancang **opsional dengan fallback aman** agar sistem tetap berjalan 100% walaupun integrasi belum aktif.

### A. API Prasyarat KHS untuk SIAKAD
- **Endpoint**: `GET /api/survei/status?nim={NIM}&survei={SLUG_OPSIONAL}`
- **Autentikasi**: Header `X-API-KEY` dicocokkan dengan `SALAM_SIAKAD_API_KEY` di `.env` (mendukung fallback kompatibel `SIMUTU_SIAKAD_API_KEY`).
- **Contoh Respons `200 OK`**:
  ```json
  {
    "nim": "202301001",
    "semua_wajib_terisi": false,
    "survei_sudah_diisi": [],
    "survei_belum_diisi": [
      {
        "slug": "edom-2026-ganjil",
        "judul": "Evaluasi Dosen oleh Mahasiswa (EDOM)",
        "url": "https://salam.ua.ac.id/survei/edom-2026-ganjil"
      }
    ]
  }
  ```
- **Catatan Keamanan Anonimitas**: NIM hanya disimpan dalam bentuk `SHA-256(lowercase(nim) | APP_KEY)` pada tabel `survei_partisipasi` dan tidak pernah terhubung ke tabel `survei_respons`.

### B. WhatsApp Gateway (Pengingat PTK & SK Akreditasi)
- Variabel `.env`: `WA_GATEWAY_URL`, `WA_GATEWAY_TOKEN`, `WA_GATEWAY_SENDER` (dikelola pada `app/Services/NotifikasiMutuService.php`).
- Kompatibel langsung dengan payload JSON umum (*Fonnte / Wablas / WAHA*: `target`, `phone`, `message`, `sender`, header `Authorization`).
- Bila kosong, sistem otomatis mencatat pesan secara aman sebagai `simulasi_lokal` di tabel `log_notifikasi`.

### C. Gemini AI (Asisten Mutu & Pengayaan Narasi LED)
- Variabel `.env`: `GEMINI_API_KEY`, `GEMINI_MODEL` (default `gemini-2.5-flash`), dikelola di `app/Services/AsistenMutuService.php`.
- Bila kosong, sistem otomatis beralih ke mesin analisis heuristik lokal.

### D. Konektor Data Induk (SIAKAD, Neo Feeder, SISTER, SINTA)
- Konfigurasi sumber aktif per domain (`api` / `excel` / `manual`) disimpan pada tabel `konfigurasi_konektor` (`KonfigurasiKonektorSeeder`).
- Saat ini seluruh 7 domain sudah mendukung input manual & impor Excel bertahap (*staging* → validasi → promosi). Tim IT dapat menambahkan *artisan command / job* sinkronisasi API ke 7 model Data Induk (`Dosen`, `RekapMahasiswa`, `Publikasi`, `PenelitianPkm`, `KerjaSama`, `PrestasiMahasiswa`, `KeuanganProdi`).

---

## 5. Peta Struktur Kode Utama (Untuk Code Review)

- `app/Models/` — 32 model domain + relasi, *scope* warisan bukti (`DokumenBukti::berlakuUntukProdi`), pemilih instrumen cerdas (`VersiInstrumen::aktifUntukProdi`), proteksi konflik kepentingan auditor (`PenilaiSesi`), dan siklus PTK (`TemuanAudit`).
- `app/Services/` — Logika inti terpisah rapi dari UI:
  - `MetrikProdiCalculator.php` — Kalkulasi metrik TS-2..TS lintas LAM
  - `ExcelTemplateService.php`, `ExcelStagingService.php`, `LkpsExcelService.php`, `InstrumenExcelService.php`
  - `RumusEvaluatorService.php` & `MesinPenilaianService.php` — *Rule engine* Multi-LAM
  - `DokumenPdfService.php` & `DrafLedService.php` — Generator PDF berkop+QR & Draf LED PDF/Word
  - `AsistenMutuService.php` — Analisis kesenjangan & pengayaan LED (Gemini/heuristik)
  - `PaketBuktiZipService.php` & `CekTautanBuktiService.php` — ZIP berindeks Asesor & cek tautan GDrive
  - `SurveiService.php` & `NotifikasiMutuService.php`
- `app/Filament/` — Resource, RelationManager, Pages (`MatriksKelengkapanBukti`, `SimulasiWhatIf`), dan Widgets (`SalamStatsOverview`, `ProdiPerLembagaChart`, `PetaKesiapanProdiWidget`).
- `database/migrations/` — 9 berkas migrasi terstruktur (DB-agnostic SQLite & MySQL).
- `database/seeders/` — Master data riil UA + 10 instrumen resmi/terselaraskan untuk 9 lembaga akreditasi + APT (total 500 butir).
- `tests/Feature/` & `tests/Unit/` — 36 pengujian otomatis (420+ asersi) mencakup RBAC, Data Induk, Bank Bukti, Mesin Instrumen 9 LAM + APT, AMI, PDF+QR, Survei Anonim, Portal Asesor, LED, Asisten Mutu, Notifikasi, serta uji smoke seluruh 25 form Filament.

---

## 6. Rekomendasi Deployment & Keamanan Produksi

1. **Web Server (Nginx)**: Arahkan `root` ke `salam-ua/public`, aktifkan HTTPS (Let's Encrypt) pada domain `salam.ua.ac.id`, dan atur `client_max_body_size 25M;` (selaras batas unggahan bukti 20 MB) serta `upload_max_filesize = 25M` & `post_max_size = 30M` di `php.ini`.
2. **Hak Akses Folder**: Pastikan user web server (`www-data`) memiliki izin tulis ke `storage/` dan `bootstrap/cache/`.
3. **Penyimpanan Privat**: Berkas SK Akreditasi & dokumen Bank Bukti disimpan di `storage/app/private` (tidak dapat diakses langsung lewat URL publik; hanya lewat stream terautentikasi/Portal Asesor ber-PIN). Pastikan direktori ini masuk dalam **backup harian** bersama *dump* database MySQL.
4. **Optimasi Produksi**: Setelah *deploy*, jalankan `php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan filament:optimize`.
