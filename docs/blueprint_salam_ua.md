# Blueprint SALAM-UA
### Sistem Administrasi Layanan Akreditasi dan Mutu Universitas Annuqayah
*(nama kerja, bisa diganti)* — LPM Universitas Annuqayah · Versi 1.0 · 22 Desember 2026

---

## 1. Ringkasan Eksekutif

SALAM-UA adalah **satu platform** untuk lima kebutuhan LPM: **PPEPP (SPMI)**, **AMI**, **Simulasi Akreditasi**, **Akreditasi (Portal Asesor)**, dan **Kuesioner/Survei**. Platform ini dibangun di atas tiga fondasi yang dipakai bersama:

1. **Data Induk**: data dosen, mahasiswa, lulusan, publikasi, PkM, kerja sama, dan keuangan diinput **sekali** oleh unit pemilik data, lalu dipakai berkali-kali.
2. **Bank Bukti**: satu dokumen bukti diunggah **sekali**, lalu *ditandai* (tag) ke banyak butir: standar SPMI, butir LAMDIK, butir LAMEMBA, dll.
3. **Mesin Instrumen**: instrumen **setiap LAM disimpan sebagai data (bukan kode)**, sehingga 9 lembaga akreditasi, versi instrumen yang berganti, rubrik, rumus, dan syarat perlu cukup **dikonfigurasi**, tanpa memprogram ulang.

> [!IMPORTANT]
> Prinsip utama: **"Input sekali, pakai berkali-kali, diaudit di mana saja."** Bukti yang dipakai saat AMI otomatis tersedia untuk simulasi dan untuk asesor LAM. Temuan AMI dan hasil survei otomatis masuk ke siklus Pengendalian dan Peningkatan PPEPP.

---

## 2. Profil & Konteks Universitas Annuqayah

### 2.1 Peta Prodi dan Lembaga Akreditasi (hasil wawancara)

| UPPS | Program Studi | Lembaga Akreditasi |
| :--- | :--- | :--- |
| Fak. Sains & Teknologi | Matematika, Kimia, Biologi, Sains Lingkungan | **LAMSAMA** |
| | Teknologi Hasil Pertanian | **LAM-PTPI** |
| Fak. Teknik & Transformasi Digital | Teknologi Informasi, Kecerdasan Buatan | **LAM INFOKOM** |
| | Teknik Sipil | **LAM Teknik** |
| Fak. Ushuluddin | Tasawuf & Psikoterapi, Ilmu Al-Qur'an & Tafsir | **LAMGAMA** |
| Fak. Sosial & Humaniora | Ilmu Komunikasi | **LAMSPAK** |
| | Sastra Indonesia | **BAN-PT** |
| Fak. Ekonomi & Bisnis | Ekonomi Syariah, Perbankan Syariah, Bisnis Digital | **LAMEMBA** |
| Fak. Hukum | Hukum Ekonomi Syariah, Hukum Keluarga Islam, Hukum Bisnis | **BAN-PT** |
| Fak. Tarbiyah & Keguruan | PAI, PBA, PIAUD | **LAMDIK** |
| Pascasarjana | Magister PAI | **LAMDIK** |
| | Magister Ekonomi Syariah | **LAMEMBA** |
| **Institusi** | Universitas Annuqayah | **BAN-PT (APT)** |

**Rekap:** 8 UPPS · 23 prodi · **9 lembaga akreditasi + APT** · di bawah Kemendiktisaintek (PDDikti).

> [!NOTE]
> Pemetaan prodi→LAM disimpan sebagai **data konfigurasi**. Jika prodi berpindah lembaga (misalnya HES/HKI ke LAMGAMA), cukup ubah pengaturannya. Riwayat penilaian dengan instrumen lama tetap tersimpan.

### 2.2 Keputusan Desain dari Wawancara

| Topik | Keputusan |
| :--- | :--- |
| Output tahap ini | Blueprint dulu, lalu MVP |
| Kementerian | Kemendiktisaintek (PDDikti) |
| Organ mutu | 3 lapis: **LPM** (universitas) – **UPM/GKM** (fakultas) – **GPM** (prodi) |
| Instrumen AMI | **Terpisah per LAM** (mesin instrumen multi-LAM) |
| Penyimpanan bukti | **Hybrid**: dokumen inti diunggah ke server, file besar lewat tautan Google Drive |
| Integrasi | SIAKAD, Neo Feeder, SISTER, SINTA, **wajib bisa kembali ke input manual** |
| Akses asesor | Portal *read-only* berbatas waktu, disusun per butir LAM, dengan log akses |
| Kuesioner | Wajib anonim, dikaitkan ke SIAKAD (syarat melihat KHS) |
| Teknologi | Laravel + MySQL di VPS/server kampus |
| Pengembang | Dosen LPM dibantu AI (*solo developer*) |
| Target | MVP dalam 3 bulan |
| Fitur tambahan | LKPS otomatis, draf LED, TTE/QR, notifikasi WA/email, dashboard pimpinan, bantuan AI |

---

## 3. Arsitektur Konseptual

