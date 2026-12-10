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

**2. Quality Assurance (QA) & Audit Repositori (`docs/qa-test-cases.md`)**
* Menjalankan audit otomatis pasca integrasi PR #17–#20 (`main` commit `e5e5a3e`): **37/37 file PHP** lulus `php -l` tanpa error, **0 broken link / case-sensitivity mismatch** (aman di macOS & Windows), dan **0 merge conflict marker**.
* Menyusun dan memverifikasi skenario QA **`TC-01` s/d `TC-19`**, termasuk penambahan khusus untuk modul monetisasi & aturan bisnis Provider:
  * **`TC-16`:** Proteksi akses `pages/paket_provider.php` (hanya setelah login Provider).
  * **`TC-17`:** Pengajuan Paket Reguler (Rp 100.000) / Paket Unggulan (Rp 200.000) / Upgrade (+Rp 100.000) & validasi anti duplikasi order.
  * **`TC-18`:** Aktivasi paket oleh Admin SIMBA di Tab Konfirmasi Paket Provider & otomatisasi `is_unggulan = 1`.
  * **`TC-19`:** Validasi aturan bisnis **1 Instansi = 1 Program Beasiswa** (`simba_count_provider_active_beasiswa()`).
* Mencatat temuan QA secara transparan bahwa seluruh backend paket (`469ee68`) sudah lulus verifikasi di `main`, sedangkan file UI `pages/paket_provider.php` & Tab `?tab=paket` pada `pages/review_beasiswa_admin.php` menunggu merge PR Frontend Grace berikutnya.
