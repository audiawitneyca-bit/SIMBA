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
 * Simpan referensi koneksi DB terbaru untuk lookup label custom tahapan (tahap_<id>).
 */
function simba_db_conn_store(?mysqli $conn = null): ?mysqli {
    static $stored = null;
    if ($conn !== null) {
        $stored = $conn;
    }
    return $stored;
}

/**
 * Pastikan kolom tahapan verifikasi, ekosistem 3 aktor (provider_profiles, beasiswa_tahap,
 * kolom review & provider), serta tabel audit log_verifikasi tersedia.
 * Aman dijalankan berulang (idempotent) agar kompatibel di semua perangkat tim.
 */
function simba_ensure_verifikasi_schema(mysqli $conn): void {
    simba_db_conn_store($conn);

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

    // Pastikan kolom opsional profil mahasiswa & role 3 aktor tersedia di tabel users
    $res_users = @mysqli_query($conn, "SHOW COLUMNS FROM users");
    if ($res_users) {
        $u_cols = [];
        $role_type = '';
        while ($urow = mysqli_fetch_assoc($res_users)) {
            $u_cols[$urow['Field']] = true;
            if ($urow['Field'] === 'role') {
                $role_type = strtolower((string) ($urow['Type'] ?? ''));
            }
        }
        if ($role_type !== '' && strpos($role_type, "'provider'") === false) {
            @mysqli_query($conn, "ALTER TABLE users MODIFY COLUMN role ENUM('pendaftar','provider','admin') DEFAULT 'pendaftar'");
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
        if (!isset($b_cols['id_provider'])) {
            @mysqli_query($conn, "ALTER TABLE beasiswa ADD COLUMN id_provider INT DEFAULT NULL AFTER id_beasiswa");
        }
        if (!isset($b_cols['benefit'])) {
            @mysqli_query($conn, "ALTER TABLE beasiswa ADD COLUMN benefit VARCHAR(255) DEFAULT NULL AFTER penyelenggara");
        }
        if (!isset($b_cols['persyaratan'])) {
            @mysqli_query($conn, "ALTER TABLE beasiswa ADD COLUMN persyaratan TEXT DEFAULT NULL AFTER deskripsi");
        }
        if (!isset($b_cols['status_review'])) {
            @mysqli_query($conn, "ALTER TABLE beasiswa ADD COLUMN status_review VARCHAR(30) NOT NULL DEFAULT 'disetujui' AFTER status");
        }
        if (!isset($b_cols['catatan_review'])) {
            @mysqli_query($conn, "ALTER TABLE beasiswa ADD COLUMN catatan_review TEXT DEFAULT NULL AFTER status_review");
        }
    }

    // Pastikan tabel profil & legalitas Provider Beasiswa (anti-SCAM) tersedia
    @mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS provider_profiles (
            id_profile INT NOT NULL AUTO_INCREMENT,
            id_user INT NOT NULL,
            nama_instansi VARCHAR(150) DEFAULT NULL,
            jenis_instansi VARCHAR(80) DEFAULT NULL,
            no_legalitas VARCHAR(120) DEFAULT NULL,
            website VARCHAR(200) DEFAULT NULL,
            media_sosial VARCHAR(150) DEFAULT NULL,
            email_resmi VARCHAR(120) DEFAULT NULL,
            no_telp_instansi VARCHAR(40) DEFAULT NULL,
            alamat_instansi TEXT DEFAULT NULL,
            nama_pic VARCHAR(120) DEFAULT NULL,
            jabatan_pic VARCHAR(100) DEFAULT NULL,
            no_hp_pic VARCHAR(30) DEFAULT NULL,
            deskripsi_instansi TEXT DEFAULT NULL,
            file_legalitas VARCHAR(255) DEFAULT NULL,
            status_verifikasi VARCHAR(30) NOT NULL DEFAULT 'belum_lengkap',
            catatan_verifikasi TEXT DEFAULT NULL,
            verified_at TIMESTAMP NULL DEFAULT NULL,
            paket_aktif VARCHAR(30) NOT NULL DEFAULT 'belum_aktif',
            paket_aktif_sejak TIMESTAMP NULL DEFAULT NULL,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id_profile),
            UNIQUE KEY uniq_provider_user (id_user)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Pastikan kolom status verifikasi instansi & langganan paket aktif tersedia pada provider_profiles
    $res_pp = @mysqli_query($conn, "SHOW COLUMNS FROM provider_profiles");
    if ($res_pp) {
        $pp_cols = [];
        while ($pprow = mysqli_fetch_assoc($res_pp)) {
            $pp_cols[$pprow['Field']] = true;
        }
        if (!isset($pp_cols['status_verifikasi'])) {
            @mysqli_query($conn, "ALTER TABLE provider_profiles ADD COLUMN status_verifikasi VARCHAR(30) NOT NULL DEFAULT 'belum_lengkap' AFTER file_legalitas");
            // Tandai provider lama yang sudah punya program disetujui agar tetap terverifikasi
            @mysqli_query($conn, "
                UPDATE provider_profiles pp
                SET pp.status_verifikasi = 'terverifikasi', pp.verified_at = NOW()
                WHERE EXISTS (
                    SELECT 1 FROM beasiswa b
                    WHERE b.id_provider = pp.id_user
                      AND LOWER(COALESCE(b.status_review, 'disetujui')) = 'disetujui'
                )
            ");
        }
        if (!isset($pp_cols['catatan_verifikasi'])) {
            @mysqli_query($conn, "ALTER TABLE provider_profiles ADD COLUMN catatan_verifikasi TEXT DEFAULT NULL AFTER status_verifikasi");
        }
        if (!isset($pp_cols['verified_at'])) {
            @mysqli_query($conn, "ALTER TABLE provider_profiles ADD COLUMN verified_at TIMESTAMP NULL DEFAULT NULL AFTER catatan_verifikasi");
        }
        if (!isset($pp_cols['paket_aktif'])) {
            @mysqli_query($conn, "ALTER TABLE provider_profiles ADD COLUMN paket_aktif VARCHAR(30) NOT NULL DEFAULT 'belum_aktif' AFTER verified_at");
        }
        if (!isset($pp_cols['paket_aktif_sejak'])) {
            @mysqli_query($conn, "ALTER TABLE provider_profiles ADD COLUMN paket_aktif_sejak TIMESTAMP NULL DEFAULT NULL AFTER paket_aktif");
        }
    }

    // Pastikan tabel pengajuan paket layanan & slot unggulan provider (Model #4 & #2) tersedia
    @mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS provider_paket_orders (
            id_order INT NOT NULL AUTO_INCREMENT,
            id_provider INT NOT NULL,
            kode_paket VARCHAR(30) NOT NULL,
            nama_paket VARCHAR(120) NOT NULL,
            harga INT NOT NULL,
            status_order VARCHAR(30) NOT NULL DEFAULT 'menunggu_konfirmasi',
            catatan_provider TEXT DEFAULT NULL,
            catatan_admin TEXT DEFAULT NULL,
            id_admin_verifikator INT DEFAULT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id_order),
            KEY idx_order_provider (id_provider, status_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Pastikan tabel custom tahapan seleksi per program beasiswa tersedia
    @mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS beasiswa_tahap (
            id_tahap INT NOT NULL AUTO_INCREMENT,
            id_beasiswa INT NOT NULL,
            urutan INT NOT NULL,
            nama_tahap VARCHAR(120) NOT NULL,
            jadwal VARCHAR(100) DEFAULT NULL,
            deskripsi_tahap TEXT DEFAULT NULL,
            PRIMARY KEY (id_tahap),
            KEY idx_beasiswa_tahap (id_beasiswa, urutan)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Pastikan tabel log_verifikasi (audit trail riwayat verifikasi admin) tersedia di semua perangkat
    @mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS log_verifikasi (
            id_log INT NOT NULL AUTO_INCREMENT,
            id_pendaftaran INT NOT NULL,
            id_admin INT DEFAULT NULL,
            tahap_sebelum VARCHAR(40) DEFAULT NULL,
            tahap_sesudah VARCHAR(40) NOT NULL,
            status_sebelum VARCHAR(30) DEFAULT NULL,
            status_sesudah VARCHAR(30) NOT NULL,
            catatan TEXT DEFAULT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id_log),
            KEY id_pendaftaran (id_pendaftaran),
            KEY id_admin (id_admin)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Auto-seed idempotent akun demo Provider (goindonesia@gmail.com / beasiswa)
    // agar langsung tersedia di seluruh laptop tim setelah git pull tanpa import SQL manual
    $demo_email = 'goindonesia@gmail.com';
    $stmt_demo  = @mysqli_prepare($conn, "SELECT id_user FROM users WHERE email = ? LIMIT 1");
    if ($stmt_demo) {
        mysqli_stmt_bind_param($stmt_demo, "s", $demo_email);
        if (@mysqli_stmt_execute($stmt_demo)) {
            $res_demo = mysqli_stmt_get_result($stmt_demo);
            if ($res_demo && mysqli_num_rows($res_demo) === 0) {
                $demo_nama = 'Tim Beasiswa GoIndonesia';
                $demo_hash = '$2y$10$cHKvZgGhuwSnSLYKnC.mBOOANCW1MUc5/Owh5X3loLcHjUq6MsvPu';
                $stmt_ins_u = @mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, email, password, role) VALUES (?, ?, ?, 'provider')");
                if ($stmt_ins_u) {
                    mysqli_stmt_bind_param($stmt_ins_u, "sss", $demo_nama, $demo_email, $demo_hash);
                    if (@mysqli_stmt_execute($stmt_ins_u)) {
                        $demo_uid  = (int) mysqli_insert_id($conn);
                        $demo_inst = 'GoIndonesia Foundation';
                        $demo_jns  = 'Yayasan Pendidikan';
                        $stmt_ins_p = @mysqli_prepare($conn, "
                            INSERT INTO provider_profiles (id_user, nama_instansi, jenis_instansi, nama_pic, email_resmi)
                            VALUES (?, ?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE nama_instansi = VALUES(nama_instansi)
                        ");
                        if ($stmt_ins_p) {
                            mysqli_stmt_bind_param($stmt_ins_p, "issss", $demo_uid, $demo_inst, $demo_jns, $demo_nama, $demo_email);
                            @mysqli_stmt_execute($stmt_ins_p);
                        }
                    }
                }
            }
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
 * Ambil label tahap verifikasi (mendukung 5 tahap standar SIMBA maupun custom 'tahap_<id>').
 */
function simba_get_tahap_label(string $tahap): string {
    $list = simba_get_tahap_list();
    $key  = trim($tahap);
    if (isset($list[$key])) {
        return $list[$key]['label'];
    }

    $custom_id = 0;
    if (preg_match('/^tahap_(\d+)$/', $key, $m)) {
        $custom_id = (int) $m[1];
    } elseif (ctype_digit($key) && (int) $key > 0) {
        $custom_id = (int) $key;
    }

    if ($custom_id > 0) {
        static $custom_label_cache = [];
        if (isset($custom_label_cache[$custom_id])) {
            return $custom_label_cache[$custom_id];
        }
        $conn = simba_db_conn_store();
        if ($conn instanceof mysqli) {
            $stmt = @mysqli_prepare($conn, "SELECT nama_tahap FROM beasiswa_tahap WHERE id_tahap = ? LIMIT 1");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $custom_id);
                if (@mysqli_stmt_execute($stmt)) {
                    $res = mysqli_stmt_get_result($stmt);
                    $row = $res ? mysqli_fetch_assoc($res) : null;
                    if ($row && !empty($row['nama_tahap'])) {
                        $custom_label_cache[$custom_id] = $row['nama_tahap'];
                        return $row['nama_tahap'];
                    }
                }
            }
        }
        return 'Tahap #' . $custom_id;
    }

    return 'Screening Berkas';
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

/**
 * Hitung sisa kuota penerima beasiswa (kuota program dikurangi jumlah pelamar berstatus 'diterima').
 */
function simba_get_sisa_kuota(mysqli $conn, int $id_beasiswa): int {
    if ($id_beasiswa <= 0) {
        return 0;
    }

    simba_ensure_verifikasi_schema($conn);

    $sql = "
        SELECT b.kuota, COUNT(p.id_pendaftaran) AS jumlah_diterima
        FROM beasiswa b
        LEFT JOIN pendaftaran p
            ON p.id_beasiswa = b.id_beasiswa
           AND LOWER(p.status) = 'diterima'
        WHERE b.id_beasiswa = ?
        GROUP BY b.id_beasiswa, b.kuota
        LIMIT 1
    ";

    $stmt = @mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return 0;
    }

    mysqli_stmt_bind_param($stmt, "i", $id_beasiswa);
    if (!@mysqli_stmt_execute($stmt)) {
        return 0;
    }

    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    if (!$row) {
        return 0;
    }

    $sisa = (int) $row['kuota'] - (int) $row['jumlah_diterima'];
    return max(0, $sisa);
}

/**
 * Catat riwayat perubahan status & tahapan verifikasi oleh admin ke tabel log_verifikasi (audit trail).
 */
function simba_catat_log_verifikasi(
    mysqli $conn,
    int $id_pendaftaran,
    ?int $id_admin,
    ?string $tahap_sebelum,
    string $tahap_sesudah,
    ?string $status_sebelum,
    string $status_sesudah,
    ?string $catatan = null
): bool {
    if ($id_pendaftaran <= 0) {
        return false;
    }

    simba_ensure_verifikasi_schema($conn);

    $admin_val   = ($id_admin !== null && $id_admin > 0) ? $id_admin : null;
    $catatan_val = ($catatan !== null && trim($catatan) !== '') ? trim($catatan) : null;

    $stmt = @mysqli_prepare($conn, "
        INSERT INTO log_verifikasi (
            id_pendaftaran,
            id_admin,
            tahap_sebelum,
            tahap_sesudah,
            status_sebelum,
            status_sesudah,
            catatan
        ) VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param(
        $stmt,
        "iisssss",
        $id_pendaftaran,
        $admin_val,
        $tahap_sebelum,
        $tahap_sesudah,
        $status_sebelum,
        $status_sesudah,
        $catatan_val
    );

    return (bool) @mysqli_stmt_execute($stmt);
}

/**
 * Ambil daftar riwayat audit verifikasi untuk satu pengajuan pendaftaran (terbaru ke terlama).
 */
function simba_get_log_verifikasi(mysqli $conn, int $id_pendaftaran): array {
    if ($id_pendaftaran <= 0) {
        return [];
    }

    simba_ensure_verifikasi_schema($conn);

    $logs = [];
    $sql = "
        SELECT l.*, u.nama_lengkap AS nama_admin
        FROM log_verifikasi l
        LEFT JOIN users u ON l.id_admin = u.id_user
        WHERE l.id_pendaftaran = ?
        ORDER BY l.id_log DESC
    ";

    $stmt = @mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return [];
    }

    mysqli_stmt_bind_param($stmt, "i", $id_pendaftaran);
    if (@mysqli_stmt_execute($stmt)) {
        $res = mysqli_stmt_get_result($stmt);
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $logs[] = $r;
        }
    }

    return $logs;
}

/**
 * Ambil profil instansi Provider Beasiswa berdasarkan id_user.
 */
function simba_get_provider_profile(mysqli $conn, int $id_user): ?array {
    if ($id_user <= 0) {
        return null;
    }

    simba_ensure_verifikasi_schema($conn);

    $stmt = @mysqli_prepare($conn, "SELECT * FROM provider_profiles WHERE id_user = ? LIMIT 1");
    if (!$stmt) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, "i", $id_user);
    if (!@mysqli_stmt_execute($stmt)) {
        return null;
    }

    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    return $row ?: null;
}

/**
 * Validasi kelengkapan profil & legalitas anti-SCAM Provider Beasiswa (sisi server).
 */
function simba_validate_provider_anti_scam(?array $profil): array {
    $required_fields = [
        'nama_instansi'      => 'Nama Resmi Instansi',
        'jenis_instansi'     => 'Jenis Instansi',
        'no_legalitas'       => 'Nomor Legalitas Resmi',
        'website'            => 'Website Resmi Instansi',
        'email_resmi'        => 'Email Resmi Instansi',
        'no_telp_instansi'   => 'No. Telepon Kantor Resmi',
        'alamat_instansi'    => 'Alamat Kantor Lengkap',
        'nama_pic'           => 'Nama Penanggung Jawab (PIC)',
        'jabatan_pic'        => 'Jabatan PIC',
        'deskripsi_instansi' => 'Deskripsi Instansi',
        'file_legalitas'     => 'Dokumen Legalitas Resmi',
    ];

    $missing = [];
    foreach ($required_fields as $col => $label) {
        if (!$profil || trim((string) ($profil[$col] ?? '')) === '') {
            $missing[] = $label;
        }
    }

    return [
        'complete' => count($missing) === 0,
        'missing'  => $missing,
    ];
}

/**
 * Ambil daftar custom tahapan seleksi milik suatu program beasiswa.
 */
function simba_get_beasiswa_tahap(mysqli $conn, int $id_beasiswa): array {
    if ($id_beasiswa <= 0) {
        return [];
    }

    simba_ensure_verifikasi_schema($conn);

    $stages = [];
    $stmt = @mysqli_prepare($conn, "SELECT * FROM beasiswa_tahap WHERE id_beasiswa = ? ORDER BY urutan ASC, id_tahap ASC");
    if (!$stmt) {
        return [];
    }

    mysqli_stmt_bind_param($stmt, "i", $id_beasiswa);
    if (@mysqli_stmt_execute($stmt)) {
        $res = mysqli_stmt_get_result($stmt);
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $stages[] = $r;
        }
    }

    return $stages;
}

/**
 * Katalog resmi paket layanan Provider SIMBA (1 Instansi = 1 Program Beasiswa, harga maks Rp 200.000).
 * Menggabungkan Model #4 (Sewa Infrastruktur Sistem per Batch) dan Model #2 (Slot Beasiswa Unggulan).
 */
function simba_get_paket_catalog(): array {
    return [
        'reguler' => [
            'kode'        => 'reguler',
            'nama'        => 'Paket Reguler Batch',
            'harga'       => 100000,
            'harga_label' => 'Rp 100.000',
            'periode'     => 'per Batch (1 Program Beasiswa)',
            'is_unggulan' => false,
            'tagline'     => 'Sewa Infrastruktur Sistem Seleksi Lengkap per Gelombang',
            'fitur'       => [
                'Maksimal 1 Program Beasiswa aktif per instansi',
                'Custom rangkaian tahapan seleksi mandiri (beasiswa_tahap)',
                'Formulir pendaftaran online & upload KTM, Transkrip, Dokumen Pendukung',
                'Dashboard Screening Berkas, Catatan Revisi, & Audit Trail otomatis',
                'Cetak Bukti Lolos PDF mahasiswa & Export Rekap Penerima CSV',
                'Penayangan program di daftar reguler portal utama SIMBA',
            ],
        ],
        'unggulan' => [
            'kode'        => 'unggulan',
            'nama'        => 'Paket Unggulan Batch (All-In)',
            'harga'       => 200000,
            'harga_label' => 'Rp 200.000',
            'periode'     => 'per Batch (1 Program Beasiswa + Slot Unggulan)',
            'is_unggulan' => true,
            'tagline'     => 'Sewa Sistem Lengkap + Slot Sorotan Paling Banyak Diminati',
            'fitur'       => [
                'Seluruh fitur Paket Reguler Batch (1 Program Beasiswa / instansi)',
                'Slot "Beasiswa Unggulan" di posisi teratas beranda SIMBA',
                'Kartu sorotan khusus & pita label "Paling Banyak Diminati"',
                'Prioritas review keabsahan legalitas & program oleh Admin SIMBA',
                'Eksposur lebih tinggi untuk menarik kandidat mahasiswa terbaik',
            ],
        ],
        'upgrade_unggulan' => [
            'kode'        => 'upgrade_unggulan',
            'nama'        => 'Upgrade Slot Beasiswa Unggulan',
            'harga'       => 100000,
            'harga_label' => '+Rp 100.000',
            'periode'     => 'Selisih Upgrade dari Reguler ke Unggulan (Total Rp 200.000)',
            'is_unggulan' => true,
            'tagline'     => 'Aktifkan Sorotan Paling Banyak Diminati pada Program Anda',
            'fitur'       => [
                'Mengaktifkan is_unggulan pada program beasiswa milik instansi',
                'Tampil di posisi teratas beranda dengan pita "Paling Banyak Diminati"',
                'Cukup membayar selisih Rp 100.000 dari Paket Reguler Batch',
            ],
        ],
    ];
}

/**
 * Hitung jumlah program beasiswa milik provider yang sedang aktif tayang atau menunggu review.
 * Digunakan untuk menegakkan aturan 1 Instansi = 1 Program Beasiswa.
 */
function simba_count_provider_active_beasiswa(mysqli $conn, int $id_provider): int {
    if ($id_provider <= 0) {
        return 0;
    }

    simba_ensure_verifikasi_schema($conn);

    $stmt = @mysqli_prepare($conn, "
        SELECT COUNT(*) AS total
        FROM beasiswa
        WHERE id_provider = ?
          AND LOWER(COALESCE(status_review, 'disetujui')) IN ('menunggu_review', 'disetujui')
    ");
    if (!$stmt) {
        return 0;
    }

    mysqli_stmt_bind_param($stmt, "i", $id_provider);
    if (!@mysqli_stmt_execute($stmt)) {
        return 0;
    }

    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    return (int) ($row['total'] ?? 0);
}

/**
 * Ambil status paket langganan aktif beserta pengajuan terakhir milik satu Provider.
 */
function simba_get_provider_paket_status(mysqli $conn, int $id_provider): array {
    simba_ensure_verifikasi_schema($conn);

    $result = [
        'paket_aktif'       => 'belum_aktif',
        'paket_aktif_sejak' => null,
        'pending_order'     => null,
        'riwayat_orders'    => [],
    ];

    if ($id_provider <= 0) {
        return $result;
    }

    $profil = simba_get_provider_profile($conn, $id_provider);
    if ($profil) {
        $result['paket_aktif']       = strtolower(trim((string) ($profil['paket_aktif'] ?? 'belum_aktif'))) ?: 'belum_aktif';
        $result['paket_aktif_sejak'] = $profil['paket_aktif_sejak'] ?? null;
    }

    $stmt = @mysqli_prepare($conn, "SELECT * FROM provider_paket_orders WHERE id_provider = ? ORDER BY id_order DESC");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id_provider);
        if (@mysqli_stmt_execute($stmt)) {
            $res = mysqli_stmt_get_result($stmt);
            while ($res && ($row = mysqli_fetch_assoc($res))) {
                $result['riwayat_orders'][] = $row;
                if ($result['pending_order'] === null && strtolower(trim((string) ($row['status_order'] ?? ''))) === 'menunggu_konfirmasi') {
                    $result['pending_order'] = $row;
                }
            }
        }
    }

    return $result;
}

/**
 * Ambil daftar seluruh pengajuan paket Provider untuk ditinjau & diaktifkan Admin SIMBA.
 */
function simba_get_all_paket_orders(mysqli $conn, string $filter_status = ''): array {
    simba_ensure_verifikasi_schema($conn);

    $orders = [];
    $base_sql = "
        SELECT o.*,
               u.nama_lengkap AS akun_pic_nama, u.email AS akun_email,
               pp.nama_instansi, pp.jenis_instansi, pp.no_telp_instansi, pp.paket_aktif
        FROM provider_paket_orders o
        JOIN users u ON o.id_provider = u.id_user
        LEFT JOIN provider_profiles pp ON o.id_provider = pp.id_user
    ";

    $filter_clean = strtolower(trim($filter_status));
    if ($filter_clean !== '' && in_array($filter_clean, ['menunggu_konfirmasi', 'aktif', 'ditolak'], true)) {
        $stmt = @mysqli_prepare($conn, $base_sql . " WHERE LOWER(o.status_order) = ? ORDER BY o.id_order DESC");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $filter_clean);
            if (@mysqli_stmt_execute($stmt)) {
                $res = mysqli_stmt_get_result($stmt);
                while ($res && ($r = mysqli_fetch_assoc($res))) {
                    $orders[] = $r;
                }
            }
        }
    } else {
        $res = @mysqli_query($conn, $base_sql . " ORDER BY FIELD(o.status_order, 'menunggu_konfirmasi', 'aktif', 'ditolak'), o.id_order DESC");
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $orders[] = $r;
        }
    }

    return $orders;
}

