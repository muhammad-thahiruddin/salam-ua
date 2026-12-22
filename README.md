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

### Sprint Berikutnya
- **Sprint 2:** M2 Mesin Instrumen Multi-LAM (prioritas LAM INFOKOM, LAMDIK, LAMEMBA, LAMSAMA) + M4 Audit Mutu Internal (AMI) per LAM + Dokumen PDF berkop & QR
- **Sprint 3:** M7 Kuesioner Anonim / EDOM / Tracer Study + M6 Portal Asesor + M5 Simulasi Akreditasi

## Menjalankan Pengujian

```powershell
php artisan test
```
