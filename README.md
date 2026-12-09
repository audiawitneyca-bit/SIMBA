# SIMBA — Sistem Informasi Manajemen Beasiswa
> 🌱 *Menabur dengan doa, bekerja dengan sukacita, menanti tuaian berkat dari-Nya.*

**SIMBA (Sistem Informasi Manajemen Beasiswa)** adalah aplikasi web berbasis **PHP Native + MySQL** yang berfungsi sebagai **Penyalur & Pengelola Beasiswa Terpusat (Satu Pintu)**. Sistem ini menghimpun berbagai program beasiswa dari beragam instansi mitra/penyelenggara dan mendigitalisasi seluruh proses seleksi administrasi—mulai dari publikasi program, pendaftaran penuh & unggah dokumen, screening berkas bertahap, revisi mandiri, hingga cetak **Bukti Lolos Seleksi** dan **Rekap Penerima (PDF/CSV)** untuk *handover* ke Instansi Penyelenggara.

---

## Konsep Bisnis & Batasan Aktor

| Pihak | Status Login | Peran & Tanggung Jawab |
| :--- | :--- | :--- |
| **Admin (Tim SIMBA)** | Aktor Login (`admin`) | Mengelola program beasiswa (CRUD, instansi penyelenggara, kuota, deadline, program unggulan), meninjau dokumen unggahan pelamar (*inline preview* + *lightbox zoom*), memperbarui tahapan seleksi & catatan/instruksi, mencatat audit trail otomatis (`log_verifikasi`), serta mencetak/mengekspor **Rekap Penerima (`Diterima`)** untuk *handover*. |
| **Pendaftar (Mahasiswa)** | Aktor Login (`pendaftar`) | Registrasi/login (manual & Google OAuth 2.0), melengkapi profil akademik (NIM, Universitas, Jenjang, Jurusan, Semester, IPK, No. HP), eksplorasi & filter beasiswa, mengisi formulir pendaftaran penuh & upload berkas, memantau progres 5 tahap & catatan admin, memperbaiki berkas saat `Revisi`, serta mencetak **Bukti Lolos Seleksi** saat `Diterima`. |
| **Instansi Penyelenggara / Mitra** | **Pihak Eksternal** *(Bukan Aktor Login)* | Kerja sama dan penyerahan informasi program dilakukan di luar sistem kepada Admin SIMBA. Sistem berakhir pada tahap **Handover**: Admin menyerahkan rekap resmi penerima (PDF/CSV), sedangkan Mahasiswa membawa **Bukti Lolos Seleksi** dari SIMBA untuk daftar ulang/pencairan dana. |

---

## Fitur Utama

### Portal Mahasiswa (Pendaftar)
- **Autentikasi Ganda:** Login/Registrasi manual (`password_hash` / `password_verify`) dan **Google OAuth 2.0** (aman di macOS MAMP maupun Windows Laragon).
- **Katalog & Filter Beasiswa:** Filter berdasarkan Jenjang, Jurusan, Kuota, dan kata kunci pencarian lengkap dengan indikator sisa hari *deadline* dan status buka/tutup.
- **Halaman Penuh Formulir Pendaftaran (`pages/daftar_beasiswa.php`):** Pre-fill otomatis dari profil akademik, dropzone upload **KTM**, **Transkrip Nilai**, dan **Dokumen Pendukung** (`PDF/JPG/PNG`, maks `2 MB`), proteksi *anti double-apply*, validasi batas kuota penuh, serta mode revisi berkas mandiri (`?revisi=ID`).
- **Monitoring Status 5 Tahap (`pages/monitoring_status.php`):** Stepper visual (`Pendaftaran` → `Screening Berkas` → `Verifikasi Akademik` → `Seleksi Akhir` → `Pengumuman`), status screening per dokumen, dan kotak **Catatan/Instruksi Admin**.
- **Cetak Bukti Lolos Seleksi (`pages/cetak_bukti.php`):** Surat resmi *print-friendly* (`window.print()` / Save as PDF) yang diproteksi di backend hanya untuk pemilik pendaftaran berstatus `Diterima`.

