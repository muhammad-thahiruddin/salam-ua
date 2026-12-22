# SIMUTU-UA — Sistem Informasi Mutu Terpadu Universitas Annuqayah

Platform terpadu LPM Universitas Annuqayah untuk mendukung siklus **PPEPP (SPMI)**, **Audit Mutu Internal (AMI)** per LAM, **Simulasi Akreditasi**, **Portal Asesor**, dan **Kuesioner/Survei Anonim**.

Blueprint lengkap arsitektur, model data, peran, dan roadmap tersedia di [`../sistem_mutu_terpadu/blueprint_simutu_ua.md`](../sistem_mutu_terpadu/blueprint_simutu_ua.md).

## Teknologi

- **PHP** 8.3 (ekstensi: `curl`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `sqlite3`, `zip`)
- **Laravel** 12 · **Filament** 4 (panel `/admin` & `/unit`)
- **Database**: SQLite untuk pengembangan lokal, MySQL 8 / MariaDB untuk produksi
- **Paket utama**: `spatie/laravel-permission` (RBAC), `spatie/laravel-activitylog` (audit log), `openspout/openspout` (impor/ekspor `.xlsx`)

## Setup & Menjalankan di Lokal (Windows)

Cara paling praktis: klik dua kali [`jalankan_simutu.bat`](jalankan_simutu.bat), lalu buka:
- **Panel LPM / Admin:** `http://127.0.0.1:8010/admin`
- **Panel Unit (Dekan / UPM / Kaprodi / GPM / Unit Data):** `http://127.0.0.1:8010/unit`
- **Panel Auditor / Asesor Internal:** `http://127.0.0.1:8010/audit`
- **Portal Kuesioner & Survei Publik (Ramah HP):** `http://127.0.0.1:8010/survei`
- **API Status Pengisian Survei (Integrasi SIAKAD):** `GET http://127.0.0.1:8010/api/survei/status?nim=...`
- **Portal Asesor Eksternal LAM (Tautan Berbatas Waktu):** `http://127.0.0.1:8010/asesor/{token}`

Atau melalui PowerShell:

```powershell
$env:Path = "e:\projects\ami_ua_2026\.tools\php;e:\projects\ami_ua_2026\.tools\composer;" + $env:Path
Set-Location e:\projects\ami_ua_2026\simutu-ua
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8010
```

### Opsional: Isi Data Demo Pilot Prodi Teknologi Informasi (LAM INFOKOM)

Database bawaan sengaja tidak diisi data fiktif operasional agar tidak bercampur dengan data riil. Jika ingin langsung mencoba kalkulasi metrik TS, Snapshot, dan Matriks Kelengkapan Bank Bukti dengan contoh data Prodi Teknologi Informasi:

```powershell
php artisan db:seed --class=PilotTiDemoSeeder
```

## Akun Default (Seeder Lokal)

| Email | Password Default | Peran | Panel |
| :--- | :--- | :--- | :--- |
| `admin@annuqayah.ac.id` | `password` (`SEED_ADMIN_PASSWORD`) | `super_admin` | `/admin` & `/unit` |
| `upm.fttd@annuqayah.ac.id` | `password` (`SEED_UPM_PASSWORD`) | `upm` (FTTD) | `/unit` |
| `gpm.ti@annuqayah.ac.id` | `password` (`SEED_GPM_PASSWORD`) | `gpm` (Prodi TI) | `/unit` |
| `gpm.pai@annuqayah.ac.id` | `password` (`SEED_GPM_PASSWORD`) | `gpm` (Prodi PAI) | `/unit` |
| `auditor.fst@annuqayah.ac.id` | `password` (`SEED_AUDITOR_PASSWORD`) | `auditor` (Homebase FST) | `/audit` |
| `auditor.fttd@annuqayah.ac.id` | `password` (`SEED_AUDITOR_PASSWORD`) | `auditor` (Homebase FTTD) | `/audit` |

> **Penting:** Ganti kata sandi bawaan sebelum digunakan di server produksi.

## Progres Implementasi

