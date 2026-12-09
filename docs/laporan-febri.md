# Laporan Kegiatan Proyek Website SIMBA

**Nama:** Febrianti Arini  
**NIM:** 24.N1.0007  
**Peran:** System Analyst & Quality Assurance  
**GitHub:** fourleafclover605 (`branch: qa-docs(Febri)`)

---

### Rincian Kegiatan yang Sudah Dikerjakan

**1. Perancangan Konsep Bisnis, Batasan Aktor & Dokumentasi Proyek (`README.md` & `docs/alur-sistem-simba.md`)**
* Merumuskan posisi sistem **SIMBA** sebagai **Penyalur & Pengelola Beasiswa Terpusat (Satu Pintu)** dengan batasan tegas 3 pihak (**Admin SIMBA**, **Pendaftar Mahasiswa**, dan pihak eksternal **Instansi Penyelenggara / Mitra** tanpa akun login).
* Menyusun dokumentasi lengkap di `README.md` (ringkasan fitur per aktor, arsitektur folder, panduan instalasi lintas OS **MAMP macOS** & **Laragon Windows**, serta pembagian peran tim).
* Memperbarui `docs/alur-sistem-simba.md` mencakup formulir pendaftaran penuh, validasi batas kuota, screening 5 tahap + pencatatan otomatis **Audit Trail (`log_verifikasi`)**, cetak **Bukti Lolos Seleksi**, dan **Rekap/Export CSV** berproteksi *CSV Injection*.

**2. Quality Assurance (QA) Backend Witney & Audit Temuan UI untuk Grace (`docs/qa-test-cases.md`)**
* Memverifikasi integrasi terbaru dari PR #15 Witney (`7c60fca`): tabel & helper `log_verifikasi`, validasi sisa kuota (`simba_get_sisa_kuota`), dan sanitasi CSV (`simba_sanitize_csv_cell`).
* Menjalankan audit otomatis: **26/26 file PHP** lulus `php -l`, **0 broken link / case-sensitivity mismatch**, **0 merge conflict markers**, dan 100% assertion helper lulus.
* Mendokumentasikan **`TC-01` s/d `TC-15`** di `docs/qa-test-cases.md`, termasuk 7 temuan bug layout/tumpang tindih CSS (`TC-12` & `TC-15`) sebagai acuan perbaikan tim Frontend (`Frontend-(Grace)`).

**3. Rencana QA Final**
* Melakukan verifikasi final (`TC-15`) setelah Grace menyelesaikan perbaikan layout responsif dan integrasi tampilan timeline `log_verifikasi` + sisa kuota pada branch `Frontend-(Grace)`.
