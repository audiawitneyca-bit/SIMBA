# Alur Sistem, Ekosistem 3 Aktor & Model Pendapatan Provider — SIMBA

**Proyek:** SIMBA (Sistem Informasi Manajemen Beasiswa)  
**Disusun oleh:** Febrianti Arini (24.N1.0007) — System Analyst & Quality Assurance  
**Arsitektur:** Ekosistem Portal Beasiswa 3 Aktor (Mahasiswa, Provider Beasiswa, & Admin SIMBA)

---

## 1. Ekosistem 3 Aktor & Batasan Hak Akses

SIMBA beroperasi sebagai **platform infrastruktur seleksi beasiswa terpusat** dengan pembagian peran tegas untuk **3 aktor login**:

| Aktor | Role Login | Peran & Tanggung Jawab |
| :--- | :--- | :--- |
| **1. Pendaftar (Mahasiswa)** | `pendaftar` | Registrasi/login (manual atau Google OAuth 2.0), melengkapi profil akademik (`NIM`, `Universitas`, `Jenjang`, `Jurusan`, `Semester`, `IPK`, `No. HP`), eksplorasi & filter program beasiswa yang sudah disetujui tayang, mengisi formulir pendaftaran penuh (`pages/daftar_beasiswa.php`) + unggah berkas (KTM, Transkrip, Dokumen Pendukung), memantau progres tahapan custom & Audit Trail (`pages/monitoring_status.php`), memperbaiki berkas saat `Revisi`, serta mencetak **Bukti Lolos Seleksi** (`pages/cetak_bukti.php`) apabila berstatus `Diterima`. |
| **2. Provider Beasiswa (Instansi Penyelenggara)** | `provider` | Mendaftar & login sebagai Provider (tersedia akun demo `goindonesia@gmail.com`), melengkapi **Profil & Legalitas Anti-SCAM** (`pages/profil_provider.php`), memilih & mengajukan **Paket Layanan Provider** (`pages/paket_provider.php`, hanya tampil setelah login Provider), mengajukan **maksimal 1 Program Beasiswa aktif per instansi** lengkap dengan **Custom Tahapan Seleksi** (`pages/kelola_beasiswa_provider.php`), melakukan **Screening Berkas & Keputusan Seleksi** pelamar programnya sendiri (`pages/seleksi_pendaftar_provider.php` & `pages/screening_berkas.php`), serta mencetak/mengekspor **Rekap Penerima (PDF/CSV)** khusus program miliknya. |
| **3. Admin SIMBA (Pengelola & Kurator Platform)** | `admin` | Memantau statistik ekosistem 3 aktor (`pages/dashboard_admin.php`), melakukan **Kurasi Legalitas & Review Pengajuan Beasiswa Provider** (`pages/review_beasiswa_admin.php` → `admin/proses_review_beasiswa.php`), melakukan **Konfirmasi Aktivasi Paket Provider** pada tab `Review Beasiswa -> Tab Konfirmasi Paket Provider` (`admin/proses_paket_admin.php`), mengelola katalog program & memantau progres seleksi pendaftar secara *read-only* (`pages/verifikasi_pendaftar.php`), serta mencetak/export rekap penerima lintas program. |

---

## 2. Model Bisnis & Monetisasi Resmi Portal Provider

Untuk menjaga kualitas layanan sekaligus tetap terjangkau bagi kampus, yayasan, komunitas, maupun instansi mitra, SIMBA menerapkan **aturan bisnis 1 Instansi = 1 Program Beasiswa Aktif** dengan batas harga maksimal **Rp 200.000/batch**. Menu dan informasi harga paket **hanya tampil di dalam Portal Provider setelah instansi mendaftar dan login sebagai `provider`** (tidak ditampilkan kepada mahasiswa/publik).

### Rincian Paket Layanan (Katalog `simba_get_paket_catalog()`)