### Sprint 0 — Fondasi & Master Data (Selesai)
- Laravel 12 + Filament 4 panel `/admin` (tema Emerald, bahasa Indonesia), RBAC 12 peran, audit log
- Master data riil UA: **10 Unit**, **9 Lembaga Akreditasi**, **23 Program Studi** (termasuk TP & IAT → LAMGAMA, HB status `baru`), **Status Akreditasi** dengan indikator masa berlaku & unggah SK PDF privat

### Sprint 1 — Data Induk (M0), Bank Bukti (M1), & Portal Unit (Selesai)
- **Master 16 Standar SPMI** (14 Standar SN Dikti Permendiktisaintek 39/2025 + 2 Standar Tambahan BAB III)
- **M0 Data Induk (7 domain):** Dosen (DTPS/Praktisi), Rekap Mahasiswa & Lulusan (TS), Publikasi/Sitasi/HKI, Penelitian & PkM, Kerja Sama (MoU/MoA/IA), Prestasi Mahasiswa, Keuangan Prodi
- **Konfigurasi Konektor & Fallback:** pengaturan sumber aktif (`API` / `Excel` / `Manual`) per domain
- **Impor Excel (Staging & Validasi):** unduh template `.xlsx` siap isi untuk 7 domain, unggah ke tabel staging, cek baris valid/error, lalu promosikan ke data resmi
- **Snapshot Data TS:** kalkulator otomatis metrik lintas LAM untuk jendela `TS-2` s.d. `TS` (`% S3`, `% ≥Lektor`, `rasio mhs/DTPS`, dana penelitian/DTPS/thn, publikasi, dll.) dengan fitur **Bekukan Snapshot** untuk mengunci angka akreditasi
- **M1 Bank Bukti Hybrid:** unggah berkas privat (maks. 20 MB) atau tautan Google Drive (dengan cek tautan otomatis), riwayat versi (`v1`, `v2`, ...), penandaan banyak-ke-banyak ke Standar SPMI & Kode Butir LAM, pewarisan bukti tingkat Universitas & Fakultas, alur validasi berjenjang (`Draf → Diajukan GPM → Divalidasi UPM → Terverifikasi LPM`) dengan **pemisahan kewenangan**
- **Matriks Kelengkapan Bukti:** tampilan warna Merah/Kuning/Hijau per Prodi × 16 Standar SPMI
- **Portal Unit (`/unit`):** panel khusus Dekan, UPM, Kaprodi, GPM, dan Unit Pemilik Data dengan pembatasan akses otomatis sesuai unit/prodi

### Sprint 2 — Mesin Instrumen Multi-LAM (M2), AMI (M4), PDF+QR, & Portal Auditor (Selesai)
- **M2 Mesin Instrumen Multi-LAM** (`VersiInstrumen`, `KriteriaInstrumen`, `ButirInstrumen` + crosswalk ke 16 Standar SPMI):
  - **Instrumen Resmi IAPS 2.1 LAM INFOKOM (Nov 2025)** lengkap **82 butir (bobot 400)** beserta syarat kunci C1/C2/C3 (`rerata >= 3.20`, tiap butir `>= 3.00`)
  - Konfigurasi inti **LAMDIK 3.0**, **LAMEMBA IAU (Biner Melampaui SN Dikti)**, dan **LAMSAMA 3.1 (Rubrik Kualitatif)**
  - **Template & Importer Excel Instrumen** untuk menambah LAM lain tanpa ubah kode
  - **Rule Engine & Rumus Kuantitatif Otomatis** (`symfony/expression-language`) terhubung ke `SnapshotData` TS, plus dukungan penandaan **N/A (prodi baru)**