### Panel Administrator (Tim SIMBA)
- **Dashboard Ringkasan 5 Metrik (`pages/dashboard_admin.php`):** Total Program Beasiswa, Total Pendaftar, Menunggu Verifikasi, Perlu Revisi, dan Peserta Lolos.
- **Manajemen Program Beasiswa (`pages/kelola_beasiswa.php`):** Tambah, edit, tutup, hapus program, dan atur program unggulan (*Paling Banyak Diminati*) di landing page.
- **Screening Berkas & Tahapan Verifikasi (`pages/verifikasi_pendaftar.php` & `pages/screening_berkas.php`):** Filter per program beasiswa, tahap, dan status; pratinjau dokumen gambar/PDF langsung + *lightbox zoom*; keputusan per dokumen; perpindahan tahap cepat; serta pencatatan **Audit Trail (`log_verifikasi`)** otomatis pada setiap perubahan.
- **Handover ke Penyelenggara (`pages/cetak_rekap.php` & `admin/export_rekap.php`):** Cetak berita acara rekap penerima berstatus `Diterima` dan export `.csv` berformat **UTF-8 BOM** dengan sanitasi proteksi **CSV/Formula Injection**.

---

## Struktur Folder Proyek

```text
SIMBA/
├── index.php                  # Landing page publik & program unggulan
├── admin/                     # Backend admin (CRUD beasiswa, verifikasi + log, export CSV)
├── auth/                      # Autentikasi manual & Google OAuth 2.0 (cross-OS safe)
├── config/
│   ├── koneksi.php            # Auto-detect koneksi MySQL (MAMP Mac 8889 & Laragon Win 3306/3307)
│   ├── google_oauth.php       # Konfigurasi dinamis Google OAuth redirect URI
│   └── tahap_helper.php       # Definisi 5 tahap, auto-migrasi skema defensif, helper kuota & audit log
├── pendaftar/                 # Backend pendaftaran, upload dokumen tervalidasi, & profil akademik
├── pages/                     # Seluruh halaman antarmuka (Pendaftar, Admin, Cetak Bukti & Rekap)
├── assets/                    # CSS (palet ungu #551A8B & oranye #FF7518), JS, dan logo
├── uploads/                   # Penyimpanan berkas (ktm/, transkrip/, pendukung/) + .htaccess proteksi
└── docs/                      # db_simba.sql, alur-sistem-simba.md, qa-test-cases.md, laporan-febri.md
```

---

## Panduan Instalasi Lintas OS (Windows Laragon & macOS MAMP)

1. **Clone / Letakkan proyek di web root:**
   - **Windows (Laragon):** `C:\Laragon\www\SIMBA`
   - **macOS (MAMP):** `/Applications/MAMP/htdocs/SIMBA`
2. **Import Database MySQL:**
   - Buka **phpMyAdmin**, buat database bernama `db_simba`, lalu import file `docs/db_simba.sql`.
   - *Catatan:* `config/koneksi.php` mendeteksi koneksi MAMP (`port 8889`, `root/root`) maupun Laragon (`port 3306`, `root` tanpa password) secara otomatis, dan `config/tahap_helper.php` memiliki **auto-migrasi skema defensif** jika ada kolom/tabel baru (`universitas`, `catatan_admin`, `log_verifikasi`, `is_unggulan`) yang belum sempat di-import ulang.
3. **Jalankan di Browser:**
   - Windows Laragon: `http://localhost/SIMBA`
   - macOS MAMP: `http://localhost:8888/SIMBA`

---

## Pembagian Peran Tim & Git Branch Workflow

| Anggota | Peran | Branch Git | Fokus Tanggung Jawab |
| :--- | :--- | :--- | :--- |
| **Audia Witney Crysteni Amianni** | Project Manager & Backend Developer | `backend-witney` | Database MySQL (`db_simba.sql`), koneksi lintas OS, OAuth 2.0, logika proses PHP, audit trail `log_verifikasi`, validasi sisa kuota, dan export CSV aman. |
| **Grace Josephine** | Frontend Developer & UI/UX Designer | `Frontend-(Grace)` | Antarmuka halaman publik, portal mahasiswa, formulir pendaftaran penuh, monitoring tracker, ruang kerja screening admin, halaman cetak bukti & rekap, serta responsivitas CSS. |
| **Febrianti Arini** | System Analyst & Quality Assurance | `qa-docs(Febri)` | Analisis alur sistem *end-to-end* & batasan aktor, skenario QA lintas OS (`TC-01` s/d `TC-15`), audit sintaks/broken-link/case-sensitivity, serta dokumentasi & laporan tim. |

### Dokumentasi Tambahan
- [Alur Sistem & Batasan Aktor](docs/alur-sistem-simba.md)
- [Skenario Pengujian QA (Test Cases)](docs/qa-test-cases.md)
- [Skema Database `db_simba.sql`](docs/db_simba.sql)