| Model Pendapatan | Nama Paket (`kode_paket`) | Harga | Cakupan Fitur Utama |
| :--- | :--- | :--- | :--- |
| **Model #4 — Sewa Infrastruktur Sistem per Batch** | **Paket Reguler Batch** (`reguler`) | **Rp 100.000** / batch | • Maksimal **1 Program Beasiswa aktif** per instansi.<br>• Custom rangkaian tahapan seleksi mandiri (`beasiswa_tahap`).<br>• Formulir pendaftaran penuh & upload KTM, Transkrip, Dokumen Pendukung.<br>• Dashboard Screening Berkas, Catatan Revisi, & Audit Trail otomatis (`log_verifikasi`).<br>• Cetak Bukti Lolos PDF mahasiswa & Export Rekap Penerima CSV (proteksi CSV Injection).<br>• Penayangan program di daftar reguler portal SIMBA. |
| **Model #2 — Slot Beasiswa Unggulan (All-In)** | **Paket Unggulan Batch (All-In)** (`unggulan`) | **Rp 200.000** / batch | • Seluruh fitur **Paket Reguler Batch** (1 Instansi = 1 Program Beasiswa).<br>• Aktivasi otomatis sorotan **`is_unggulan = 1`** pada program milik instansi.<br>• Posisi teratas di beranda SIMBA dengan kartu sorotan khusus & pita **"Paling Banyak Diminati"**.<br>• Prioritas review legalitas & program oleh Admin SIMBA. |
| **Opsi Upgrade (Model #4 → Model #2)** | **Upgrade Slot Beasiswa Unggulan** (`upgrade_unggulan`) | **+Rp 100.000** *(total tetap Rp 200.000)* | • Khusus Provider yang sudah berstatus `paket_aktif = 'reguler'`.<br>• Mengaktifkan `is_unggulan = 1` dan pita **"Paling Banyak Diminati"** pada program beasiswa milik instansi cukup dengan membayar selisih Rp 100.000. |

### Alur Aktivasi Paket Berbasis MOU / Administrasi & Anti-SCAM Gate
1. **Verifikasi Legalitas Instansi (Anti-SCAM Gate):** Sebelum dapat mengajukan Paket Layanan maupun Program Beasiswa, instansi wajib melengkapi **Profil & Dokumen Legalitas** (`pages/profil_provider.php`) lalu di-ACC oleh Admin SIMBA di `Review Beasiswa -> Tab Verifikasi Instansi` (`admin/proses_verifikasi_provider.php`) hingga `provider_profiles.status_verifikasi = 'terverifikasi'`.
2. **Pengajuan di Portal Provider:** Instansi yang sudah terverifikasi membuka `pages/paket_provider.php` → memilih **Paket Reguler Batch (Rp 100.000)**, **Paket Unggulan Batch All-In (Rp 200.000)**, atau **Upgrade Slot Unggulan (+Rp 100.000)** disertai catatan opsional → dikirim ke `provider/proses_paket_provider.php`.
3. **Pencatatan Order:** Sistem menyimpan pengajuan ke tabel `provider_paket_orders` dengan `status_order = 'menunggu_konfirmasi'` (mencegah duplikasi order pending dan memvalidasi transisi paket).
4. **MOU & Administrasi di Luar Sistem:** Provider menyelesaikan penandatanganan MOU / konfirmasi administrasi pembayaran bersama Tim SIMBA di luar sistem (tanpa payment gateway rumit agar alur jelas dan mudah diaudit).
5. **Konfirmasi oleh Admin SIMBA:** Admin login → membuka **`Review Beasiswa -> Tab Konfirmasi Paket Provider`** (`pages/review_beasiswa_admin.php?tab=paket`) → meninjau pengajuan paket dan klik **Aktifkan** (atau **Tolak** dengan catatan) melalui `admin/proses_paket_admin.php`.
6. **Sinkronisasi Atomik (Database Transaction):** Saat Admin mengaktifkan paket:
   - `provider_paket_orders.status_order` berubah menjadi `'aktif'` beserta `id_admin_verifikator` dan `catatan_admin`.
   - `provider_profiles.paket_aktif` diperbarui (`'reguler'` atau `'unggulan'`) beserta stempel waktu `paket_aktif_sejak`.
   - Khusus **Paket Unggulan** atau **Upgrade Unggulan**, sistem **otomatis menyalakan `beasiswa.is_unggulan = 1`** pada program beasiswa milik instansi tersebut (dan saat program baru diajukan kemudian, `is_unggulan` juga otomatis bernilai `1`).

---

## 3. Flowchart Alur End-to-End Ekosistem 3 Aktor & Paket Provider

```mermaid
flowchart TD
    P0["Provider Registrasi & Login<br/>(pages/register.php -> role: provider)"] --> P1["Lengkapi Profil & Legalitas Anti-SCAM<br/>(pages/profil_provider.php)"]
    P1 --> PK1["Pilih Paket Layanan di Portal Provider<br/>(pages/paket_provider.php)<br/>Reguler Rp 100.000 / Unggulan Rp 200.000"]
    PK1 --> PK2["Order Tercatat: menunggu_konfirmasi<br/>(provider_paket_orders)"]
    PK2 --> MOU["Konfirmasi MOU & Administrasi<br/>di Luar Sistem dengan Tim SIMBA"]
    MOU --> ADM_PK["Admin SIMBA Konfirmasi di<br/>Review Beasiswa -> Tab Konfirmasi Paket Provider<br/>(admin/proses_paket_admin.php)"]
    ADM_PK -- "Aktifkan Paket" --> PK_OK["provider_profiles.paket_aktif = reguler / unggulan<br/>(Jika Unggulan: otomatis is_unggulan = 1)"]

    P1 --> B1["Provider Ajukan Program + Custom Tahapan<br/>(pages/kelola_beasiswa_provider.php)<br/>Aturan: 1 Instansi = 1 Program Beasiswa"]
    PK_OK -.-> B1
    B1 --> ADM_RV["Admin SIMBA Review Legalitas & Program<br/>(pages/review_beasiswa_admin.php)"]
    ADM_RV -- "Disetujui" --> PUB["Program Tayang di Beranda & Katalog<br/>(index.php & dashboard_pendaftar.php)<br/>Unggulan tampil teratas + pita Paling Banyak Diminati"]

    PUB --> U1["Mahasiswa Login -> Daftar Halaman Penuh<br/>(pages/daftar_beasiswa.php)<br/>Validasi File, Anti Double-Apply & Sisa Kuota"]
    U1 --> S1["Provider Screening Berkas & Tahapan Custom<br/>(pages/seleksi_pendaftar_provider.php & screening_berkas.php)<br/>Otomatis Catat Audit Trail log_verifikasi"]

    S1 --> DEC{"Keputusan Seleksi Provider"}
    DEC -- "Revisi + Catatan" --> REV["Mahasiswa Unggah Ulang Perbaikan<br/>(daftar_beasiswa.php?revisi=ID)"]
    REV --> S1
    DEC -- "Ditolak + Alasan" --> TOLAK["Pengumuman Ditolak di monitoring_status.php"]
    DEC -- "Diterima + Instruksi" --> TERIMA["Pengumuman Diterima + Cetak Bukti Lolos PDF<br/>(pages/cetak_bukti.php)"]
    TERIMA --> REKAP["Provider / Admin Cetak Rekap & Export CSV<br/>(pages/cetak_rekap.php & admin/export_rekap.php)"]
```

---

## 4. Peta Modul, Hak Akses & Proteksi Keamanan

| Modul / File | Aktor Diizinkan | Fungsi & Proteksi Utama |
| :--- | :--- | :--- |
| `index.php` | Publik / Semua | Landing page katalog program `disetujui`, sorotan `is_unggulan` + pita *"Paling Banyak Diminati"*, dan rangkaian tahapan custom. |
| `auth/proses_login.php`, `auth/proses_register.php`, `auth/google_callback.php` | Publik | Autentikasi 3 peran (`pendaftar`, `provider`, `admin`) & Google OAuth 2.0 aman lintas OS (macOS MAMP & Windows Laragon). |
| `pages/dashboard_pendaftar.php`, `pages/daftar_beasiswa.php`, `pendaftar/proses_daftar.php` | `pendaftar` | Katalog, filter (Jenjang, Jurusan, Kuota, Reset Filter), sisa kuota real-time, formulir pendaftaran penuh, validasi upload `PDF/JPG/PNG` ≤ 2 MB, anti *double-apply*, & mode revisi. |
| `pages/monitoring_status.php`, `pages/cetak_bukti.php` | `pendaftar` | Progress tracker tahapan custom + timeline **Audit Trail (`log_verifikasi`)** & cetak **Bukti Lolos Seleksi** (hanya pemilik + status `diterima`). |
| `pages/dashboard_provider.php`, `pages/profil_provider.php`, `provider/proses_profil_provider.php` | `provider` | Dashboard instansi, validasi kelengkapan legalitas **Anti-SCAM** (`simba_validate_provider_anti_scam()`), & upload dokumen legalitas. |
| `pages/paket_provider.php`, `provider/proses_paket_provider.php` | `provider` | Halaman pemilihan **Paket Reguler Batch (Rp 100.000)**, **Paket Unggulan Batch All-In (Rp 200.000)**, & **Upgrade (+Rp 100.000)**; validasi status paket aktif & anti duplikasi order pending. |
| `pages/kelola_beasiswa_provider.php`, `provider/proses_beasiswa_provider.php` | `provider` | Custom Tahapan Builder (minimal 2 tahap) & penegakan aturan bisnis **1 Instansi = 1 Program Beasiswa** (`simba_count_provider_active_beasiswa()`). |
| `pages/seleksi_pendaftar_provider.php`, `pages/screening_berkas.php`, `provider/proses_seleksi_provider.php` | `provider` | Screening dokumen KTM/Transkrip/Pendukung, lightbox zoom, perpindahan tahap custom + pencatatan otomatis `log_verifikasi`, dibatasi hanya untuk pelamar program milik instansi terkait. |
| `pages/dashboard_admin.php`, `pages/review_beasiswa_admin.php`, `admin/proses_verifikasi_provider.php`, `admin/proses_review_beasiswa.php`, `admin/proses_paket_admin.php` | `admin` | **Anti-SCAM Gate Verifikasi Instansi Provider** (`?tab=instansi`), kurasi pengajuan beasiswa Provider, serta **Tab Konfirmasi Paket Provider** (`?tab=paket`, aktivasi paket berbasis MOU + otomatisasi `is_unggulan = 1`). |
| `pages/verifikasi_pendaftar.php`, `pages/cetak_rekap.php`, `admin/export_rekap.php` | `admin` & `provider` *(ter-scope)* | Pemantauan read-only seluruh pelamar (Admin), cetak berita acara rekap penerima `Diterima`, dan Export CSV UTF-8 BOM berproteksi **CSV/Formula Injection**. |
