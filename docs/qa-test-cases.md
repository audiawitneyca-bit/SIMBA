# Skenario Pengujian Sistem (QA Test Cases) — SIMBA

**QA Tester:** Febrianti Arini (24.N1.0007) — System Analyst & Quality Assurance  
**Lingkungan Target:** Lintas OS — **Windows (Laragon PHP 8.1 / MySQL port 3306)** & **macOS (MAMP PHP / MySQL port 8889)**  
**Database:** `db_simba` (mendukung auto-migrasi kolom defensif via `config/tahap_helper.php`)

---

## 1. Hasil Audit Teknis Otomatis (Static & Structural QA)

| Aspek Pemeriksaan | Metode | Hasil |
| :--- | :--- | :--- |
| **Sintaks PHP (`php -l`)** | Pengecekan seluruh 26 file `.php` di repositori | **Lulus (26/26 file, 0 syntax error)** |
| **Merge Conflict Markers** | Pemindaian `<<<<<<<`, `=======`, `>>>>>>>` di seluruh file | **Lulus (0 conflict marker)** |
| **Broken Link & Case-Sensitivity Path** | Audit `require_once`, `href`, `action`, `src` terhadap nama file aktual di disk (sensitif huruf besar/kecil untuk macOS/Linux) | **Lulus (0 broken/mismatch pada 26 file PHP)** |
| **Keseimbangan Sintaks CSS** | Pemeriksaan pasangan kurung kurawal pada `assets/css/dashboard.css` | **Lulus (381/381 seimbang)** |
| **Unit Assertion Helper Tahapan** | Pengujian `simba_get_tahap_list()`, `simba_normalize_tahap()`, `simba_format_no_registrasi()` | **Lulus (100% assertion pass)** |
| **Kompatibilitas Lintas OS (`koneksi.php` & `tahap_helper.php`)** | Review multi-profil MAMP/Laragon, fallback `mysqli_report(MYSQLI_REPORT_OFF)`, dan auto-migrasi kolom | **Lulus (aman tanpa fatal error sebelum re-import SQL)** |

---

## 2. Daftar Skenario Pengujian End-to-End (Fungsional & Keamanan)

