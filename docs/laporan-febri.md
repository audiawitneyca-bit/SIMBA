# Laporan Kegiatan Proyek Website SIMBA

**Nama:** Febrianti Arini  
**NIM:** 24.N1.0007  
**Peran:** System Analyst & Quality Assurance  
**GitHub:** fourleafclover605 (`branch: qa-docs(Febri)`)

---

### Rincian Kegiatan yang Sudah Dikerjakan

**1. Perancangan Konsep Bisnis, Batasan Aktor & Alur End-to-End**
* Merumuskan posisi sistem **SIMBA** sebagai **Penyalur & Pengelola Beasiswa Terpusat (Satu Pintu)** dengan pembagian peran yang tegas antara **Admin SIMBA**, **Pendaftar (Mahasiswa)**, dan pihak eksternal **Instansi Penyelenggara / Mitra** (tanpa akun login).
* Memperbarui dokumentasi lengkap alur *end-to-end* mulai dari inisiasi program, publikasi, pendaftaran penuh + upload berkas, screening bertahap 5 fase, revisi mandiri, **Cetak Bukti Lolos Seleksi**, hingga **Cetak/Export CSV Rekap Penerima** untuk *handover* ke Instansi Penyelenggara pada file `docs/alur-sistem-simba.md`.

**2. Quality Assurance (QA) & Verifikasi Lintas OS (MAMP macOS & Laragon Windows)**
* Menyusun dan memverifikasi **12 skenario pengujian (`TC-01` s/d `TC-12`)** pada `docs/qa-test-cases.md` mencakup autentikasi manual & Google OAuth, filter katalog, validasi upload berkas, screening admin, alur revisi, proteksi keamanan akses `cetak_bukti.php`, serta export CSV `admin/export_rekap.php`.
* Melakukan audit otomatis terhadap seluruh repositori: **26/26 file PHP** lulus `php -l` tanpa syntax error, **0 broken link / case-sensitivity mismatch** (aman untuk macOS/Linux), **0 tanda merge conflict**, serta sintaks CSS `dashboard.css` seimbang (381/381).

**3. Sinkronisasi Git Workflow & Laporan Tim**
* Mengawal sinkronisasi branch sesuai peran (`backend-witney` → `Frontend-(Grace)` → `qa-docs(Febri)` → `main`) tanpa merusak histori commit.
* Memperbarui catatan kontribusi tim pada `Laporan-Febri.txt`, `Laporan-Grace.txt`, dan `Laporan-Witney.txt`.
