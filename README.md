# SIMBA — Sistem Informasi Manajemen Beasiswa
> 🌱 *Menabur dengan doa, bekerja dengan sukacita, menanti tuaian berkat dari-Nya.*

**SIMBA (Sistem Informasi Manajemen Beasiswa)** adalah platform web berbasis **PHP Native + MySQL** yang membangun **ekosistem portal beasiswa 3 aktor** (**Mahasiswa / Pendaftar**, **Provider Beasiswa / Instansi Penyelenggara**, dan **Admin SIMBA**). Sistem ini mendigitalisasi seluruh siklus beasiswa—mulai dari registrasi & verifikasi legalitas instansi anti-SCAM, pemilihan paket infrastruktur Provider, pengajuan program beasiswa dengan rangkaian tahapan seleksi custom, pendaftaran mahasiswa & screening berkas, pencatatan Audit Trail otomatis, hingga cetak **Bukti Lolos Seleksi (PDF)** dan **Export Rekap Penerima (CSV)**.

---

## Ekosistem 3 Aktor SIMBA

| Aktor | Role | Tanggung Jawab Utama |
| :--- | :--- | :--- |
| **Mahasiswa (Pendaftar)** | `pendaftar` | Registrasi/login (manual & Google OAuth 2.0), melengkapi profil akademik, eksplorasi & filter beasiswa, mendaftar via halaman penuh + unggah berkas, memantau progres tahapan custom & timeline Audit Trail, memperbaiki berkas saat `Revisi`, serta mencetak **Bukti Lolos Seleksi (PDF)** saat `Diterima`. |
| **Provider Beasiswa (Instansi)** | `provider` | Registrasi/login sebagai Instansi Penyelenggara, melengkapi profil & dokumen legalitas **Anti-SCAM**, memilih paket layanan di Portal Provider, mengajukan **maksimal 1 Program Beasiswa aktif per instansi** lengkap dengan **Custom Tahapan Seleksi**, meninjau & menyeleksi pelamar programnya sendiri, serta mengekspor rekap penerima. |
| **Admin SIMBA (Kurator Platform)** | `admin` | Meninjau legalitas & mengkurasi pengajuan program beasiswa dari Provider (`pages/review_beasiswa_admin.php`), mengonfirmasi aktivasi paket layanan Provider berbasis MOU (`Tab Konfirmasi Paket Provider`), memantau progres seleksi secara *read-only*, serta mencetak/export rekap penerima lintas program. |

---

## Model Bisnis & Pendapatan Portal Provider (1 Instansi = 1 Beasiswa, Maks Rp 200.000)

Informasi paket layanan **hanya tampil di Portal Provider setelah instansi mendaftar dan login sebagai `provider`** (halaman `pages/paket_provider.php`), sehingga portal mahasiswa tetap bersih dan 100% gratis bagi pelajar. SIMBA menggabungkan **2 model pendapatan** dengan batas aturan **1 Instansi = 1 Program Beasiswa Aktif** dan tarif terjangkau maksimal **Rp 200.000/batch**:

| Model Monetisasi | Paket Layanan | Harga | Manfaat Utama |
| :--- | :--- | :--- | :--- |
| **Model #4 — Sewa Infrastruktur Sistem per Batch** | **Paket Reguler Batch** | **Rp 100.000 / batch** | 1 instansi = 1 program beasiswa aktif, lengkap dengan custom tahapan seleksi (`beasiswa_tahap`), formulir upload berkas (KTM, Transkrip, Pendukung), screening berkas & catatan revisi, Audit Trail (`log_verifikasi`), cetak Bukti Lolos PDF mahasiswa, dan export CSV rekap penerima. |
| **Model #2 — Slot Beasiswa Unggulan** | **Paket Unggulan Batch (All-In)** *(atau Upgrade +Rp 100.000 dari Reguler)* | **Rp 200.000 / batch** | Mencakup seluruh fitur Paket Reguler Batch **ditambah** aktivasi otomatis sorotan **`is_unggulan = 1`**, kartu sorotan khusus + pita **"Paling Banyak Diminati"** di posisi teratas beranda SIMBA, serta prioritas review oleh Admin SIMBA. |