/**
 * Cek status verifikasi instansi Provider (Anti-SCAM Gate sebelum boleh akses Paket & Program Beasiswa).
 * Status: 'belum_lengkap' | 'menunggu_verifikasi' | 'terverifikasi' | 'ditolak'.
 */
function simba_get_provider_verifikasi_status(mysqli $conn, int $id_provider): array {
    simba_ensure_verifikasi_schema($conn);

    $profil = simba_get_provider_profile($conn, $id_provider);
    $check  = simba_validate_provider_anti_scam($profil);
    $raw_st = strtolower(trim((string) ($profil['status_verifikasi'] ?? 'belum_lengkap')));

    if (!in_array($raw_st, ['belum_lengkap', 'menunggu_verifikasi', 'terverifikasi', 'ditolak'], true)) {
        $raw_st = 'belum_lengkap';
    }

    // Jika profil belum lengkap dan belum terverifikasi, paksa status ke 'belum_lengkap' (kecuali 'ditolak')
    if (!$check['complete'] && $raw_st !== 'terverifikasi' && $raw_st !== 'ditolak') {
        $raw_st = 'belum_lengkap';
    }

    $is_verified = ($raw_st === 'terverifikasi');
    $catatan     = isset($profil['catatan_verifikasi']) && trim((string) $profil['catatan_verifikasi']) !== ''
        ? trim((string) $profil['catatan_verifikasi'])
        : null;

    if ($is_verified) {
        $message = 'Instansi Anda telah terverifikasi Admin SIMBA.';
    } elseif ($raw_st === 'menunggu_verifikasi') {
        $message = 'Profil & legalitas instansi Anda sedang menunggu review/ACC Admin SIMBA. Menu Paket & Program Beasiswa akan otomatis terbuka setelah disetujui.';
    } elseif ($raw_st === 'ditolak') {
        $message = 'Verifikasi instansi Anda ditolak Admin SIMBA' . ($catatan ? ' (' . $catatan . ')' : '') . '. Silakan perbaiki profil & dokumen legalitas terlebih dahulu.';
    } else {
        $message = 'Akses terkunci: Lengkapi seluruh Profil & Dokumen Legalitas Instansi terlebih dahulu lalu tunggu ACC dari Admin SIMBA sebelum memilih paket atau mengajukan program beasiswa.';
    }

    return [
        'status'              => $raw_st,
        'is_verified'         => $is_verified,
        'is_profile_complete' => $check['complete'],
        'missing'             => $check['missing'],
        'catatan'             => $catatan,
        'verified_at'         => $profil['verified_at'] ?? null,
        'message'             => $message,
    ];
}