| ID Test | Modul | Skenario Pengujian | Langkah Pengujian | Hasil yang Diharapkan | Status | Catatan |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-01** | Autentikasi | Registrasi & login pendaftar manual | Buka `pages/register.php` → isi Nama, NIM, Email, Password (≥ 6 karakter) → Daftar → Login di `pages/login.php` | Akun tersimpan dengan hash `password_hash`, login mengarahkan ke `pages/dashboard_pendaftar.php` | **Lulus** | Validasi email & panjang password aktif |
| **TC-02** | Autentikasi | Login gagal & Google OAuth lintas OS | Uji password salah; uji tombol **Masuk dengan Google** pada Laragon Windows & MAMP macOS | Password salah ditolak dengan pesan error; Google OAuth memakai `proc_open(/usr/bin/curl)` di macOS agar bebas crash 500 | **Lulus** | Redirect URI otomatis mengikuti host/port |
| **TC-03** | Katalog & Filter | Filter program beasiswa di dasbor pendaftar | Buka `dashboard_pendaftar.php#katalog-beasiswa` → uji filter Jenjang, Jurusan, Kuota, dan pencarian kata kunci | Kartu tersaring akurat, menampilkan kuota, deadline + sisa hari, dan menampilkan *empty state* jika tidak ada hasil | **Lulus** | Sudah dilengkapi cache-busting CSS |
| **TC-04** | Pendaftaran Penuh | Daftar via halaman penuh & upload berkas valid | Klik **Daftar Sekarang** → cek pre-fill profil (termasuk Universitas & Semester) → upload KTM & Transkrip (PDF/JPG/PNG ≤ 2 MB) → centang konfirmasi → Submit | Diarahkan ke `pages/daftar_beasiswa.php` (bukan modal), berkas tersimpan di `uploads/`, profil tersinkron ke `users`, redirect ke `monitoring_status.php?sukses=1` | **Lulus** | Proteksi *anti double-submit* & *anti double-apply* aktif |
| **TC-05** | Keamanan Upload | Validasi format/ukuran file terlarang | Unggah file `.exe` / `.php` atau file > 2 MB pada formulir pendaftaran | Ditolak di sisi klien (JS) maupun server (`finfo` MIME check & batas 2 MB); `uploads/.htaccess` memblokir eksekusi skrip | **Lulus** | File KTM dibersihkan otomatis jika upload Transkrip gagal |
| **TC-06** | Manajemen Beasiswa (Admin) | CRUD program beasiswa & Set Unggulan | Login Admin → buka `pages/kelola_beasiswa.php` → tambah/edit program dengan Penyelenggara & Deadline → klik **Set Unggulan** | Program tersimpan dan muncul di `index.php` dengan ribbon *Paling Banyak Diminati* | **Lulus** | `simba_ensure_verifikasi_schema()` menjaga kolom tetap ada |
| **TC-07** | Screening Admin | Screening dokumen inline & perpindahan tahapan | Login Admin → `verifikasi_pendaftar.php` → klik **Screening Berkas** → tinjau pratinjau KTM/Transkrip + lightbox zoom → ubah tahap & isi **Catatan Admin** → Simpan | Hasil screening per dokumen, tahapan (1–5), dan catatan tersimpan ke DB serta langsung muncul di `monitoring_status.php` mahasiswa | **Lulus** | Mendukung filter per program, tahap, status, dan navigasi pelamar |
| **TC-08** | Alur Revisi | Permintaan revisi & kirim ulang berkas mandiri | Admin ubah status ke `Revisi` + isi catatan → Mahasiswa buka dasbor/monitoring → klik **Perbaiki Berkas** (`daftar_beasiswa.php?revisi=ID`) → unggah ulang file | Catatan revisi tampil jelas; setelah kirim ulang, status kembali `Menunggu` pada tahap `Screening Berkas` untuk diperiksa ulang | **Lulus** | Status screening dokumen terkait otomatis di-reset ke `menunggu` |
| **TC-09** | Bukti Lolos (Pendaftar) | Cetak Bukti Lolos Seleksi (`Diterima`) | Admin ubah status ke `Diterima` + isi instruksi handover → Mahasiswa klik **Cetak Bukti Lolos** (`pages/cetak_bukti.php?id=ID`) → klik **Cetak / Simpan PDF** | Surat resmi tampil rapi dengan Logo SIMBA, No. Registrasi (`SIMBA-YYYY-XXXX`), Universitas/Jurusan, Penyelenggara, Catatan Admin, dan siap cetak (`@media print`) | **Lulus** | Layout print menyembunyikan toolbar `.no-print` |
| **TC-10** | Keamanan Akses Bukti | Proteksi akses `cetak_bukti.php` tidak sah | Akses `cetak_bukti.php?id=...` milik user lain atau pendaftaran berstatus `Menunggu`/`Ditolak` | Backend (`simba_get_bukti_lolos_data()`) menolak akses dan menampilkan pesan *Bukti Lolos Tidak Tersedia* tanpa membocorkan data | **Lulus** | Validasi `id_user` + `LOWER(status) = 'diterima'` |
| **TC-11** | Handover Admin | Cetak Rekap & Export CSV Penerima | Admin buka `pages/cetak_rekap.php` → filter per program beasiswa → uji **Cetak Rekap / PDF** & **Export CSV** (`admin/export_rekap.php`) | Hanya pendaftar berstatus `Diterima` yang masuk rekap; file `.csv` memiliki UTF-8 BOM sehingga kolom & huruf rapi di Excel Windows/Mac | **Lulus** | Siap diserahkan ke Instansi Penyelenggara eksternal |
| **TC-12** | Responsivitas & Cross-OS | Uji tampilan desktop/mobile & auto-migrasi DB | Buka halaman utama & dasbor pada layar desktop/mobile; uji jalankan kode di laptop dengan DB lama sebelum re-import SQL | Tata letak responsif tanpa tumpang tindih; kolom baru (`catatan_admin`, `universitas`, `is_unggulan`, `tahap_verifikasi`) otomatis ditambahkan tanpa fatal error | **Lulus** | Konsisten dengan palet ungu (`#551A8B`) & oranye (`#FF7518`) |
