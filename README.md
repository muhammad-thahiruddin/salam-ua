# SIMUTU-UA — Sistem Informasi Mutu Terpadu Universitas Annuqayah

Platform terpadu LPM Universitas Annuqayah untuk mendukung siklus **PPEPP (SPMI)**, **Audit Mutu Internal (AMI)** per LAM, **Simulasi Akreditasi**, **Portal Asesor**, dan **Kuesioner/Survei Anonim**.

Blueprint lengkap arsitektur, model data, peran, dan roadmap tersedia di [`../sistem_mutu_terpadu/blueprint_simutu_ua.md`](../sistem_mutu_terpadu/blueprint_simutu_ua.md).

## Teknologi

- **PHP** 8.3 (ekstensi: `curl`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `sqlite3`, `zip`)
- **Laravel** 12
- **Filament** 4 (panel admin `/admin`)
- **Database**: SQLite untuk pengembangan lokal, MySQL 8 / MariaDB untuk produksi
- **Paket utama**: `spatie/laravel-permission` (RBAC), `spatie/laravel-activitylog` (audit log)

## Setup Lokal (Windows dengan Toolchain Portabel)

Proyek ini dapat dijalankan tanpa instalasi sistem (tanpa hak administrator) menggunakan PHP & Composer portabel di `../.tools/`:

```powershell
# Tambahkan PHP & Composer portabel ke PATH sesi PowerShell
$env:Path = "e:\projects\ami_ua_2026\.tools\php;e:\projects\ami_ua_2026\.tools\composer;" + $env:Path

# Masuk ke folder aplikasi
Set-Location e:\projects\ami_ua_2026\simutu-ua

# Pasang dependensi (bila baru clone)
php e:\projects\ami_ua_2026\.tools\composer\composer.phar install

# Salin konfigurasi lingkungan dan generate key
Copy-Item .env.example .env
php artisan key:generate

# Jalankan migrasi & seeder data awal Universitas Annuqayah
php artisan migrate:fresh --seed

# Jalankan server lokal
php artisan serve --port=8010
```

Akses panel admin di `http://127.0.0.1:8010/admin`.

## Akun Default (Seeder Lokal)

| Email | Password Default | Peran | Akses `/admin` |
| :--- | :--- | :--- | :--- |
| `admin@annuqayah.ac.id` | `password` (`SEED_ADMIN_PASSWORD`) | `super_admin` | Diizinkan |
| `gpm.pai@annuqayah.ac.id` | `password` (`SEED_GPM_PASSWORD`) | `gpm` | Ditolak (403) |

> **Penting:** Ganti kata sandi bawaan atau atur `SEED_ADMIN_PASSWORD` pada `.env` sebelum digunakan di lingkungan produksi.

## Cakupan Sprint 0 (Selesai)

- Kerangka Laravel 12 + Filament 4 panel `/admin` (tema Emerald, bahasa Indonesia)
- Autentikasi, RBAC 12 peran (`super_admin`, `lpm`, `pimpinan_univ`, `dekan`, `upm`, `kaprodi`, `gpm`, `unit_data`, `auditor`, `asesor_internal`, `asesor_eksternal`, `responden`), dan log aktivitas model
- Master data dan seeder riil UA:
  - **10 Unit** (UA, LPM, 7 Fakultas, Pascasarjana)
  - **9 Lembaga Akreditasi** (BAN-PT, LAMDIK, LAMEMBA, LAM INFOKOM, LAMSAMA, LAM Teknik, LAMSPAK, LAM-PTPI, LAMGAMA)
  - **23 Program Studi** terpetakan ke lembaga akreditasi masing-masing (termasuk TP & IAT → LAMGAMA, Hukum Bisnis status `baru`)
  - **Status Akreditasi** (SK Prodi & APT) dengan indikator peringatan masa berlaku (`abu`, `merah <12 bln`, `kuning <24 bln`, `hijau`) dan unggah PDF privat
- Dashboard widget: ringkasan statistik & grafik distribusi prodi per lembaga akreditasi

## Rencana Modul Berikutnya

1. **M0 Data Induk & Konektor** (dosen, mahasiswa, publikasi, PkM, kerja sama, prestasi, snapshot TS, fallback Excel/manual)
2. **M1 Bank Bukti** (penyimpanan hybrid server + tautan Drive, penandaan banyak-ke-banyak, validasi berjenjang)
3. **M2 Mesin Instrumen Multi-LAM** (versi, kriteria, butir, rubrik, rumus kuantitatif, crosswalk SPMI)
4. **M3 PPEPP / SPMI** & **M4 Audit Mutu Internal (AMI)**
5. **M5 Simulasi Akreditasi**, **M6 Portal Asesor**, & **M7 Kuesioner Anonim / Tracer Study**

## Menjalankan Pengujian

```powershell
php artisan test
```