/**
 * Ambil daftar seluruh akun Provider Instansi beserta status verifikasi legalitasnya untuk Admin SIMBA.
 */
function simba_get_all_provider_verifikasi(mysqli $conn, string $filter_status = ''): array {
    simba_ensure_verifikasi_schema($conn);

    $rows = [];
    $base_sql = "
        SELECT u.id_user AS id_provider, u.nama_lengkap AS akun_pic_nama, u.email AS akun_email, u.created_at AS akun_dibuat,
               pp.id_profile, pp.nama_instansi, pp.jenis_instansi, pp.no_legalitas, pp.website,
               pp.media_sosial, pp.email_resmi, pp.no_telp_instansi, pp.alamat_instansi,
               pp.nama_pic, pp.jabatan_pic, pp.no_hp_pic, pp.deskripsi_instansi, pp.file_legalitas,
               COALESCE(pp.status_verifikasi, 'belum_lengkap') AS status_verifikasi,
               pp.catatan_verifikasi, pp.verified_at,
               COALESCE(pp.paket_aktif, 'belum_aktif') AS paket_aktif,
               pp.updated_at
        FROM users u
        LEFT JOIN provider_profiles pp ON u.id_user = pp.id_user
        WHERE u.role = 'provider'
    ";

    $filter_clean = strtolower(trim($filter_status));
    if ($filter_clean !== '' && in_array($filter_clean, ['belum_lengkap', 'menunggu_verifikasi', 'terverifikasi', 'ditolak'], true)) {
        $stmt = @mysqli_prepare($conn, $base_sql . " AND COALESCE(pp.status_verifikasi, 'belum_lengkap') = ? ORDER BY u.id_user DESC");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $filter_clean);
            if (@mysqli_stmt_execute($stmt)) {
                $res = mysqli_stmt_get_result($stmt);
                while ($res && ($r = mysqli_fetch_assoc($res))) {
                    $rows[] = $r;
                }
            }
        }
    } else {
        $res = @mysqli_query($conn, $base_sql . " ORDER BY FIELD(COALESCE(pp.status_verifikasi, 'belum_lengkap'), 'menunggu_verifikasi', 'ditolak', 'belum_lengkap', 'terverifikasi'), u.id_user DESC");
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $rows[] = $r;
        }
    }

    return $rows;
}
?>
