<?php
// config/tahap_helper.php
// Definisi tahapan verifikasi, status screening dokumen, dan auto-migrasi skema kolom pendaftaran

/**
 * Daftar tahapan verifikasi beasiswa secara berurutan.
 */
function simba_get_tahap_list(): array {
    return [
        'pendaftaran' => [
            'order'      => 1,
            'label'      => 'Pendaftaran',
            'short'      => 'Pendaftaran',
            'icon'       => 'ri-file-upload-line',
            'admin_desc' => 'Pengajuan dan berkas syarat berhasil diterima sistem.',
            'user_info'  => 'Pengajuan pendaftaran beasiswa kamu telah diterima oleh sistem SIMBA dan masuk antrean verifikasi.'
        ],
        'screening' => [
            'order'      => 2,
            'label'      => 'Screening Berkas',
            'short'      => 'Screening',
            'icon'       => 'ri-file-search-line',
            'admin_desc' => 'Pemeriksaan kelengkapan dan keabsahan dokumen KTM & Transkrip Nilai.',
            'user_info'  => 'Tim verifikator SIMBA sedang melakukan tinjauan awal (screening) terhadap berkas KTM dan Transkrip Nilai yang kamu unggah. Harap pantau halaman ini secara berkala.'
        ],
        'verifikasi_akademik' => [
            'order'      => 3,
            'label'      => 'Verifikasi Akademik',
            'short'      => 'Verifikasi Akademik',
            'icon'       => 'ri-graduation-cap-line',
            'admin_desc' => 'Validasi IPK, profil akademik, kesesuaian jenjang/jurusan, serta motivasi pendaftar.',
            'user_info'  => 'Berkas administrasimu telah lolos screening awal. Saat ini panitia sedang memverifikasi data akademik (IPK, jurusan, dan alasan mendaftar).'
        ],
        'seleksi_akhir' => [
            'order'      => 4,
            'label'      => 'Seleksi Akhir',
            'short'      => 'Seleksi Akhir',
            'icon'       => 'ri-scales-3-line',
            'admin_desc' => 'Penilaian komprehensif dan penentuan penerima sesuai kuota program.',
            'user_info'  => 'Selamat! Kamu sudah memasuki tahap Seleksi Akhir. Panitia sedang melakukan evaluasi final dan pemeringkatan sesuai kuota program beasiswa.'
        ],
        'pengumuman' => [
            'order'      => 5,
            'label'      => 'Pengumuman',
            'short'      => 'Pengumuman',
            'icon'       => 'ri-megaphone-line',
            'admin_desc' => 'Hasil keputusan akhir seleksi telah ditetapkan (Diterima / Ditolak).',
            'user_info'  => 'Proses seleksi telah selesai. Silakan lihat hasil akhir keputusan seleksi di bawah ini.'
        ],
    ];
}

/**
 * Pastikan kolom tahapan verifikasi & screening dokumen tersedia di tabel pendaftaran.
 * Aman dijalankan berulang (idempotent) agar kompatibel di semua perangkat tim.
 */
function simba_ensure_verifikasi_schema(mysqli $conn): void {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $res = @mysqli_query($conn, "SHOW COLUMNS FROM pendaftaran");
    if (!$res) {
        return;
    }

    $cols = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $cols[$row['Field']] = true;
    }

    if (!isset($cols['file_pendukung'])) {
        @mysqli_query($conn, "ALTER TABLE pendaftaran ADD COLUMN file_pendukung VARCHAR(255) DEFAULT NULL AFTER file_transkrip");
    }
    if (!isset($cols['semester'])) {
        @mysqli_query($conn, "ALTER TABLE pendaftaran ADD COLUMN semester TINYINT UNSIGNED DEFAULT NULL AFTER ipk");
    }
    if (!isset($cols['no_hp'])) {
        @mysqli_query($conn, "ALTER TABLE pendaftaran ADD COLUMN no_hp VARCHAR(25) DEFAULT NULL AFTER semester");
    }
    if (!isset($cols['tahap_verifikasi'])) {
        @mysqli_query($conn, "ALTER TABLE pendaftaran ADD COLUMN tahap_verifikasi VARCHAR(40) NOT NULL DEFAULT 'screening' AFTER status");
        @mysqli_query($conn, "UPDATE pendaftaran SET tahap_verifikasi = 'pengumuman' WHERE LOWER(status) IN ('diterima', 'ditolak')");
    }
    if (!isset($cols['status_ktm'])) {
        @mysqli_query($conn, "ALTER TABLE pendaftaran ADD COLUMN status_ktm VARCHAR(30) NOT NULL DEFAULT 'menunggu' AFTER file_transkrip");
    }
    if (!isset($cols['status_transkrip'])) {
        @mysqli_query($conn, "ALTER TABLE pendaftaran ADD COLUMN status_transkrip VARCHAR(30) NOT NULL DEFAULT 'menunggu' AFTER status_ktm");
    }
    if (!isset($cols['catatan_ktm'])) {
        @mysqli_query($conn, "ALTER TABLE pendaftaran ADD COLUMN catatan_ktm VARCHAR(255) DEFAULT NULL AFTER status_transkrip");
    }
    if (!isset($cols['catatan_transkrip'])) {
        @mysqli_query($conn, "ALTER TABLE pendaftaran ADD COLUMN catatan_transkrip VARCHAR(255) DEFAULT NULL AFTER catatan_ktm");
    }
    if (!isset($cols['updated_at'])) {
        @mysqli_query($conn, "ALTER TABLE pendaftaran ADD COLUMN updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER tanggal_daftar");
    }

    // Pastikan kolom opsional profil mahasiswa (semester, no_hp) tersedia di tabel users
    $res_users = @mysqli_query($conn, "SHOW COLUMNS FROM users");
    if ($res_users) {
        $u_cols = [];
        while ($urow = mysqli_fetch_assoc($res_users)) {
            $u_cols[$urow['Field']] = true;
        }
        if (!isset($u_cols['semester'])) {
            @mysqli_query($conn, "ALTER TABLE users ADD COLUMN semester TINYINT UNSIGNED DEFAULT NULL AFTER ipk");
        }
        if (!isset($u_cols['no_hp'])) {
            @mysqli_query($conn, "ALTER TABLE users ADD COLUMN no_hp VARCHAR(25) DEFAULT NULL AFTER semester");
        }
    }
}

