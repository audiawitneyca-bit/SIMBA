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
    if (!isset($cols['universitas'])) {
        @mysqli_query($conn, "ALTER TABLE pendaftaran ADD COLUMN universitas VARCHAR(120) DEFAULT NULL AFTER no_hp");
    }
    if (!isset($cols['catatan_admin'])) {
        @mysqli_query($conn, "ALTER TABLE pendaftaran ADD COLUMN catatan_admin TEXT DEFAULT NULL AFTER status");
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

    // Pastikan kolom opsional profil mahasiswa (universitas, semester, no_hp, dll.) tersedia di tabel users
    $res_users = @mysqli_query($conn, "SHOW COLUMNS FROM users");
    if ($res_users) {
        $u_cols = [];
        while ($urow = mysqli_fetch_assoc($res_users)) {
            $u_cols[$urow['Field']] = true;
        }
        if (!isset($u_cols['google_id'])) {
            @mysqli_query($conn, "ALTER TABLE users ADD COLUMN google_id VARCHAR(100) DEFAULT NULL AFTER password");
        }
        if (!isset($u_cols['nim'])) {
            @mysqli_query($conn, "ALTER TABLE users ADD COLUMN nim VARCHAR(30) DEFAULT NULL AFTER role");
        }
        if (!isset($u_cols['universitas'])) {
            @mysqli_query($conn, "ALTER TABLE users ADD COLUMN universitas VARCHAR(120) DEFAULT NULL AFTER nim");
        }
        if (!isset($u_cols['jenjang'])) {
            @mysqli_query($conn, "ALTER TABLE users ADD COLUMN jenjang VARCHAR(20) DEFAULT NULL AFTER universitas");
        }
        if (!isset($u_cols['jurusan'])) {
            @mysqli_query($conn, "ALTER TABLE users ADD COLUMN jurusan VARCHAR(100) DEFAULT NULL AFTER jenjang");
        }
        if (!isset($u_cols['ipk'])) {
            @mysqli_query($conn, "ALTER TABLE users ADD COLUMN ipk DECIMAL(3,2) DEFAULT NULL AFTER jurusan");
        }
        if (!isset($u_cols['semester'])) {
            @mysqli_query($conn, "ALTER TABLE users ADD COLUMN semester TINYINT UNSIGNED DEFAULT NULL AFTER ipk");
        }
        if (!isset($u_cols['no_hp'])) {
            @mysqli_query($conn, "ALTER TABLE users ADD COLUMN no_hp VARCHAR(25) DEFAULT NULL AFTER semester");
        }
    }

    // Pastikan kolom program beasiswa (penyelenggara, jenjang, jurusan, deadline, status, is_unggulan) tersedia di semua laptop
    $res_beasiswa = @mysqli_query($conn, "SHOW COLUMNS FROM beasiswa");
    if ($res_beasiswa) {
        $b_cols = [];
        while ($brow = mysqli_fetch_assoc($res_beasiswa)) {
            $b_cols[$brow['Field']] = true;
        }
        if (!isset($b_cols['penyelenggara'])) {
            @mysqli_query($conn, "ALTER TABLE beasiswa ADD COLUMN penyelenggara VARCHAR(150) DEFAULT 'SIMBA Foundation' AFTER nama_beasiswa");
        }
        if (!isset($b_cols['jenjang'])) {
            @mysqli_query($conn, "ALTER TABLE beasiswa ADD COLUMN jenjang VARCHAR(50) DEFAULT 'S1 / D3' AFTER deskripsi");
        }
        if (!isset($b_cols['jurusan'])) {
            @mysqli_query($conn, "ALTER TABLE beasiswa ADD COLUMN jurusan VARCHAR(100) DEFAULT 'Semua Jurusan' AFTER jenjang");
        }
        if (!isset($b_cols['deadline'])) {
            @mysqli_query($conn, "ALTER TABLE beasiswa ADD COLUMN deadline DATE DEFAULT NULL AFTER kuota");
        }
        if (!isset($b_cols['status'])) {
            @mysqli_query($conn, "ALTER TABLE beasiswa ADD COLUMN status VARCHAR(30) DEFAULT 'Aktif' AFTER deadline");
        }
        if (!isset($b_cols['is_unggulan'])) {
            @mysqli_query($conn, "ALTER TABLE beasiswa ADD COLUMN is_unggulan TINYINT(1) NOT NULL DEFAULT 0 AFTER status");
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

/**
 * Format Nomor Registrasi resmi SIMBA (misal: SIMBA-2026-0004).
 */
function simba_format_no_registrasi(int $id_pendaftaran, ?string $tanggal_daftar = null): string {
    $tahun = !empty($tanggal_daftar) ? date('Y', strtotime($tanggal_daftar)) : date('Y');
    return sprintf('SIMBA-%s-%04d', $tahun, max(0, $id_pendaftaran));
}

/**
 * Ambil data Bukti Lolos Seleksi secara aman (hanya milik pendaftar terkait & berstatus diterima).
 */
function simba_get_bukti_lolos_data(mysqli $conn, int $id_pendaftaran, int $id_user): ?array {
    if ($id_pendaftaran <= 0 || $id_user <= 0) {
        return null;
    }

    simba_ensure_verifikasi_schema($conn);

    $sql = "
        SELECT p.*,
               u.nama_lengkap, u.email, u.nim, u.universitas AS profil_universitas,
               u.jenjang, u.jurusan, u.semester AS profil_semester, u.no_hp AS profil_no_hp,
               b.nama_beasiswa, b.penyelenggara, b.jenjang AS beasiswa_jenjang, b.deadline
        FROM pendaftaran p
        JOIN users u ON p.id_user = u.id_user
        JOIN beasiswa b ON p.id_beasiswa = b.id_beasiswa
        WHERE p.id_pendaftaran = ? AND p.id_user = ? AND LOWER(p.status) = 'diterima'
        LIMIT 1
    ";

    $stmt = @mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, "ii", $id_pendaftaran, $id_user);
    if (!@mysqli_stmt_execute($stmt)) {
        return null;
    }

    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    return $row ?: null;
}

/**
 * Ambil rekap daftar penerima beasiswa berstatus 'diterima' untuk Admin handover ke Instansi Penyelenggara.
 */
function simba_get_rekap_penerima(mysqli $conn, int $id_beasiswa = 0): array {
    simba_ensure_verifikasi_schema($conn);

    $base_sql = "
        SELECT p.id_pendaftaran, p.id_beasiswa, p.ipk, p.semester, p.no_hp,
               p.universitas AS daftar_universitas, p.status, p.tahap_verifikasi,
               p.catatan_admin, p.tanggal_daftar, p.updated_at,
               u.nama_lengkap, u.email, u.nim, u.universitas AS profil_universitas,
               u.jenjang, u.jurusan, u.semester AS profil_semester, u.no_hp AS profil_no_hp,
               b.nama_beasiswa, b.penyelenggara
        FROM pendaftaran p
        JOIN users u ON p.id_user = u.id_user
        JOIN beasiswa b ON p.id_beasiswa = b.id_beasiswa
        WHERE LOWER(p.status) = 'diterima'
    ";

    $rows = [];
    if ($id_beasiswa > 0) {
        $stmt = @mysqli_prepare($conn, $base_sql . " AND p.id_beasiswa = ? ORDER BY u.nama_lengkap ASC, p.id_pendaftaran DESC");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $id_beasiswa);
            if (@mysqli_stmt_execute($stmt)) {
                $res = mysqli_stmt_get_result($stmt);
                while ($res && ($r = mysqli_fetch_assoc($res))) {
                    $rows[] = $r;
                }
            }
        }
    } else {
        $res = @mysqli_query($conn, $base_sql . " ORDER BY b.nama_beasiswa ASC, u.nama_lengkap ASC, p.id_pendaftaran DESC");
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $rows[] = $r;
        }
    }

    return $rows;
}

/**
 * Ambil daftar program beasiswa untuk opsi filter rekap admin.
 */
function simba_get_all_beasiswa_options(mysqli $conn): array {
    simba_ensure_verifikasi_schema($conn);
    $list = [];
    $res = @mysqli_query($conn, "SELECT id_beasiswa, nama_beasiswa, penyelenggara FROM beasiswa ORDER BY nama_beasiswa ASC");
    while ($res && ($r = mysqli_fetch_assoc($res))) {
        $list[] = $r;
    }
    return $list;
}
?>
