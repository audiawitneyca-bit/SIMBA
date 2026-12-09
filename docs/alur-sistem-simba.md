# Alur Sistem, Batasan Aktor & Arsitektur End-to-End — SIMBA

**Proyek:** SIMBA (Sistem Informasi Manajemen Beasiswa)  
**Disusun oleh:** Febrianti Arini (24.N1.0007) — System Analyst & Quality Assurance  
**Posisi Sistem:** Penyalur & Pengelola Beasiswa Terpusat (Satu Pintu)

---

## 1. Konsep Bisnis & Batasan Aktor (Scope)

**SIMBA** berperan sebagai **portal penyalur dan pengelola beasiswa terpusat** yang menghimpun berbagai program beasiswa dari beragam instansi mitra/penyelenggara dan mengelolanya dalam satu pintu seleksi administrasi yang transparan.

| Pihak | Status Login | Peran & Tanggung Jawab |
| :--- | :--- | :--- |
| **1. Admin (Tim SIMBA — Penyalur & Verifikator)** | **Aktor Login** (`role = admin`) | Menginput, mengedit, menutup, menghapus, dan menandai program beasiswa unggulan (termasuk instansi penyelenggara, kuota, dan deadline); melakukan screening dokumen unggahan pendaftar (KTM, Transkrip, Dokumen Pendukung); memperbarui tahapan verifikasi (`Screening` → `Verifikasi Akademik` → `Seleksi Akhir` → `Pengumuman`); menetapkan keputusan (`Menunggu`, `Revisi`, `Diterima`, `Ditolak`) beserta **Catatan/Instruksi Lanjutan**; serta mencetak/mengekspor **Rekap Penerima (`Diterima`)** untuk diserahkan (*handover*) ke Instansi Penyelenggara. |
| **2. Pendaftar (Mahasiswa)** | **Aktor Login** (`role = pendaftar`) | Melihat program di beranda, melakukan registrasi/login (manual atau Google OAuth 2.0), melengkapi profil akademik (NIM, Universitas, Jenjang, Jurusan, Semester, IPK, No. HP), mengisi formulir pendaftaran penuh (`daftar_beasiswa.php`) dan mengunggah berkas syarat, memantau progres tahapan & catatan admin secara real-time di `monitoring_status.php`, mengirim perbaikan berkas jika berstatus `Revisi`, serta mencetak **Bukti Lolos Seleksi** (`cetak_bukti.php`) apabila status `Diterima`. |
| **3. Instansi Penyelenggara / Mitra** | **Pihak Eksternal (BUKAN Aktor Login)** | Tidak memiliki akun login di sistem SIMBA. Penyerahan informasi program dan kerja sama dilakukan di luar sistem kepada Admin SIMBA. Sistem SIMBA berakhir pada tahap **Handover**: Admin menyerahkan Rekap Penerima resmi (PDF/CSV), sedangkan Pendaftar membawa **Bukti Lolos Seleksi** dari SIMBA untuk proses daftar ulang dan pencairan dana di Instansi Penyelenggara. |

---

## 2. Flowchart Alur End-to-End Sistem SIMBA

```mermaid
flowchart TD
    EXT1["Instansi Penyelenggara (Eksternal)<br/>Menyerahkan Info Program ke Admin SIMBA"] --> A1
    A1["Admin Login<br/>(pages/login.php)"] --> A2["Input & Publikasi Program Beasiswa<br/>(pages/kelola_beasiswa.php)"]
    A2 --> B1["Program Tampil di Beranda & Katalog<br/>(index.php & dashboard_pendaftar.php)"]

    B1 --> U1["Pendaftar Registrasi / Login<br/>(Manual / Google OAuth)"]
    U1 --> U2["Lengkapi Profil Akademik<br/>(NIM, Universitas, Jenjang, Jurusan, Semester, IPK)"]
    U2 --> U3["Eksplorasi & Filter Beasiswa<br/>(Jenjang, Jurusan, Kuota, Pencarian)"]
    U3 --> U4["Isi Formulir Penuh & Upload Berkas<br/>(pages/daftar_beasiswa.php: Validasi Kuota & File)"]
    U4 --> U5["Masuk Tahap: Screening Berkas<br/>(pages/monitoring_status.php)"]

    U5 --> V1["Admin Screening Dokumen & Tahapan<br/>(Catat Audit Trail otomatis ke log_verifikasi)"]
    V1 --> V2{"Keputusan Verifikasi Admin"}

    V2 -- "Perlu Revisi + Catatan" --> R1["Notifikasi Revisi di Dasbor Pendaftar"]
    R1 --> R2["Pendaftar Unggah Ulang Perbaikan<br/>(daftar_beasiswa.php?revisi=ID)"]
    R2 --> V1

    V2 -- "Lanjut Tahap" --> V3["Verifikasi Akademik -> Seleksi Akhir"]
    V3 --> V2

    V2 -- "Ditolak + Alasan" --> T1["Pengumuman: Ditolak + Catatan Admin<br/>(monitoring_status.php)"]
    T1 --> END1(["Selesai"])

    V2 -- "Diterima + Instruksi Lanjutan" --> L1["Pengumuman: Diterima + Catatan/Instruksi<br/>(dashboard_pendaftar.php & monitoring_status.php)"]
    L1 --> L2["Pendaftar Cetak Bukti Lolos Seleksi<br/>(pages/cetak_bukti.php -> PDF)"]
    L1 --> H1["Admin Cetak / Export CSV Rekap Penerima<br/>(pages/cetak_rekap.php & admin/export_rekap.php)"]

    L2 --> EXT2["HANDOVER KE INSTANSI PENYELENGGARA (Eksternal)<br/>Admin serahkan Rekap Penerima & Mahasiswa bawa Bukti Lolos<br/>untuk Daftar Ulang / Pencairan Dana"]
    H1 --> EXT2
    EXT2 --> END2(["Selesai"])
```