```mermaid
flowchart TD
    subgraph SUMBER["Sumber Data (dengan fallback manual)"]
        S1[SIAKAD]
        S2[Neo Feeder PDDikti]
        S3[SISTER]
        S4[SINTA / Scholar]
        S5["Import Excel Template"]
        S6["Form Input Manual"]
    end

    subgraph FONDASI["Fondasi Bersama"]
        F1["Data Induk & Snapshot TS"]
        F2["Bank Bukti (Evidence Repository)"]
        F3["Mesin Instrumen Multi-LAM"]
        F4["Standar SPMI & Crosswalk"]
    end

    subgraph MODUL["Modul Layanan"]
        M1["PPEPP / SPMI"]
        M2["Audit Mutu Internal"]
        M3["Simulasi Akreditasi"]
        M4["Akreditasi & Portal Asesor"]
        M5["Kuesioner & Tracer Study"]
    end

    subgraph KELUARAN["Keluaran"]
        K1["Dashboard Pimpinan"]
        K2["LKPS / LED / Laporan PDF"]
        K3["PTK, RTL & RTM"]
    end

    S1 & S2 & S3 & S4 & S5 & S6 --> F1
    F1 --> F3
    F2 --> F3
    F4 <--> F3
    F3 --> M2 & M3 & M4
    F4 --> M1
    M5 --> F1
    M2 --> K3
    M5 --> K3
    K3 --> M1
    M1 & M2 & M3 & M4 & M5 --> K1 & K2
```

**Alur nilai PPEPP di dalam sistem:**
`Penetapan` (standar & target) → `Pelaksanaan` (unit melaporkan capaian + bukti) → `Evaluasi` (monev, AMI, survei, simulasi) → `Pengendalian` (temuan → PTK → verifikasi → RTM) → `Peningkatan` (revisi standar/target naik) → kembali ke `Penetapan` tahun berikutnya.

---

## 4. Peran & Hak Akses

| Peran | Lingkup | Hak utama |
| :--- | :--- | :--- |
| **Super Admin** | Sistem | Konfigurasi, pengguna, integrasi, backup |
| **Ketua/Staf LPM** | Universitas | Kelola standar SPMI, instrumen LAM, siklus AMI, survei, akreditasi; lihat semua |
| **Pimpinan Universitas** (Rektor/WR) | Universitas | Dashboard, laporan, RTM, persetujuan standar |
| **Dekan/Direktur** | UPPS | Dashboard UPPS, persetujuan PTK/RTL, tanda tangan BA |
| **UPM/GKM Fakultas** | UPPS | Validasi bukti tingkat-2, monev fakultas, koordinasi AMI |
| **Kaprodi** | Prodi | Persetujuan evaluasi diri, PTK, LED |
| **GPM/Tim Mutu Prodi** | Prodi | Input evaluasi diri, unggah dan tandai bukti, lapor capaian |
| **Unit Pemilik Data** (BAAK, Kepegawaian, LPPM, Keuangan, Kerja Sama, Kemahasiswaan, Pustaka, TIK) | Domain data | Kelola satu domain Data Induk untuk semua prodi |
| **Auditor Internal** | Penugasan | Desk evaluation, visitasi, temuan, verifikasi PTK (hanya prodi yang ditugaskan) |
| **Asesor Internal (simulasi)** | Penugasan | Menilai dengan instrumen LAM pada sesi simulasi |
| **Asesor Eksternal LAM** (tamu) | 1 prodi, berbatas waktu | Hanya membaca bukti dan data prodi, mengajukan klarifikasi |
| **Responden** (mhs, dosen, tendik, alumni, pengguna, mitra) | Survei | Mengisi survei yang ditugaskan atau dibagikan lewat tautan |

**Aturan penting:**
- **Konflik kepentingan otomatis:** auditor atau asesor internal **tidak bisa** ditugaskan ke prodi/fakultas tempat ia bertugas (*homebase*).
- **Pemisahan kewenangan:** penginput bukti tidak dapat memvalidasi buktinya sendiri.
- Semua aksi tercatat di **log aktivitas** (siapa, apa, kapan, IP).

---

## 5. Rincian Modul

### M0. Data Induk & Integrasi

**Domain data dan pemiliknya** (prodi tidak menginput ulang):

| Domain | Pemilik | Sumber utama | Fallback |
| :--- | :--- | :--- | :--- |
| Struktur organisasi, prodi, status akreditasi | LPM | — | Manual |
| Mahasiswa (aktif, baru, lulus, DO, per angkatan) | BAAK | SIAKAD / Neo Feeder | Import Excel |
| Dosen (DTPS, jabfung, pendidikan, serdos, EWMP) | Kepegawaian | SISTER | Import Excel |
| Publikasi, sitasi, HKI | LPPM | SINTA / Scholar | Form manual |
| Penelitian & PkM (judul, dana, sumber, mhs terlibat) | LPPM | — | Form + Excel |
| Kerja sama (MoU/MoA/IA, tingkat, bukti implementasi) | Bag. Kerja Sama | — | Form |
| Prestasi mahasiswa | Kemahasiswaan | — | Form + bukti |
| Keuangan (dana operasional, investasi, per prodi) | Keuangan | — | Excel |
| Sarpras & laboratorium | Umum/Lab | — | Form |
| Lulusan (waktu tunggu, kesesuaian bidang) | Pusat Karir | Modul Tracer (M5) | — |

**Pola konektor dengan fallback.** Setiap domain punya pengaturan **"Sumber Aktif"**: `API` → `Import Excel` → `Manual`. Data masuk ke **tabel staging**, divalidasi (duplikasi, format NIDN/NIM, rentang tahun), lalu dipromosikan ke data resmi. Setiap baris menyimpan **asal data** (`sumber: SISTER, 03-01-2027` atau `manual: operator X`). Jika API gagal, admin cukup mengganti sumber ke Excel tanpa menunggu perbaikan.