/**
 * Normalisasi tahap verifikasi berdasarkan data kolom & status akhir.
 */
function simba_normalize_tahap(?string $tahap, ?string $status): string {
    $st = strtolower(trim((string) $status));
    if ($st === 'diterima' || $st === 'ditolak') {
        return 'pengumuman';
    }

    $list = simba_get_tahap_list();
    $key  = strtolower(trim((string) $tahap));
    if ($key !== '' && isset($list[$key])) {
        return $key;
    }

    return 'screening';
}

/**
 * Ambil nomor urut tahap (1..5).
 */
function simba_get_tahap_order(string $tahap): int {
    $list = simba_get_tahap_list();
    return $list[$tahap]['order'] ?? 2;
}

/**
 * Ambil label tahap verifikasi.
 */
function simba_get_tahap_label(string $tahap): string {
    $list = simba_get_tahap_list();
    return $list[$tahap]['label'] ?? 'Screening Berkas';
}

/**
 * Bangun teks Informasi Proses untuk mahasiswa sesuai tahap & status saat ini.
 */
function simba_get_info_proses(string $tahap, string $status, ?string $catatan_admin = null): string {
    $st = strtolower(trim($status));
    $list = simba_get_tahap_list();

    if ($st === 'diterima') {
        $base = 'Selamat! Kamu dinyatakan DITERIMA sebagai penerima program beasiswa ini. Pantau informasi lanjutan dan pastikan data profil akademikmu selalu aktif.';
    } elseif ($st === 'ditolak') {
        $base = 'Terima kasih telah mendaftar. Mohon maaf, pengajuan beasiswa kamu belum dapat lolos seleksi pada periode ini. Jangan berkecil hati, kamu tetap bisa mendaftar pada program beasiswa lainnya.';
    } elseif ($st === 'revisi') {
        $base = 'Terdapat berkas atau data yang perlu diperbaiki pada tahap ' . simba_get_tahap_label($tahap) . '. Silakan tinjau status screening dokumen serta catatan admin di bawah ini, lalu unggah ulang perbaikan berkas.';
    } else {
        $base = $list[$tahap]['user_info'] ?? $list['screening']['user_info'];
    }

    return $base;
}

/**
 * Metadata tampilan untuk status screening per dokumen (KTM / Transkrip).
 */
function simba_doc_status_meta(?string $doc_status): array {
    $st = strtolower(trim((string) $doc_status));
    switch ($st) {
        case 'sesuai':
            return [
                'label' => 'Sesuai / Terverifikasi',
                'short' => 'Sesuai',
                'class' => 'doc-status-ok',
                'icon'  => 'ri-checkbox-circle-fill',
            ];
        case 'revisi':
            return [
                'label' => 'Perlu Revisi',
                'short' => 'Revisi',
                'class' => 'doc-status-revisi',
                'icon'  => 'ri-error-warning-fill',
            ];
        case 'tidak_valid':
            return [
                'label' => 'Tidak Valid',
                'short' => 'Tidak Valid',
                'class' => 'doc-status-invalid',
                'icon'  => 'ri-close-circle-fill',
            ];
        default:
            return [
                'label' => 'Menunggu Screening',
                'short' => 'Menunggu',
                'class' => 'doc-status-pending',
                'icon'  => 'ri-time-fill',
            ];
    }
}

/**
 * Tahap berikutnya untuk tombol cepat admin.
 */
function simba_get_next_tahap(string $current_tahap): ?string {
    $order = ['pendaftaran', 'screening', 'verifikasi_akademik', 'seleksi_akhir', 'pengumuman'];
    $idx = array_search($current_tahap, $order, true);
    if ($idx === false || $idx >= count($order) - 1) {
        return null;
    }
    return $order[$idx + 1];
}
?>