---

## 3. Tahapan Verifikasi & Screening Berkas

Setiap pengajuan pendaftaran dipantau melalui **5 tahapan terstruktur** (`config/tahap_helper.php`):

1. **Tahap 1 — Pendaftaran:** Pengajuan dan berkas syarat berhasil diterima sistem.
2. **Tahap 2 — Screening Berkas:** Admin memeriksa keabsahan dokumen **KTM**, **Transkrip Nilai**, dan **Dokumen Pendukung** (jika ada) secara langsung melalui pratinjau gambar/PDF di `pages/screening_berkas.php`.
3. **Tahap 3 — Verifikasi Akademik:** Validasi IPK, universitas, jenjang, jurusan, semester, serta motivasi/esai pendaftar.
4. **Tahap 4 — Seleksi Akhir:** Pemeringkatan dan penentuan penerima sesuai kuota program beasiswa.
5. **Tahap 5 — Pengumuman:** Keputusan final ditetapkan (`Diterima` / `Ditolak`) disertai **Catatan/Instruksi Admin**.

---

## 4. Peta Modul, Hak Akses & Proteksi Keamanan

| Modul / File | Aktor Diizinkan | Fungsi & Proteksi Utama |
| :--- | :--- | :--- |
| `index.php` | Publik / Semua | Landing page katalog program beasiswa aktif & unggulan (`is_unggulan`). |
| `auth/proses_login.php`, `auth/google_callback.php` | Publik | Login manual (`password_verify`) & Google OAuth 2.0 (aman di macOS MAMP & Windows Laragon). |
| `pages/dashboard_pendaftar.php` | `pendaftar` | Ringkasan profil akademik, katalog & filter beasiswa, riwayat lamaran, catatan admin, dan tombol **Cetak Bukti Lolos** (`Diterima`). |
| `pages/daftar_beasiswa.php`, `pendaftar/proses_daftar.php` | `pendaftar` | Halaman penuh formulir pendaftaran & revisi berkas, pre-fill profil, validasi file (`PDF/JPG/PNG`, maks `2 MB`), validasi batas sisa kuota (`simba_get_sisa_kuota()`), proteksi *anti double-apply* & *anti double-submit*. |
| `pages/monitoring_status.php` | `pendaftar` | Tracker visual 5 tahap seleksi, status screening per dokumen, catatan admin, tombol revisi/cetak bukti lolos. |
| `pages/cetak_bukti.php` | `pendaftar` (Pemilik + `Diterima`) | Surat/tiket resmi **Bukti Lolos Seleksi** print-friendly; divalidasi di backend (`id_user` + `status = 'diterima'`). |
| `pages/dashboard_admin.php`, `pages/kelola_beasiswa.php` | `admin` | Ringkasan 5 metrik utama & CRUD program beasiswa (termasuk `penyelenggara`, `deadline`, `status`, `is_unggulan`). |
| `pages/verifikasi_pendaftar.php`, `pages/screening_berkas.php`, `admin/proses_verifikasi.php` | `admin` | Filter pelamar (program, tahap, status, pencarian), pratinjau dokumen inline + lightbox zoom, kontrol tahapan, catatan/instruksi admin, serta pencatatan **Audit Trail otomatis (`log_verifikasi`)** setiap perubahan. |
| `pages/cetak_rekap.php`, `admin/export_rekap.php` | `admin` | Rekap cetak PDF & unduh CSV (UTF-8 BOM + sanitasi anti *CSV/Formula Injection*) khusus pendaftar berstatus `Diterima` dengan filter per program untuk *handover* ke Instansi Penyelenggara. |
| `uploads/.htaccess` | Server | Memblokir eksekusi skrip (`.php`, `.sh`, `.exe`, dll.) dan menonaktifkan directory listing di folder `uploads/`. |