- **M4 Audit Mutu Internal (AMI) per LAM:**
  - **Siklus AMI** dengan tombol **Buat Sesi AMI Massal** otomatis sesuai LAM prodi
  - **Penugasan Auditor** dengan blokir otomatis **konflik kepentingan homebase** (prodi/fakultas sama) dan **bentrok jadwal sesi pagi/siang**
  - **Lembar Kerja Auditor Digital & Evaluasi Diri** (rubrik 4–1, skor otomatis, skor mandiri, skor auditor, tautan Bank Bukti, daftar tilik)
  - **Register Temuan & PTK** dengan siklus hidup lengkap (`Draf → Konfirmasi → PTK → Verifikasi → Selesai`)
  - **Cetak PDF Berkop LPM + TTD/Stempel + QR Code Verifikasi** (Surat Tugas, Formulir Temuan, Berita Acara) dengan halaman verifikasi publik `/verifikasi/{token}`
- **Portal Auditor (`/audit`)** khusus Auditor / Asesor Internal

### Sprint 3 — Survei Anonim (M7), Portal Asesor (M6), Simulasi What-If & LKPS (M5), & PPEPP/RTM (M3) (Selesai — MVP Penuh!)
- **M7 Kuesioner Anonim, EDOM & Tracer Study:**
  - 7 template survei siap pakai (EDOM, Kepuasan Mahasiswa, VMTS, Kepuasan Dosen/Tendik, Tracer Study, Pengguna Lulusan, Mitra)
  - Arsitektur **anonimitas sejati**: tabel `survei_partisipasi` terpisah total tanpa relasi ke tabel `survei_respons`, ambang anonimitas minimal 5 respons, halaman publik ramah HP (`/survei`), **Bukti Pengisian Ber-QR**, ringkasan publik (`/survei/{slug}/ringkasan-publik`), **API status untuk SIAKAD** (`/api/survei/status`), usulan PTK otomatis dari butir skor rendah, dan sinkronisasi agregat Tracer Study ke Data Induk
- **M6 Akreditasi & Portal Asesor Eksternal (`/asesor/{token}`):**
  - Tautan berbatas waktu + **PIN 6 digit + Pakta Kerahasiaan (NDA)**, hanya menampilkan bukti terverifikasi LPM tersusun persis mengikuti struktur **Kriteria → Butir LAM**, ringkasan LKPS/Snapshot TS terbekukan, **penampil dokumen ber-watermark dinamis** (nama asesor + waktu), kontrol izin unduh, kanal klarifikasi per butir, log akses lengkap (`log_akses_asesor`), serta **ekspor Paket Bukti ZIP berindeks**
- **M5 Simulasi Akreditasi & LKPS:** halaman interaktif **Simulasi What-If** (*bagaimana jika* tambah Doktor/Lektor/Publikasi/Dana Riset/PkM) + **Generator LKPS Excel multi-sheet otomatis** langsung dari Data Induk
- **M3 PPEPP / SPMI:** repositori **4 Perangkat SPMI berversi**, **Target & Monev Capaian SPMI** per prodi/tahun, dan **Rapat Tinjauan Manajemen (RTM)** dengan penarikan rekap temuan AMI & survei otomatis