**Snapshot TS.** Data dihitung per Tahun Sekarang (**TS, TS-1, TS-2**). Saat prodi mengajukan akreditasi, data **dibekukan** sebagai *snapshot*. Angka yang dilihat asesor tidak berubah walaupun data harian terus diperbarui.

---

### M1. Bank Bukti (Evidence Repository)

- **Metadata bukti:** judul, jenis (SK, pedoman, laporan, notulen, foto, dll.), unit pemilik, tahun/TS, tanggal terbit, masa berlaku, tingkat kerahasiaan (publik/internal/asesor).
- **Penyimpanan hybrid:** unggah (PDF, maks. 20 MB, dipindai antivirus) **atau** tautan Google Drive. Tautan diperiksa otomatis secara berkala dan diberi tanda **"tautan rusak"** jika tidak bisa diakses.
- **Penandaan banyak-ke-banyak:** satu bukti → banyak tag (indikator standar SPMI, butir LAM mana pun, butir AMI). Contoh: *SK Tim GPM* sekaligus menjadi bukti LAMDIK E.62, LAMEMBA 2.1.3, LAMSAMA A.3, dan Standar Pengelolaan SPMI.
- **Versi:** bukti yang direvisi tetap menyimpan versi lama. Penilaian yang sudah selesai tetap merujuk versi saat dinilai.
- **Validasi berjenjang:** `Draf` → `Diajukan GPM` → `Divalidasi UPM` → `Terverifikasi LPM`. Hanya bukti terverifikasi yang tampil di Portal Asesor.
- **Bukti bersama (tingkat universitas/fakultas):** dokumen seperti Renstra, Statuta, dan Kebijakan SPMI diunggah sekali oleh LPM, lalu **diwarisi** oleh semua prodi.
- **Matriks kelengkapan:** tampilan per prodi × butir LAM berwarna (merah: belum ada bukti, kuning: belum divalidasi, hijau: lengkap). *(Tahap 3: AI memeriksa kesesuaian isi bukti dengan butir.)*

---

### M2. Mesin Instrumen Multi-LAM (jantung sistem)

Setiap instrumen akreditasi disimpan sebagai **data terstruktur yang berversi**:

```
Lembaga (LAMDIK) → Versi Instrumen (IAPS 3.0, S1, Unggul) → Kriteria → [Dimensi] → Butir/Elemen/Indikator
   └─ setiap butir memiliki: kode, deskripsi, klaster (Luaran/Proses/Masukan), bobot,
      tipe penilaian, rubrik per level, rumus (jika kuantitatif), sumber data,
      bukti yang diharapkan, penanda SYARAT PERLU, pemetaan ke standar SPMI
```

**Tipe penilaian yang didukung** (mencakup semua LAM di UA):

| Tipe | Contoh LAM | Cara kerja |
| :--- | :--- | :--- |
| Skor 0–4 berbobot | LAMDIK, LAM INFOKOM, BAN-PT, LAM Teknik | Penilai memilih level rubrik; skor × bobot |
| Biner Melampaui / Tidak Melampaui SN Dikti | LAMEMBA | Persentase indikator yang melampaui |
| Ordinal kualitatif (Kurang–Cukup–Baik–Baik Sekali) | LAMSAMA | Level dipetakan ke angka untuk analisis |
| Kuantitatif otomatis | Rasio DTPS:mhs, % Doktor, % publikasi, dana per DTPS | **Dihitung dari Data Induk** dengan rumus |

**Rumus kuantitatif** ditulis sebagai ekspresi aman (Symfony ExpressionLanguage), contohnya:
```
skor = persen_dtps_doktor >= 50 ? 4 : (persen_dtps_doktor >= 25 ? 3 : 2)
```
Variabel seperti `persen_dtps_doktor` diambil dari Data Induk sesuai *snapshot* TS prodi. Rumus dapat diperbaiki LPM tanpa mengubah kode program.

**Aturan peringkat (rule engine)** per versi instrumen, disimpan dalam bentuk JSON. Ilustrasi:
```json
{
  "agregasi": "jumlah_berbobot",
  "skala_maks": 400,
  "peringkat": [
    {"status": "Unggul",      "syarat": ["total >= ambang_unggul", "semua_syarat_perlu_unggul >= 3"]},
    {"status": "Baik Sekali", "syarat": ["total >= ambang_bs", "semua_syarat_perlu_bs >= 3"]},
    {"status": "Baik",        "syarat": ["total >= 200"]},
    {"status": "Tidak Terakreditasi", "syarat": ["lainnya"]}
  ]
}
```
*(Angka ambang diisi sesuai dokumen resmi masing-masing LAM saat input instrumen.)*