**Alur Aktivasi Paket (Anti-SCAM Gate + Berbasis MOU / Administrasi):**
1. **Verifikasi Instansi oleh Admin (Anti-SCAM Gate):** Provider melengkapi profil & legalitas di `pages/profil_provider.php` → Admin SIMBA menyetujui di `Review Beasiswa -> Tab Verifikasi Instansi` (`admin/proses_verifikasi_provider.php`) hingga berstatus `terverifikasi`.
2. **Pengajuan Paket Layanan:** Provider mengajukan pilihan paket (`Reguler` Rp 100.000, `Unggulan All-In` Rp 200.000, atau `Upgrade Unggulan` +Rp 100.000) di `pages/paket_provider.php` → tercatat di `provider_paket_orders` dengan status `menunggu_konfirmasi`.
3. **Konfirmasi MOU & Aktivasi Admin:** Konfirmasi MOU/administrasi dilakukan di luar sistem dengan Tim SIMBA, lalu Admin SIMBA mengaktifkan paket di panel **`Review Beasiswa -> Tab Konfirmasi Paket Provider`** (`pages/review_beasiswa_admin.php?tab=paket` → `admin/proses_paket_admin.php`). Khusus **Paket Unggulan / Upgrade**, sistem otomatis mengaktifkan `is_unggulan = 1` pada program milik Provider tersebut.

**Alur Aktivasi Paket (Anti-SCAM Gate + Berbasis MOU / Administrasi):**
1. **Verifikasi Instansi oleh Admin (Anti-SCAM Gate):** Provider melengkapi profil & legalitas di `pages/profil_provider.php` → Admin SIMBA menyetujui di `Review Beasiswa -> Tab Verifikasi Instansi` (`admin/proses_verifikasi_provider.php`) hingga berstatus `terverifikasi`.
2. **Pengajuan Paket Layanan:** Provider mengajukan pilihan paket (`Reguler` Rp 100.000, `Unggulan All-In` Rp 200.000, atau `Upgrade Unggulan` +Rp 100.000) di `pages/paket_provider.php` → tercatat di `provider_paket_orders` dengan status `menunggu_konfirmasi`.
3. **Konfirmasi MOU & Aktivasi Admin:** Konfirmasi MOU/administrasi dilakukan di luar sistem dengan Tim SIMBA, lalu Admin SIMBA mengaktifkan paket di panel **`Review Beasiswa -> Tab Konfirmasi Paket Provider`** (`pages/review_beasiswa_admin.php?tab=paket` → `admin/proses_paket_admin.php`). Khusus **Paket Unggulan / Upgrade**, sistem otomatis mengaktifkan `is_unggulan = 1` pada program milik Provider tersebut.

---

## Fitur Utama per Modul

### Portal Mahasiswa (`pendaftar`)
- **Autentikasi Ganda:** Registrasi/login manual (`password_hash` / `password_verify`) dan **Google OAuth 2.0** (kompatibel macOS MAMP & Windows Laragon).
- **Katalog & Filter Aktif:** Filter Jenjang, Jurusan, Kuota, tombol **Reset Filter**, indikator **Sisa Kuota Real-Time** (`Kuota Penuh` otomatis menonaktifkan tombol daftar), dan sisa hari *deadline*.
- **Halaman Penuh Formulir Pendaftaran (`pages/daftar_beasiswa.php`):** Pre-fill otomatis profil akademik (`NIM`, `Universitas`, `Jenjang`, `Jurusan`, `Semester`, `IPK`, `No. HP`), dropzone upload `KTM`, `Transkrip`, & `Dokumen Pendukung` (`PDF/JPG/PNG` ≤ 2 MB), validasi batas kuota penuh, anti *double-apply*, serta mode revisi (`?revisi=ID`).
- **Monitoring Progres & Audit Trail (`pages/monitoring_status.php`):** Stepper tahapan custom provider, status screening per dokumen, catatan admin/provider, dan **Timeline Riwayat Perubahan Status (`log_verifikasi`)**.
- **Cetak Bukti Lolos Seleksi (`pages/cetak_bukti.php`):** Surat resmi *print-friendly* (Save as PDF) khusus pemilik akun berstatus `Diterima`.

### Portal Provider Beasiswa (`provider`)
- **Profil & Legalitas Anti-SCAM (`pages/profil_provider.php`):** Wajib melengkapi identitas resmi instansi, PIC, dan dokumen legalitas sebelum diizinkan mengajukan program beasiswa.
- **Paket Layanan & Upgrade (`pages/paket_provider.php` & `provider/proses_paket_provider.php`):** Pengajuan Paket Reguler (Rp 100.000), Paket Unggulan All-In (Rp 200.000), atau Upgrade (+Rp 100.000).
- **Pengajuan Program & Custom Tahapan (`pages/kelola_beasiswa_provider.php`):** Penegakan aturan **1 Instansi = 1 Program Beasiswa**, penyusunan minimal 2 tahapan seleksi custom + jadwal & *live preview*.
- **Screening Berkas & Seleksi Pelamar (`pages/seleksi_pendaftar_provider.php` & `pages/screening_berkas.php`):** Pratinjau gambar/PDF langsung + *lightbox zoom*, keputusan per dokumen & tahap, pencatatan Audit Trail otomatis, serta Export CSV / Cetak Rekap ter-scope milik instansi.