### Sprint 4 — Penguatan Multi-LAM Penuh, Simulasi AK 2 Asesor, LED, Asisten Mutu AI, Heatmap & Notifikasi (Selesai)
- **10 Instrumen Resmi/Terselaraskan — 100% dari 9 Lembaga Akreditasi + APT Institusi (Total 500 Butir Siap Pakai):**
  - **LAM INFOKOM IAPS 2.1**: 82 butir (bobot 400, syarat kunci C1/C2/C3) — *TI, KB*
  - **LAMDIK IAPSK 3.0 (Buku 4 S1)**: 65 elemen lintas 9 kriteria (bobot 400, 6 Syarat Perlu) — *PAI, PBA, PIAUD, MPAI*
  - **LAMEMBA IAU (DL-9 / 611)**: 58 indikator lintas 7 kriteria (skoring biner melampaui 70%/90%, 8 Syarat Perlu) — *ES, PS, BD, MES*
  - **LAMSAMA IAPS 3.1**: 35 indikator lintas 6 kriteria A–F (rubrik kualitatif 4 tingkat, 10 Syarat Perlu) — *MAT, KIM, BIO, SL*
  - **BAN-PT IAPS 4.0 Sarjana**: 50 butir lintas 9 kriteria + A/B/D (bobot 400, Syarat Perlu Unggul $\ge 3{,}50$) — *SASINDO, HES, HKI, HB*
  - **BAN-PT IAPT 4.0 Institusi (APT)**: 39 indikator lintas 4 kriteria PerBAN-PT No. 27/2024 (Budaya Mutu, Relevansi, Akuntabilitas, Diferensiasi Misi) — *Universitas Annuqayah*
  - **LAM Teknik IAPS Sarjana**: 45 butir lintas 7 kriteria (bobot 400, memuat *Basic Science* $\ge 25$ SKS, *Capstone Design*, K3L Lab) — *TS*
  - **LAMSPAK IAPS Sarjana**: 36 indikator lintas 4 kriteria CRAM (skoring Pelampauan SN Dikti, 11 Syarat Perlu) — *IKOM*
  - **LAM-PTPI / LAM-PTIP IAPS 1.0**: 42 indikator lintas 6 kriteria agrokompleks (bobot 400, 10 Syarat Perlu) — *THP*
  - **LAMGAMA IAPS 1.0 (PSRIA)**: 48 indikator lintas 9 kriteria keagamaan (bobot 400, memuat OBE, integrasi keilmuan & Moderasi Beragama) — *TP, IAT*
- **Simulasi AK 2 Asesor & Rekonsiliasi:** input skor independen Asesor 1 & Asesor 2 pada lembar kerja butir, deteksi selisih otomatis (badge merah bila deviasi `≥ 1.00`), filter khusus deviasi tinggi, serta tombol **Rekonsiliasi** per butir & **Rekonsiliasi Massal (Rerata)**
- **Generator Draf LED Otomatis per LAM:** menyusun draf narasi LED terstruktur per kriteria dari Data Induk (Snapshot TS), hasil simulasi/AMI, dan daftar bukti terverifikasi LPM; dapat diunduh sebagai **PDF berkop LPM** atau **Word (`.doc`)** dan otomatis ditampilkan pada **Portal Asesor Eksternal**
- **Asisten Mutu AI (Gemini API Opsional + Heuristik Lokal):** tombol **Asisten Mutu** pada Sesi AMI/Simulasi untuk analisis kesenjangan, deteksi syarat perlu gagal, saran RTL/PTK, serta tombol **Perkaya LED** pada Pengajuan Akreditasi (otomatis memakai Gemini API bila `GEMINI_API_KEY` diisi di `.env`, atau berjalan mulus offline dengan mesin heuristik lokal)
- **Dashboard Pimpinan Real-Time:** widget **Heatmap Kesiapan 23 Program Studi** menampilkan UPPS, LAM, status & masa berlaku SK, `%` kelengkapan bukti terhadap 16 Standar SPMI, nilai/prediksi AMI terakhir, dan jumlah PTK belum selesai (akses dashboard juga dibuka untuk peran `pimpinan_univ`)
- **Notifikasi In-App & WhatsApp Gateway:** kotak notifikasi In-App pada panel `/admin`, `/unit`, dan `/audit`, tombol **Ingatkan** pada Register PTK dan **Kirim Peringatan** pada Status Akreditasi, plus menu **Log Notifikasi & WA** (otomatis mode simulasi aman di lokal jika `WA_GATEWAY_URL`/`WA_GATEWAY_TOKEN` belum diatur)

## Konfigurasi Integrasi Opsional (`.env`)

Seluruh fitur tetap berjalan normal secara lokal tanpa konfigurasi tambahan. Untuk mengaktifkan integrasi eksternal di server produksi:

```env
SIMUTU_SIAKAD_API_KEY=rahasia-api-siakad
GEMINI_API_KEY=api-key-google-ai-studio
GEMINI_MODEL=gemini-2.5-flash
WA_GATEWAY_URL=https://api.fonnte.com/send
WA_GATEWAY_TOKEN=token-wa-gateway
WA_GATEWAY_SENDER=
```

## Menjalankan Pengujian

```powershell
php artisan test
```