**Crosswalk ke Standar SPMI.** Matriks pemetaan 4 LAM → 16 standar yang sudah LPM susun ([01_matriks_pemetaan_silang_4_lam.md](file:///e:/projects/ami_ua_2026/instrumen_ami_2027/01_matriks_pemetaan_silang_4_lam.md)) **tidak terbuang**. Matriks ini menjadi **lapisan penghubung** antara butir LAM dan standar SPMI UA. Hasilnya:
- Satu bukti dapat memenuhi beberapa LAM sekaligus.
- Laporan AMI tingkat universitas tetap bisa disajikan **per standar SPMI**, walaupun tiap prodi diaudit dengan instrumen LAM-nya sendiri.

**Input instrumen.** Instrumen dimasukkan melalui **template Excel baku**, lalu diimpor (dibantu AI untuk ekstraksi dari PDF matriks LAM). Prioritas pengisian: LAMDIK, LAMEMBA, LAM INFOKOM, LAMSAMA (dokumennya sudah ada di [matriks_dan_pedoman_penilaian](file:///e:/projects/ami_ua_2026/matriks_dan_pedoman_penilaian)), lalu BAN-PT, LAMGAMA, LAM Teknik, LAMSPAK, LAM-PTPI, dan IAPT.

> [!TIP]
> **Sesi Penilaian generik.** AMI, Simulasi, dan Evaluasi Diri prodi memakai **satu mekanisme penilaian yang sama** (sesi → penilai → skor per butir → catatan → bukti). Bedanya hanya pada *konteks* dan alur kerja. Pendekatan ini memangkas pekerjaan pengembangan hingga separuhnya, sangat penting untuk pengembang tunggal.

---

### M3. PPEPP / SPMI

| Tahap | Fitur |
| :--- | :--- |
| **Penetapan** | Repositori 4 dokumen SPMI (Kebijakan, Manual, Standar, Formulir) berversi dan ber-SK. Standar → indikator → **target per unit per tahun** (target prodi boleh di atas target universitas). Alur persetujuan: LPM menyusun → Senat/Rektor menetapkan → SK dan QR. |
| **Pelaksanaan** | Unit melaporkan **capaian indikator** per semester atau tahun, disertai bukti dari Bank Bukti. Indikator kuantitatif diisi otomatis dari Data Induk. Kalender mutu dan pengingat tenggat. |
| **Evaluasi** | Monev otomatis (capaian vs target, berwarna), ditambah hasil AMI, survei, dan simulasi. Analisis kesenjangan per standar dan per unit. |
| **Pengendalian** | Semua ketidaksesuaian (dari monev, AMI, survei, asesor) masuk ke satu **Register PTK/RTL**: akar masalah, tindakan, penanggung jawab, tenggat, bukti penyelesaian, verifikasi. **Rapat Tinjauan Manajemen (RTM)**: agenda otomatis dari rekap, notulen, keputusan, dan tindak lanjut. |
| **Peningkatan** | Usulan revisi standar atau kenaikan target dari RTM → versi standar baru untuk siklus berikutnya. Riwayat peningkatan antarversi tersimpan sebagai **bukti siklus PPEPP berjalan** (dibutuhkan LAMDIK E.64, LAMSAMA A.3, LAMEMBA 2.1.3, INFOKOM Kriteria 1). |

---

### M4. Audit Mutu Internal (instrumen per LAM)

```mermaid
sequenceDiagram
    participant LPM
    participant Auditor
    participant Prodi as Prodi/GPM
    participant Pimpinan as Dekan/Kaprodi

    LPM->>LPM: Buat Siklus AMI (periode, instrumen per LAM, jadwal sesi)
    LPM->>Auditor: Penugasan + Surat Tugas (cek konflik kepentingan, QR)
    LPM->>Prodi: Notifikasi pembukaan evaluasi diri
    Prodi->>Prodi: Isi skor mandiri per butir LAM + tandai bukti
    Prodi->>Auditor: Ajukan evaluasi diri
    Auditor->>Auditor: Desk evaluation (skor, catatan, daftar tilik visitasi)
    Auditor->>Prodi: Visitasi / wawancara (catatan di tablet/HP)
    Auditor->>Pimpinan: Konfirmasi temuan (KTS Mayor/Minor, Observasi, Rekomendasi)
    Pimpinan->>Auditor: Setuju, tanda tangan Formulir Temuan dan BA (QR)
    Prodi->>Prodi: Susun PTK (akar masalah, tindakan, tenggat)
    Auditor->>Prodi: Verifikasi penyelesaian PTK
    LPM->>LPM: Laporan AMI per prodi, UPPS, universitas, lalu bahan RTM
```

**Fitur kunci:**
- **Perencanaan:** siklus AMI per tahun. Instrumen otomatis mengikuti LAM prodi. Jadwal sesi pagi/siang per UPPS dibuat otomatis dan dicek agar tidak bentrok (auditor yang sama tidak bisa di dua tempat pada sesi yang sama).
- **Dokumen otomatis berkop LPM:** surat edaran, surat tugas, jadwal, daftar hadir, formulir temuan, berita acara, laporan. Semuanya bertanda tangan **QR terverifikasi** (pindai → halaman verifikasi resmi di domain kampus). Template mengikuti format surat yang sudah dipakai (kop, TTD, stempel).
- **Lembar Kerja Auditor digital:** menggantikan `Lembar_Kerja_Auditor_AMI_2026.xlsx`. Skor dan bobot langsung terhitung dengan **prediksi peringkat** sesuai aturan LAM, termasuk tanda **syarat perlu yang belum terpenuhi**.
- **Klasifikasi temuan:** KTS Mayor, KTS Minor, Observasi (OB), Rekomendasi/Peluang Peningkatan. Setiap temuan tertaut ke butir LAM dan standar SPMI.
- **Siklus hidup temuan:**

```mermaid
stateDiagram-v2
    [*] --> Draf
    Draf --> Dikonfirmasi: disepakati auditee
    Dikonfirmasi --> PTK_Disusun: prodi isi rencana
    PTK_Disusun --> Dalam_Perbaikan: disetujui Kaprodi/Dekan
    Dalam_Perbaikan --> Menunggu_Verifikasi: bukti diunggah
    Menunggu_Verifikasi --> Dalam_Perbaikan: ditolak auditor
    Menunggu_Verifikasi --> Selesai: diverifikasi
    Dalam_Perbaikan --> Terlambat: lewat tenggat
    Terlambat --> Menunggu_Verifikasi
    Selesai --> [*]
```

- **Perbandingan antartahun:** skor AMI 2026 vs 2027 per butir untuk melihat tren perbaikan.
- **Catatan khusus prodi baru** (misalnya kasus Hukum Bisnis tanpa mahasiswa): butir yang bergantung pada data mahasiswa atau lulusan dapat ditandai **"Belum Berlaku (N/A)"** dengan alasan, sehingga tidak merusak perhitungan.

---

### M5. Simulasi Akreditasi

Tujuannya agar prodi **berlatih seperti akreditasi sungguhan** dan mengetahui peringkat yang diprediksi sebelum mengajukan ke LAM.

1. **Pembuatan LKPS otomatis.** Tabel LKPS sesuai format masing-masing LAM dibuat dari *snapshot* Data Induk: dosen, mahasiswa, publikasi, penelitian, PkM, kerja sama, keuangan, lulusan. Tersedia ekspor Excel dalam format template LAM.
2. **Draf LED/ED.** Kerangka LED per LAM terisi otomatis dengan data, tabel, dan daftar bukti. GPM melengkapi narasinya. *(Tahap 3: AI membuat draf narasi dari data dan bukti.)*
3. **Asesmen Kecukupan (AK) simulasi.** Dua asesor internal menilai secara mandiri, lalu sistem menampilkan selisih skor antarasesor dan memfasilitasi rekonsiliasi, sama seperti proses LAM.
4. **Asesmen Lapangan (AL) simulasi.** Daftar klarifikasi dan jadwal visitasi tiruan.
5. **Hasil:** prediksi peringkat (Unggul / Baik Sekali / Baik / Terakreditasi / Tidak), **daftar syarat perlu yang gagal**, skor per kriteria (grafik radar), dan **analisis kesenjangan**.
6. **Simulasi "bagaimana jika":** misalnya "jika 2 dosen lagi menjadi Lektor dan publikasi Sinta 4 bertambah 3, skor naik X dan status berubah menjadi Y". Fitur ini membantu pimpinan memilih investasi perbaikan paling efektif.
7. **Papan kesiapan:** semua prodi dengan hitung mundur masa berlaku SK akreditasi, skor simulasi terakhir, dan kelengkapan bukti.

---

### M6. Akreditasi & Portal Asesor

**Manajemen akreditasi:**
- Registri status akreditasi seluruh prodi dan institusi: lembaga, peringkat, nomor SK, tanggal, masa berlaku, dan file SK.
- **Peringatan dini** 24, 18, 12, dan 6 bulan sebelum masa berlaku habis (dashboard dan WA).
- Tahapan pengajuan per LAM: persiapan → simulasi → *submit* → AK → AL → keputusan → banding/pemantauan. Ada daftar tugas (*checklist*) per tahap.
- Untuk status **Unggul bersyarat/2–3 tahun**: pemantauan syarat yang harus dipertahankan.

**Portal Asesor (akses tamu):**
- **Akun atau tautan ajaib (*magic link*) berbatas waktu** (misalnya selama periode AK/AL), terkunci pada **satu prodi dan satu snapshot**. Login dengan OTP email.
- Asesor wajib menyetujui pernyataan kerahasiaan sebelum masuk.
- **Navigasi persis mengikuti struktur instrumen LAM prodi:** Kriteria → Butir → daftar bukti terverifikasi + data LKPS terkait + narasi LED. Tersedia pencarian teks.
- **Penampil PDF dalam browser** dengan **watermark dinamis** (nama asesor + waktu). Unduhan dapat diatur per dokumen (diizinkan/dilarang).
- **Kanal klarifikasi:** asesor bertanya per butir, prodi menjawab dan melampirkan bukti tambahan. Semua tercatat sebagai bahan AL.
- **Log akses lengkap:** dokumen yang dibuka, kapan, dan berapa lama. Prodi dapat melihat butir yang paling sering dibuka asesor.
- **Ekspor paket bukti** (ZIP berindeks + daftar isi PDF) sebagai cadangan jika LAM meminta unggahan ke sistem mereka.

---

### M7. Kuesioner, Survei & Tracer Study

**Jenis survei bawaan (template siap pakai, bisa diubah):**

| Survei | Responden | Saluran |
| :--- | :--- | :--- |
| EDOM (evaluasi dosen oleh mahasiswa) | Mahasiswa per kelas/MK | Login + syarat SIAKAD |
| Kepuasan layanan akademik & non-akademik | Mahasiswa | Login + syarat SIAKAD |
| Pemahaman VMTS | Mahasiswa, dosen, tendik | Login |
| Kepuasan dosen & tendik | Dosen, tendik | Login |
| Tracer study | Alumni | Tautan unik via WA/email |
| Kepuasan pengguna lulusan | Atasan/instansi alumni | Tautan unik (dari data tracer) |
| Kepuasan mitra kerja sama | Mitra | Tautan unik |

**Pembuat survei:** skala Likert 1–4/1–5, pilihan ganda, isian, matriks, logika lompat, serta skala ganda **harapan vs kenyataan** (analisis kesenjangan/IPA).

**Rancangan anonimitas (wajib anonim, tetap bisa dikontrol):**

```mermaid
flowchart LR
    A["Mahasiswa login"] --> B["Tabel PARTISIPASI: id_user, id_survei, selesai_pada"]
    A --> C["Tabel RESPONS: id_survei, prodi, angkatan, kelas, jawaban"]
    B -. "TIDAK ADA relasi" .- C
    B --> D["API status untuk SIAKAD: sudah isi / belum"]
    D --> E["SIAKAD membuka akses KHS"]
```

- Tabel **partisipasi** (siapa sudah mengisi) dan tabel **respons** (isi jawaban) **tidak saling terhubung**. Urutan respons juga diacak, sehingga jawaban tidak dapat dilacak ke individu, bahkan oleh admin.
- **Ambang pelaporan minimum:** hasil per dosen atau per kelas baru ditampilkan jika respons ≥ 5, untuk mencegah identifikasi.
- **Integrasi SIAKAD:** SALAM-UA menyediakan endpoint `GET /api/survei/status?nim=...` (dengan kunci API). **Fallback:** jika SIAKAD belum siap, BAAK mengunduh daftar status pengisian (Excel) atau mahasiswa menunjukkan **bukti pengisian ber-QR**.

**Analisis & tindak lanjut:**
- Indeks Kepuasan per unsur, unit, dan tahun. Tingkat respons dipantau langsung. Analisis Kepentingan–Kinerja (IPA).
- **Laporan survei otomatis** berkop LPM, ditambah **ringkasan publik** (LAM mensyaratkan hasil survei dipublikasikan).
- Butir dengan skor di bawah ambang **otomatis menjadi usulan PTK** di Register PPEPP. Inilah yang menutup siklus *survei → tindak lanjut* yang ditanyakan semua LAM.
- **Tracer study:** instrumen dapat diselaraskan dengan kuesioner inti tracer Kemendiktisaintek. Hasilnya (waktu tunggu, kesesuaian bidang, wirausaha) otomatis mengisi Data Induk lulusan untuk LKPS.

---

### M8. Dashboard & Laporan

- **Rektor/WR:** peta kesiapan akreditasi 23 prodi (*heatmap*), masa berlaku SK, capaian standar SPMI, status PTK universitas, indeks kepuasan.
- **Dekan/UPM:** semua hal di atas untuk lingkup UPPS, ditambah prodi yang tertinggal.
- **Kaprodi/GPM:** daftar tugas (*to-do*) mutu: bukti yang kurang, PTK jatuh tempo, survei berjalan, skor simulasi.
- **LPM:** pusat kendali siklus (AMI, survei, akreditasi berjalan), kinerja auditor, dan kualitas data.
- Semua laporan dapat diekspor ke **PDF berkop** dan **Excel**.

### M9. Layanan Pendukung

| Layanan | MVP | Lanjutan |
| :--- | :--- | :--- |
| Notifikasi | Email + notifikasi dalam aplikasi | WhatsApp gateway (Fonnte/Wablas/Qontak) |
| Tanda tangan | **QR verifikasi internal** (hash dokumen + halaman verifikasi) | TTE tersertifikasi (BSrE/Privy) |
| AI (Gemini API) | — | Cek kesesuaian bukti–butir, ringkasan temuan, saran RTL, draf narasi LED, ekstraksi instrumen dari PDF |
| Log & keamanan | Log aktivitas, 2FA untuk admin/LPM | Laporan audit akses |

---

## 6. Model Data Inti

```mermaid
erDiagram
    UNIT ||--o{ PRODI : membawahi
    PRODI }o--|| LEMBAGA_AKREDITASI : "diakreditasi oleh"
    PRODI ||--o{ STATUS_AKREDITASI : memiliki
    LEMBAGA_AKREDITASI ||--o{ VERSI_INSTRUMEN : menerbitkan
    VERSI_INSTRUMEN ||--o{ KRITERIA : memuat
    KRITERIA ||--o{ BUTIR : memuat
    BUTIR ||--o{ LEVEL_RUBRIK : memiliki
    STANDAR_SPMI ||--o{ INDIKATOR_STANDAR : memuat
    INDIKATOR_STANDAR ||--o{ TARGET_CAPAIAN : "target per unit-tahun"
    BUTIR }o--o{ INDIKATOR_STANDAR : crosswalk
    DOKUMEN_BUKTI ||--o{ VERSI_BUKTI : berversi
    DOKUMEN_BUKTI }o--o{ BUTIR : "ditandai ke"
    DOKUMEN_BUKTI }o--o{ INDIKATOR_STANDAR : "ditandai ke"
    SESI_PENILAIAN }o--|| VERSI_INSTRUMEN : memakai
    SESI_PENILAIAN }o--|| PRODI : menilai
    SESI_PENILAIAN ||--o{ PENILAI_SESI : "ditugaskan"
    SESI_PENILAIAN ||--o{ SKOR_BUTIR : menghasilkan
    SESI_PENILAIAN ||--o{ TEMUAN : menghasilkan
    TEMUAN ||--o| PTK : "ditindaklanjuti"
    SNAPSHOT_DATA ||--o{ SESI_PENILAIAN : "dasar perhitungan"
    AKREDITASI ||--o{ AKSES_ASESOR : memberi
    AKSES_ASESOR ||--o{ LOG_AKSES : mencatat
    SURVEI ||--o{ PERTANYAAN : memuat
    SURVEI ||--o{ PARTISIPASI : "siapa sudah isi"
    SURVEI ||--o{ RESPONS : "isi anonim"
```

`SESI_PENILAIAN.jenis` ∈ {`evaluasi_diri`, `ami`, `simulasi_ak`, `simulasi_al`}: satu struktur yang dipakai bersama oleh tiga modul.

---

## 7. Teknologi & Infrastruktur

| Lapisan | Pilihan | Alasan |
| :--- | :--- | :--- |
| Framework | **Laravel 12** (PHP 8.3) | Sesuai preferensi, ekosistem besar, mudah dibantu AI |
| Panel admin & UI | **Filament 4** (Livewire) | CRUD, form, tabel, dashboard, dan multi-panel jadi **10× lebih cepat**, ideal untuk pengembang tunggal |
| Database | MySQL 8 / MariaDB 10.11 | Sesuai preferensi |
| Paket kunci | spatie/laravel-permission (RBAC), spatie/laravel-medialibrary (berkas), spatie/laravel-activitylog (log), maatwebsite/excel (impor/ekspor), barryvdh/laravel-dompdf atau Browsershot (PDF), simplesoftwareio/simple-qrcode, symfony/expression-language (rumus) | Teruji dan terdokumentasi baik |
| Antrean & jadwal | Laravel Queue (driver database) + Scheduler (cron) | Tanpa server tambahan |
| Penampil PDF | PDF.js + lapisan watermark | Portal asesor |
| Server (MVP) | VPS 4 vCPU / 8 GB RAM / 200 GB SSD, Ubuntu 24.04, Nginx, HTTPS | Cukup untuk sekitar 5.000 pengguna, termasuk lonjakan pengisian EDOM |
| Domain | `mutu.annuqayah.ac.id` (+ `verifikasi.` untuk QR) | — |
| Backup | Harian: database + berkas ke penyimpanan terpisah (Google Drive kampus/S3), simpan 30 hari, uji pemulihan tiap bulan | Strategi 3-2-1 |

**Panel terpisah di Filament:** `/admin` (LPM), `/unit` (Dekan, UPM, Kaprodi, GPM, unit data), `/audit` (auditor/asesor internal), `/asesor` (tamu LAM), `/survei` (responden, ramah ponsel).

**Keamanan & kepatuhan:** HTTPS wajib, 2FA untuk peran sensitif, pembatasan percobaan login, enkripsi kolom data pribadi, dan kebijakan privasi survei sesuai **UU No. 27/2022 tentang Pelindungan Data Pribadi**.

---

## 8. Roadmap Pengembangan

> [!WARNING]
> Target 3 bulan untuk **pengembang tunggal** realistis **hanya jika** MVP difokuskan pada inti yang paling sering dipakai, dan Filament dimanfaatkan maksimal. Fitur seperti LKPS otomatis lintas 9 LAM, AI, dan TTE tersertifikasi ditempatkan di fase berikutnya.

### Fase 1: MVP (4 Jan – 27 Mar 2027, 12 minggu)

| Minggu | Pekerjaan | Hasil |
| :---: | :--- | :--- |
| 1 | Server, kerangka Laravel + Filament, autentikasi, RBAC, data organisasi, prodi, dan LAM | Sistem bisa login per peran |
| 2–3 | Data Induk (dosen, mahasiswa agregat, publikasi, PkM, kerja sama, prestasi) + template impor Excel + staging/validasi | Data TS-2 s.d. TS terisi untuk 2 fakultas pilot |
| 4–5 | Bank Bukti (unggah/tautan, tag, versi, validasi berjenjang, matriks kelengkapan) | Prodi pilot mulai mengunggah |
| 5–6 | Mesin Instrumen + importer Excel; input **LAMDIK & LAMEMBA** (pilot), lalu INFOKOM & LAMSAMA | Instrumen 4 LAM siap |
| 7–9 | **Modul AMI lengkap**: siklus, penugasan + cek konflik kepentingan, jadwal, evaluasi diri, lembar kerja auditor, temuan, PTK, dokumen PDF berkop + QR | Siap untuk AMI berikutnya |
| 10–11 | **Kuesioner**: pembuat survei, 7 template, anonimitas, tautan eksternal, endpoint status SIAKAD + fallback, laporan | EDOM & kepuasan semester genap |
| 11–12 | **Portal Asesor** dasar (akses berbatas waktu, navigasi per butir, watermark, log) + dashboard pimpinan dasar + UAT + pelatihan | **Peluncuran pilot: FTK (LAMDIK) & FEB (LAMEMBA)** |

### Fase 2: Penguatan (Apr – Jun 2027)
- **Simulasi Akreditasi** (AK 2 asesor + rekonsiliasi, prediksi peringkat, *what-if*).
- **Generator LKPS** per LAM (mulai dari LAMDIK & LAMEMBA).
- **PPEPP penuh**: penetapan standar berversi, target per unit, monev capaian, RTM.
- Integrasi otomatis **SISTER, Neo Feeder, SINTA, SIAKAD** (fallback tetap aktif).
- Notifikasi **WhatsApp**. Input instrumen **BAN-PT, LAMGAMA, LAM Teknik, LAMSPAK, LAM-PTPI**. Perluasan ke semua UPPS.

### Fase 3: Kecerdasan & Institusi (Jul – Des 2027)
- **Asisten AI**: cek kesesuaian bukti, ringkasan temuan, saran RTL, draf narasi LED, ekstraksi instrumen dari PDF.
- Modul **APT (Akreditasi Institusi)**, peringatan masa berlaku, analitik tren multitahun.
- TTE tersertifikasi (BSrE/Privy), PWA untuk visitasi luring.
- **AMI 2027 (November) berjalan penuh di SALAM-UA** untuk 23 prodi.

```mermaid
flowchart LR
    A["Jan-Mar 2027: MVP pilot FTK + FEB"] --> B["Apr-Jun 2027: Simulasi, LKPS, PPEPP, integrasi"]
    B --> C["Jul-Okt 2027: AI, APT, semua LAM"]
    C --> D["Nov 2027: AMI 23 prodi full digital"]
```

---

## 9. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Pengembang tunggal (*bus factor* = 1) | Sistem berhenti jika pengembang berhalangan | Kode di Git (repo privat), dokumentasi + README deploy, konvensi Laravel standar, libatkan 1 kader tendik TIK sejak awal |
| Input 9 instrumen LAM memakan waktu | MVP molor | Template Excel + ekstraksi dibantu AI; mulai dari 2 LAM pilot |
| Data Induk tidak lengkap atau tidak konsisten dengan PDDikti | Skor simulasi menyesatkan | Staging + validasi, label asal data, laporan selisih vs Feeder |
| Unit enggan menginput | Bank bukti kosong | Kewajiban dalam SK Rektor, dashboard kelengkapan per unit dibahas di RTM |
| Instrumen LAM berganti versi | Penilaian usang | Mesin instrumen berversi; riwayat tetap utuh |
| Kebocoran data responden atau dokumen | Hukum & reputasi | Desain anonim, watermark, log, 2FA, enkripsi, backup terenkripsi |
| Lonjakan akses saat EDOM | Server lambat | Jadwal pengisian bertahap per fakultas, cache, antrean |

---

## 10. Pertanyaan Terbuka untuk Putaran Wawancara Berikutnya

1. **Server:** sudah ada VPS/server kampus? Spesifikasi dan siapa admin jaringannya? Apakah subdomain `annuqayah.ac.id` bisa dibuat?
2. **SIAKAD:** dikembangkan sendiri atau vendor? Apakah bisa memanggil API eksternal (untuk syarat KHS)?
3. **Dokumen SPMI** (Kebijakan, Manual, Standar, Formulir) yang berlaku sekarang: berapa standar, dan apakah sudah mengacu Permendiktisaintek 39/2025?
4. **Jumlah pengguna:** perkiraan mahasiswa aktif, dosen, tendik (untuk kapasitas server dan rencana EDOM).
5. **Data historis:** apakah hasil AMI 2025/2026 (file xlsx lembar kerja auditor) perlu dimigrasikan sebagai pembanding?
6. **Instrumen LAMGAMA, LAM Teknik, LAMSPAK, LAM-PTPI, BAN-PT, IAPT:** apakah dokumennya sudah dimiliki LPM?
7. **Akreditasi terdekat:** prodi mana yang masa berlakunya habis paling cepat? (menentukan prioritas pilot simulasi)
8. **Anggaran operasional:** WA gateway (sekitar Rp 100–300 rb/bulan), VPS, API AI. Apakah tersedia?
9. **Asesor eksternal:** apakah LAM mengizinkan atau mewajibkan akses ke sistem internal PT, atau hanya melalui sistem LAM (misalnya SIMAk/SAPTO)?

---

## Lampiran A: Struktur Modul Kode (usulan)

```
app/
  Domain/
    Organisasi/      (Unit, Prodi, Lembaga, StatusAkreditasi)
    DataInduk/       (Dosen, Mahasiswa, Publikasi, Penelitian, PkM, KerjaSama, Snapshot, Konektor/)
    Bukti/           (Dokumen, Versi, Tag, Validasi)
    Instrumen/       (Versi, Kriteria, Butir, Rubrik, RumusEvaluator, AturanPeringkat, Crosswalk)
    Penilaian/       (SesiPenilaian, Penilai, SkorButir, Temuan, PTK)   <- dipakai AMI & Simulasi
    Spmi/            (Standar, Indikator, Target, Capaian, RTM)
    Akreditasi/      (Pengajuan, AksesAsesor, Klarifikasi, LogAkses)
    Survei/          (Survei, Pertanyaan, Partisipasi, Respons, Analisis)
  Filament/
    Admin/  Unit/  Audit/  Asesor/  Survei/        (5 panel)
  Services/  (PdfGenerator, QrVerifier, Notifier, GeminiAssistant)
```

## Lampiran B: Aset LPM yang Langsung Dipakai Ulang

| Aset yang sudah ada | Dipakai sebagai |
| :--- | :--- |
| [01_matriks_pemetaan_silang_4_lam.md](file:///e:/projects/ami_ua_2026/instrumen_ami_2027/01_matriks_pemetaan_silang_4_lam.md) | Data crosswalk butir LAM ↔ standar SPMI |
| [02_instrumen_ami_unggul_rubrik_dan_eviden.md](file:///e:/projects/ami_ua_2026/instrumen_ami_2027/02_instrumen_ami_unggul_rubrik_dan_eviden.md) | Daftar bukti yang diharapkan per butir |
| Folder [matriks_dan_pedoman_penilaian](file:///e:/projects/ami_ua_2026/matriks_dan_pedoman_penilaian) (LAMDIK, LAMEMBA, INFOKOM, LAMSAMA) | Sumber input Mesin Instrumen |
| `Lembar_Kerja_Auditor_AMI_2026*.xlsx` | Acuan desain lembar kerja auditor digital & data migrasi |
| Surat edaran, surat tugas, jadwal AMI (LaTeX) + `kop_surat_lpm.png`, `ttd_stempel_lpm.png` | Template dokumen PDF otomatis |
