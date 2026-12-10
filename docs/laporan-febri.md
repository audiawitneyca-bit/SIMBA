# Laporan Kegiatan Proyek Website SIMBA

**Nama:** Febrianti Arini  
**NIM:** 24.N1.0007  
**Peran:** System Analyst & Quality Assurance  
**GitHub:** fourleafclover605 (`branch: qa-docs(Febri)`)

---

### Rincian Kegiatan yang Sudah Dikerjakan

**1. Dokumentasi Ekosistem 3 Aktor & Model Pendapatan Provider (`docs/alur-sistem-simba.md` & `README.md`)**
* Memperbarui arsitektur sistem SIMBA menjadi **Ekosistem 3 Aktor Login** (**Mahasiswa / Pendaftar**, **Provider Beasiswa / Instansi**, dan **Admin SIMBA**) lengkap dengan alur verifikasi legalitas anti-SCAM, Custom Tahapan Builder, dan mode pantau *read-only* Admin.
* Mendokumentasikan **Model Bisnis & Monetisasi Resmi Portal Provider** (hanya tampil setelah daftar & login sebagai Provider) dengan aturan tegas **1 Instansi = 1 Program Beasiswa** dan harga maksimal **Rp 200.000/batch**:
  * **Model #4 (Sewa Infrastruktur Sistem per Batch):** **Paket Reguler Batch — Rp 100.000/batch** (1 program aktif per instansi + custom tahapan, upload berkas, screening, audit trail, bukti lolos PDF, export CSV).
  * **Model #2 (Slot Beasiswa Unggulan):** **Paket Unggulan Batch All-In — Rp 200.000/batch** (atau upgrade **+Rp 100.000** dari Reguler) untuk mengaktifkan sorotan `is_unggulan = 1` + pita *"Paling Banyak Diminati"* di posisi teratas beranda.
  * Menjelaskan alur aktivasi berbasis **MOU/administrasi di luar sistem** yang dikonfirmasi Admin SIMBA pada **`Review Beasiswa -> Tab Konfirmasi Paket Provider`** (`admin/proses_paket_admin.php`).

**2. Sinkronisasi Skema SQL Final & Audit QA Pasca Integrasi PR #21 & #22 (`docs/db_simba.sql` & `docs/qa-test-cases.md`)**
* Menyinkronkan seluruh 7 tabel final di `docs/db_simba.sql` (`beasiswa`, `beasiswa_tahap`, `log_verifikasi`, `pendaftaran`, `provider_paket_orders`, `provider_profiles`, dan `users` 3 peran + seed akun demo Provider `goindonesia@gmail.com`) dengan logika auto-migrasi di `config/tahap_helper.php` menggunakan collation `utf8mb4_unicode_ci` yang kompatibel di MAMP macOS & Laragon Windows.
* Menjalankan audit otomatis pasca integrasi PR #21 (Grace: `pages/paket_provider.php` & Tab `?tab=paket`) dan PR #22 (Witney: Anti-SCAM Gate `admin/proses_verifikasi_provider.php`): **39/39 file PHP** lulus `php -l`, **0 broken link / case-sensitivity mismatch**, dan **0 merge conflict marker**.
* Memverifikasi penuh seluruh skenario QA **`TC-01` s/d `TC-20`** termasuk akses `pages/paket_provider.php` (`TC-16`), pengajuan paket Rp 100.000 / Rp 200.000 / Upgrade +Rp 100.000 (`TC-17`), konfirmasi Admin & otomatisasi `is_unggulan = 1` (`TC-18`), aturan bisnis 1 Instansi = 1 Program Beasiswa (`TC-19`), serta Anti-SCAM Gate Verifikasi Instansi (`TC-20`).