### Panel Admin SIMBA (`admin`)
- **Verifikasi Instansi Anti-SCAM, Kurasi Beasiswa & Konfirmasi Paket (`pages/review_beasiswa_admin.php`):** Menyetujui/menolak legalitas akun Provider (`admin/proses_verifikasi_provider.php`), mengkurasi pengajuan program beasiswa Provider (`admin/proses_review_beasiswa.php`), serta mengonfirmasi aktivasi paket layanan Provider (`Tab Konfirmasi Paket Provider` → `admin/proses_paket_admin.php`).
- **Pemantauan & Handover (`pages/verifikasi_pendaftar.php`, `pages/cetak_rekap.php`, `admin/export_rekap.php`):** Pantau seluruh pelamar (mode *read-only* agar wewenang seleksi tetap di Provider), cetak rekap berita acara, dan Export CSV UTF-8 BOM berproteksi **CSV/Formula Injection**.

---

## Fitur Utama per Modul

### Portal Mahasiswa (`pendaftar`)
- **Autentikasi Ganda:** Registrasi/login manual (`password_hash` / `password_verify`) dan **Google OAuth 2.0** (kompatibel macOS MAMP & Windows Laragon).
- **Katalog & Filter Aktif:** Filter Jenjang, Jurusan, Kuota, tombol **Reset Filter**, indikator **Sisa Kuota Real-Time** (`Kuota Penuh` otomatis menonaktifkan tombol daftar), dan sisa hari *deadline*.
- **Halaman Penuh Formulir Pendaftaran (`pages/daftar_beasiswa.php`):** Pre-fill otomatis profil akademik (`NIM`, `Universitas`, `Jenjang`, `Jurusan`, `Semester`, `IPK`, `No. HP`), dropzone upload `KTM`, `Transkrip`, & `Dokumen Pendukung` (`PDF/JPG/PNG` ≤ 2 MB), validasi batas kuota penuh, anti *double-apply*, serta mode revisi (`?revisi=ID`).
- **Monitoring Progres & Audit Trail (`pages/monitoring_status.php`):** Stepper tahapan custom provider, status screening per dokumen, catatan admin/provider, dan **Timeline Riwayat Perubahan Status (`log_verifikasi`)**.
- **Cetak Bukti Lolos Seleksi (`pages/cetak_bukti.php`):** Surat resmi *print-friendly* (Save as PDF) khusus pemilik akun berstatus `Diterima`.

### Portal Provider Beasiswa (`provider`)
- **Profil & Legalitas Anti-SCAM (`pages/profil_provider.php`):** Wajib melengkapi identitas resmi instansi, PIC, dan dokumen legalitas sebelum diizinkan mengajukan program beasiswa.
- **Paket Layanan & Upgrade (`pages/paket_provider.php` & `provider/proses_paket_provider.php`):** Pengajuan Paket Reguler (Rp 100.000), Paket Unggulan All-In (Rp 200.000), atau Upgrade (+Rp 100.000).
- **Pengajuan Program & Custom Tahapan (`pages/kelola_beasiswa_provider.php`):** Penegakan aturan **1 Instansi = 1 Program Beasiswa**, penyusunan minimal 2 tahapan seleksi custom + jadwal & *live preview*.
- **Screening Berkas & Seleksi Pelamar (`pages/seleksi_pendaftar_provider.php` & `pages/screening_berkas.php`):** Pratinjau gambar/PDF langsung + *lightbox zoom*, keputusan per dokumen & tahap, pencatatan Audit Trail otomatis, serta Export CSV / Cetak Rekap ter-scope milik instansi.

### Panel Admin SIMBA (`admin`)
- **Verifikasi Instansi Anti-SCAM, Kurasi Beasiswa & Konfirmasi Paket (`pages/review_beasiswa_admin.php`):** Menyetujui/menolak legalitas akun Provider (`admin/proses_verifikasi_provider.php`), mengkurasi pengajuan program beasiswa Provider (`admin/proses_review_beasiswa.php`), serta mengonfirmasi aktivasi paket layanan Provider (`Tab Konfirmasi Paket Provider` → `admin/proses_paket_admin.php`).
- **Pemantauan & Handover (`pages/verifikasi_pendaftar.php`, `pages/cetak_rekap.php`, `admin/export_rekap.php`):** Pantau seluruh pelamar (mode *read-only* agar wewenang seleksi tetap di Provider), cetak rekap berita acara, dan Export CSV UTF-8 BOM berproteksi **CSV/Formula Injection**.

---

## Struktur Folder Proyek

```text
SIMBA/
├── index.php                  # Landing page publik, sorotan unggulan, & preview tahapan custom
├── admin/                     # Backend Admin (review beasiswa, konfirmasi paket, CRUD, export CSV)
├── provider/                  # Backend Provider (profil anti-SCAM, beasiswa 1:1, paket layanan, seleksi)
├── pendaftar/                 # Backend Mahasiswa (daftar penuh, validasi kuota/upload, profil)
├── auth/                      # Autentikasi 3 aktor & Google OAuth 2.0 (cross-OS safe)
├── config/
│   ├── koneksi.php            # Auto-detect MySQL (MAMP Mac 8889 & Laragon Win 3306/3307)
│   ├── google_oauth.php       # Konfigurasi dinamis Google OAuth redirect URI
│   └── tahap_helper.php       # Auto-migrasi defensif, katalog paket, validasi anti-SCAM, kuota, & audit trail
├── pages/                     # Seluruh halaman antarmuka (Mahasiswa, Provider, Admin, Cetak Bukti & Rekap)
├── assets/                    # CSS (palet ungu #551A8B & oranye #FF7518), JS (auto-dismiss toast), & logo
├── uploads/                   # Penyimpanan berkas (ktm/, transkrip/, pendukung/, legalitas/) + .htaccess
└── docs/                      # db_simba.sql, alur-sistem-simba.md, qa-test-cases.md, laporan-febri.md
```

---

## Panduan Instalasi Lintas OS (Windows Laragon & macOS MAMP)

1. **Letakkan proyek di web root:**
   - **Windows (Laragon):** `C:\Laragon\www\SIMBA`
   - **macOS (MAMP):** `/Applications/MAMP/htdocs/SIMBA`
2. **Import Database MySQL:**
   - Buat database `db_simba` di phpMyAdmin lalu import `docs/db_simba.sql`.
   - `config/koneksi.php` otomatis mendeteksi MAMP (`port 8889`, `root/root`) dan Laragon (`port 3306`, `root` kosong).
   - `config/tahap_helper.php` menjalankan **auto-migrasi skema defensif** (`provider_profiles`, `beasiswa_tahap`, `log_verifikasi`, `provider_paket_orders`, kolom `paket_aktif`, `universitas`, `status_review`, dll.) serta auto-seed akun demo Provider (`goindonesia@gmail.com`) agar sinkron di semua laptop.
3. **Akses di Browser:**
   - Windows Laragon: `http://localhost/SIMBA`
   - macOS MAMP: `http://localhost:8888/SIMBA`

---

## Pembagian Peran Tim & Git Branch Workflow

| Anggota | Peran | Branch Git | Fokus Tanggung Jawab |
| :--- | :--- | :--- | :--- |
| **Audia Witney Crysteni Amianni** | Project Manager & Backend Developer | `backend-witney` | Database MySQL (`db_simba.sql`), auto-migrasi defensif, backend 3 aktor, validasi anti-SCAM, aturan 1 instansi = 1 beasiswa, modul Paket Layanan Provider (100k/200k), audit trail `log_verifikasi`, & export CSV aman. |
| **Grace Josephine** | Frontend Developer & UI/UX Designer | `Frontend-(Grace)` | UI/UX ekosistem 3 aktor, Portal Provider & Custom Tahapan Builder, halaman review Admin, halaman Paket Provider, timeline Audit Trail, indikator sisa kuota, halaman cetak Bukti Lolos & Rekap, serta responsivitas CSS. |
| **Febrianti Arini** | System Analyst & Quality Assurance | `qa-docs(Febri)` | Arsitektur alur sistem & model pendapatan Provider, skenario pengujian QA (`TC-01` s/d `TC-19`), audit sintaks/broken-link/case-sensitivity lintas OS, serta dokumentasi & laporan tim. |

### Dokumentasi Teknis
- [Alur Sistem, 3 Aktor & Model Pendapatan Provider](docs/alur-sistem-simba.md)
- [Skenario Pengujian QA (Test Cases)](docs/qa-test-cases.md)
- [Skema Database `db_simba.sql`](docs/db_simba.sql)
