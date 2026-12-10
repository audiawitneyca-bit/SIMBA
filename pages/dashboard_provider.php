<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'provider') {
    header("Location: login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

$id_provider = (int) $_SESSION['id_user'];
$nama_pic    = $_SESSION['nama'] ?? 'Provider Beasiswa';

// Deteksi defensif apakah tabel/kolom 3-aktor backend sudah tersedia
$has_provider_table = false;
$res_tbl = @mysqli_query($conn, "SHOW TABLES LIKE 'provider_profiles'");
if ($res_tbl && mysqli_num_rows($res_tbl) > 0) {
    $has_provider_table = true;
}

$beasiswa_cols = [];
$res_bcols = @mysqli_query($conn, "SHOW COLUMNS FROM beasiswa");
if ($res_bcols) {
    while ($bc = mysqli_fetch_assoc($res_bcols)) {
        $beasiswa_cols[$bc['Field']] = true;
    }
}
$has_id_provider   = isset($beasiswa_cols['id_provider']);
$has_status_review = isset($beasiswa_cols['status_review']);

// Ambil profil instansi provider secara defensif
$profil = [
    'nama_instansi'      => '',
    'jenis_instansi'     => '',
    'no_legalitas'       => '',
    'website'            => '',
    'email_resmi'        => '',
    'no_telp_instansi'   => '',
    'alamat_instansi'    => '',
    'nama_pic'           => $nama_pic,
    'jabatan_pic'        => '',
    'deskripsi_instansi' => '',
    'file_legalitas'     => '',
];

if ($has_provider_table) {
    $stmt_p = @mysqli_prepare($conn, "SELECT * FROM provider_profiles WHERE id_user = ? LIMIT 1");
    if ($stmt_p) {
        mysqli_stmt_bind_param($stmt_p, "i", $id_provider);
        if (@mysqli_stmt_execute($stmt_p)) {
            $row_p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_p));
            if ($row_p) {
                $profil = array_merge($profil, $row_p);
            }
        }
    }
}

// Hitung kelengkapan profil Anti-SCAM (syarat wajib sebelum mengajukan beasiswa)
$required_fields = [
    'nama_instansi'      => 'Nama Resmi Instansi',
    'jenis_instansi'     => 'Jenis Instansi',
    'no_legalitas'       => 'No. Legalitas / SK / NPWP',
    'website'            => 'Website Resmi',
    'email_resmi'        => 'Email Resmi Instansi',
    'no_telp_instansi'   => 'No. Telepon Resmi',
    'alamat_instansi'    => 'Alamat Lengkap Kantor',
    'nama_pic'           => 'Nama Penanggung Jawab (PIC)',
    'jabatan_pic'        => 'Jabatan PIC',
    'deskripsi_instansi' => 'Deskripsi Instansi',
    'file_legalitas'     => 'Dokumen Legalitas (SK/NPWP)',
];
$filled_count   = 0;
$missing_labels = [];
foreach ($required_fields as $field_key => $field_label) {
    if (trim((string) ($profil[$field_key] ?? '')) !== '') {
        $filled_count++;
    } else {
        $missing_labels[] = $field_label;
    }
}
$profil_pct     = (int) round(($filled_count / count($required_fields)) * 100);
$profil_lengkap = ($filled_count === count($required_fields));

// Cek status verifikasi instansi (Anti-SCAM Gate dari Admin SIMBA)
$verif = function_exists('simba_get_provider_verifikasi_status')
    ? simba_get_provider_verifikasi_status($conn, $id_provider)
    : ['status' => 'terverifikasi', 'is_verified' => true, 'catatan' => null, 'verified_at' => null, 'message' => ''];
$verif_status = $verif['status'] ?? 'belum_lengkap';
$is_verified  = !empty($verif['is_verified']);
$verif_msg    = $verif['message'] ?? 'Lengkapi profil & tunggu ACC Admin SIMBA terlebih dahulu.';
$locked_href  = 'dashboard_provider.php?error=' . urlencode($verif_msg);

// Ambil daftar program beasiswa milik provider ini
$list_program      = [];
$cnt_total_prog    = 0;
$cnt_disetujui     = 0;
$cnt_menunggu_rev  = 0;
$cnt_ditolak_rev   = 0;

if ($has_id_provider) {
    $stmt_prog = @mysqli_prepare($conn, "
        SELECT b.*, COUNT(p.id_pendaftaran) AS total_pelamar
        FROM beasiswa b
        LEFT JOIN pendaftaran p ON b.id_beasiswa = p.id_beasiswa
        WHERE b.id_provider = ?
        GROUP BY b.id_beasiswa
        ORDER BY b.id_beasiswa DESC
    ");
    if ($stmt_prog) {
        mysqli_stmt_bind_param($stmt_prog, "i", $id_provider);
        if (@mysqli_stmt_execute($stmt_prog)) {
            $res_prog = mysqli_stmt_get_result($stmt_prog);
            while ($res_prog && ($r = mysqli_fetch_assoc($res_prog))) {
                $list_program[] = $r;
                $cnt_total_prog++;
                $sr = strtolower(trim((string) ($r['status_review'] ?? 'disetujui')));
                if ($sr === 'disetujui') $cnt_disetujui++;
                elseif ($sr === 'ditolak') $cnt_ditolak_rev++;
                else $cnt_menunggu_rev++;
            }
        }
    }
}

// Ambil pendaftar terbaru khusus program milik provider ini
$list_pelamar    = [];
$cnt_pelamar     = 0;
$cnt_pelamar_ok  = 0;
$cnt_pelamar_new = 0;

if ($has_id_provider) {
    $stmt_app = @mysqli_prepare($conn, "
        SELECT p.id_pendaftaran, p.ipk, p.status, p.tahap_verifikasi, p.tanggal_daftar,
               u.nama_lengkap, u.nim, b.nama_beasiswa
        FROM pendaftaran p
        JOIN users u ON p.id_user = u.id_user
        JOIN beasiswa b ON p.id_beasiswa = b.id_beasiswa
        WHERE b.id_provider = ?
        ORDER BY p.id_pendaftaran DESC
    ");
    if ($stmt_app) {
        mysqli_stmt_bind_param($stmt_app, "i", $id_provider);
        if (@mysqli_stmt_execute($stmt_app)) {
            $res_app = mysqli_stmt_get_result($stmt_app);
            while ($res_app && ($a = mysqli_fetch_assoc($res_app))) {
                $cnt_pelamar++;
                $st = strtolower(trim((string) ($a['status'] ?? 'menunggu')));
                if ($st === 'diterima') $cnt_pelamar_ok++;
                elseif ($st === 'menunggu') $cnt_pelamar_new++;
                if (count($list_pelamar) < 6) {
                    $list_pelamar[] = $a;
                }
            }
        }
    }
}

$css_style_v = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v  = @filemtime('../assets/css/dashboard.css') ?: time();
$js_dash_v   = @filemtime('../assets/js/dashboard.js') ?: time();

// Status Paket Layanan Instansi secara defensif
$paket_status = function_exists('simba_get_provider_paket_status')
    ? simba_get_provider_paket_status($conn, $id_provider)
    : ['paket_aktif' => 'belum_aktif', 'paket_aktif_sejak' => null, 'pending_order' => null, 'riwayat_orders' => []];
$paket_aktif   = $paket_status['paket_aktif'] ?? 'belum_aktif';
$pending_order = $paket_status['pending_order'] ?? null;
$active_prog   = function_exists('simba_count_provider_active_beasiswa')
    ? simba_count_provider_active_beasiswa($conn, $id_provider)
    : $cnt_disetujui + $cnt_menunggu_rev;

$paket_label_short = 'Belum Aktif';
$paket_badge_cls   = 'badge-pending';
$paket_hint        = 'Pilih Paket Reguler (Rp 100.000/batch) atau Paket Unggulan All-In (Rp 200.000/batch) untuk layanan penuh SIMBA.';
if ($paket_aktif === 'unggulan') {
    $paket_label_short = 'Paket Unggulan Batch (All-In)';
    $paket_badge_cls   = 'badge-approved';
    $paket_hint        = 'Slot sorotan "Paling Banyak Diminati" di beranda utama & fitur lengkap SIMBA sudah aktif untuk instansi Anda.';
} elseif ($paket_aktif === 'reguler') {
    $paket_label_short = 'Paket Reguler Batch';
    $paket_badge_cls   = 'badge-revisi';
    $paket_hint        = 'Sewa sistem seleksi aktif (1 Program/Instansi). Ingin tampil teratas di beranda? Upgrade ke Unggulan hanya +Rp 100.000.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Provider Beasiswa — SIMBA</title>
    <link rel="icon" type="image/png" href="../assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= $css_style_v ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= $css_dash_v ?>">
</head>
<body class="dash-body" id="dashBody">

    <!-- ================= FLOATING SIDEBAR PROVIDER ================= -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="../index.php" class="brand sidebar-brand">
                <div class="brand-icon"><img src="../assets/img/logo.png" alt="Logo SIMBA"></div>
                <span class="sidebar-text">SIMBA</span>
            </a>
            <button class="collapse-btn" id="collapseBtn" title="Sembunyikan / Perkecil Sidebar">
                <i class="ri-sidebar-fold-line" id="collapseIcon"></i>
            </button>
        </div>

        <nav class="sidebar-menu">
            <span class="menu-label sidebar-text">PORTAL PROVIDER</span>
            <a href="dashboard_provider.php" class="menu-item active" title="Ringkasan Provider">
                <i class="ri-pie-chart-2-line"></i>
                <span class="sidebar-text">Ringkasan</span>
            </a>
            <a href="profil_provider.php" class="menu-item" title="Profil & Legalitas Instansi">
                <i class="ri-shield-check-line"></i>
                <span class="sidebar-text">Profil &amp; Legalitas</span>
                <?php if (!$is_verified): ?>
                    <span class="notif-badge" title="<?= $verif_status === 'menunggu_verifikasi' ? 'Menunggu ACC Admin SIMBA' : 'Profil instansi belum terverifikasi' ?>">!</span>
                <?php endif; ?>
            </a>
            <?php if ($is_verified): ?>
                <a href="paket_provider.php" class="menu-item" title="Paket & Layanan Instansi">
                    <i class="ri-vip-crown-line"></i>
                    <span class="sidebar-text">Paket &amp; Layanan</span>
                    <?php if ($pending_order !== null): ?>
                        <span class="notif-badge" title="Pengajuan paket menunggu konfirmasi">1</span>
                    <?php endif; ?>
                </a>
                <a href="kelola_beasiswa_provider.php" class="menu-item" title="Ajukan & Kelola Beasiswa">
                    <i class="ri-award-line"></i>
                    <span class="sidebar-text">Program Beasiswa</span>
                </a>
                <a href="seleksi_pendaftar_provider.php" class="menu-item" title="Seleksi Pendaftar">
                    <i class="ri-user-search-line"></i>
                    <span class="sidebar-text">Seleksi Pendaftar</span>
                    <?php if ($cnt_pelamar_new > 0): ?>
                        <span class="notif-badge"><?= $cnt_pelamar_new ?></span>
                    <?php endif; ?>
                </a>
                <a href="cetak_rekap.php" class="menu-item" title="Cetak Rekap Penerima">
                    <i class="ri-printer-line"></i>
                    <span class="sidebar-text">Rekap Penerima</span>
                </a>
            <?php endif; ?>

            <span class="menu-label sidebar-text mt-section">LAINNYA</span>
            <a href="../index.php" class="menu-item" title="Lihat Beranda">
                <i class="ri-home-5-line"></i>
                <span class="sidebar-text">Beranda Utama</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="../auth/logout.php" class="btn-logout" title="Keluar Akun">
                <i class="ri-logout-box-r-line"></i>
                <span class="sidebar-text">Keluar Akun</span>
            </a>
        </div>
    </aside>

    <!-- ================= KONTEN UTAMA PROVIDER ================= -->
    <main class="dash-main">
        <header class="dash-topbar">
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka Menu">
                    <i class="ri-menu-2-line"></i>
                </button>
                <div>
                    <h1>Dashboard Provider Beasiswa</h1>
                    <p>Selamat datang, <strong><?= htmlspecialchars($profil['nama_instansi'] ?: $nama_pic) ?></strong>! Kelola program beasiswa dan seleksi pelamar secara mandiri.</p>
                </div>
            </div>
            <div class="topbar-right">
                <span class="role-badge"><i class="ri-building-2-fill"></i> Provider Instansi</span>
            </div>
        </header>

        <div class="dash-content">
            <?php if (isset($_GET['success'])): ?>
                <div class="dash-alert alert-success">
                    <i class="ri-checkbox-circle-fill"></i>
                    <span><?= htmlspecialchars($_GET['success']) ?></span>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
                <div class="dash-alert alert-error">
                    <i class="ri-error-warning-fill"></i>
                    <span><?= htmlspecialchars($_GET['error']) ?></span>
                </div>
            <?php endif; ?>

            <!-- ================= BANNER STATUS VERIFIKASI INSTANSI (4 KONDISI ANTI-SCAM) ================= -->
            <?php
                $banner_cls   = 'is-incomplete';
                $icon_bg_cls  = 'icon-orange';
                $icon_name    = 'ri-shield-keyhole-fill';
                $badge_v_cls  = 'badge-pending';
                $badge_v_txt  = 'Belum Lengkap (' . $profil_pct . '%)';
                $banner_title = 'Lengkapi Profil & Legalitas Instansi (Anti-SCAM)';
                if ($verif_status === 'terverifikasi') {
                    $banner_cls   = 'is-complete';
                    $icon_bg_cls  = 'icon-green';
                    $icon_name    = 'ri-verified-badge-fill';
                    $badge_v_cls  = 'badge-approved';
                    $badge_v_txt  = 'Instansi Terverifikasi Admin SIMBA';
                    $banner_title = 'Instansi Resmi Terverifikasi Admin SIMBA';
                } elseif ($verif_status === 'menunggu_verifikasi') {
                    $banner_cls   = 'is-pending-verif';
                    $icon_bg_cls  = 'icon-info';
                    $icon_name    = 'ri-hourglass-2-fill';
                    $badge_v_cls  = 'badge-revisi';
                    $badge_v_txt  = 'Menunggu ACC Admin SIMBA';
                    $banner_title = 'Profil & Legalitas Sedang Ditinjau Admin SIMBA';
                } elseif ($verif_status === 'ditolak') {
                    $banner_cls   = 'is-rejected-verif';
                    $icon_bg_cls  = 'icon-danger';
                    $icon_name    = 'ri-error-warning-fill';
                    $badge_v_cls  = 'badge-rejected';
                    $badge_v_txt  = 'Verifikasi Ditolak Admin';
                    $banner_title = 'Verifikasi Instansi Ditolak — Perlu Perbaikan';
                }
            ?>
            <section class="provider-trust-banner <?= $banner_cls ?>">
                <div class="provider-trust-left">
                    <div class="summary-icon <?= $icon_bg_cls ?>">
                        <i class="<?= $icon_name ?>"></i>
                    </div>
                    <div style="flex:1;">
                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:4px;">
                            <h4><?= htmlspecialchars($banner_title) ?></h4>
                            <span class="status-badge <?= $badge_v_cls ?>" style="padding:3px 10px; font-size:0.74rem;">
                                <?= htmlspecialchars($badge_v_txt) ?>
                            </span>
                        </div>
                        <p>
                            <?php if ($verif_status === 'terverifikasi'): ?>
                                Seluruh menu <strong>Paket &amp; Layanan</strong>, <strong>Program Beasiswa</strong>, <strong>Seleksi Pendaftar</strong>, dan <strong>Rekap Penerima</strong> telah terbuka untuk instansi Anda.
                            <?php elseif ($verif_status === 'menunggu_verifikasi'): ?>
                                Data &amp; dokumen legalitas instansi Anda sudah lengkap (100%) dan sedang dalam antrean verifikasi Admin SIMBA. Menu Paket &amp; Program Beasiswa akan otomatis terbuka setelah mendapat ACC Admin.
                            <?php elseif ($verif_status === 'ditolak'): ?>
                                Mohon perbaiki data profil atau unggah ulang dokumen legalitas instansi Anda di halaman <strong>Profil &amp; Legalitas</strong> agar Admin SIMBA dapat memverifikasi ulang.
                            <?php else: ?>
                                Menu Paket &amp; Program Beasiswa masih terkunci. Lengkapi seluruh identitas resmi &amp; dokumen legalitas instansi terlebih dahulu lalu tunggu ACC dari Admin SIMBA (sisa <?= count($missing_labels) ?> data belum terisi).
                            <?php endif; ?>
                        </p>
                        <?php if ($verif_status === 'ditolak' && !empty($verif['catatan'])): ?>
                            <div class="catatan-box" style="max-width:100%; margin-bottom:10px; border-left-color:#dc2626; background:#fff5f5;">
                                <strong>Catatan Penolakan Admin SIMBA:</strong> <?= htmlspecialchars($verif['catatan']) ?>
                            </div>
                        <?php endif; ?>
                        <div class="trust-progress-bar">
                            <div class="trust-progress-fill <?= $is_verified ? 'is-full' : '' ?>" style="width: <?= $profil_pct ?>%;"></div>
                        </div>
                    </div>
                </div>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <a href="profil_provider.php" class="btn <?= $is_verified ? 'btn-outline-purple' : 'btn-orange' ?>">
                        <i class="ri-shield-user-line"></i>
                        <?= $verif_status === 'terverifikasi' ? 'Lihat / Edit Profil' : ($verif_status === 'ditolak' ? 'Perbaiki Profil & Legalitas' : ($verif_status === 'menunggu_verifikasi' ? 'Tinjau Profil Terkirim' : 'Lengkapi Profil Sekarang')) ?>
                    </a>
                    <?php if ($is_verified): ?>
                        <a href="kelola_beasiswa_provider.php" class="btn btn-orange">
                            <i class="ri-add-circle-line"></i> Ajukan Beasiswa
                        </a>
                    <?php else: ?>
                        <a href="<?= $locked_href ?>" class="btn btn-outline-purple btn-locked-action" title="Terkunci sebelum di-ACC Admin SIMBA">
                            <i class="ri-lock-2-line"></i> Ajukan Beasiswa
                        </a>
                    <?php endif; ?>
                </div>
            </section>

            <!-- ================= BANNER RINGKAS STATUS PAKET LAYANAN INSTANSI ================= -->
            <section class="paket-mini-banner <?= $paket_aktif === 'unggulan' ? 'is-unggulan' : '' ?> <?= !$is_verified ? 'is-locked-card' : '' ?>">
                <div class="paket-mini-left">
                    <div class="summary-icon <?= $paket_aktif === 'unggulan' ? 'icon-orange' : 'icon-purple' ?>">
                        <i class="<?= !$is_verified ? 'ri-lock-2-fill' : ($paket_aktif === 'unggulan' ? 'ri-vip-crown-fill' : 'ri-vip-crown-line') ?>"></i>
                    </div>
                    <div>
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                            <h4>Status Paket Layanan: <?= htmlspecialchars($paket_label_short) ?></h4>
                            <span class="status-badge <?= $paket_badge_cls ?>" style="padding:3px 10px; font-size:0.73rem;">
                                <?= htmlspecialchars($paket_label_short) ?>
                            </span>
                            <span class="meta-tag"><i class="ri-award-line"></i> <?= $active_prog ?> / 1 Program</span>
                            <?php if (!$is_verified): ?>
                                <span class="status-badge badge-rejected" style="padding:3px 10px; font-size:0.73rem;">
                                    <i class="ri-lock-2-line"></i> Terkunci (Menunggu ACC Instansi)
                                </span>
                            <?php elseif ($pending_order !== null): ?>
                                <span class="status-badge badge-pending" style="padding:3px 10px; font-size:0.73rem;">
                                    <i class="ri-time-fill"></i> Menunggu Konfirmasi Admin
                                </span>
                            <?php endif; ?>
                        </div>
                        <p><?= $is_verified ? htmlspecialchars($paket_hint) : 'Pemilihan paket layanan (Reguler / Unggulan) akan otomatis terbuka setelah Profil & Legalitas instansi Anda di-ACC oleh Admin SIMBA.' ?></p>
                    </div>
                </div>
                <?php if ($is_verified): ?>
                    <a href="paket_provider.php" class="btn <?= $paket_aktif === 'unggulan' ? 'btn-outline-purple' : 'btn-orange' ?>" style="white-space:nowrap;">
                        <i class="ri-vip-crown-line"></i>
                        <?= $paket_aktif === 'reguler' ? 'Upgrade ke Unggulan' : ($paket_aktif === 'unggulan' ? 'Detail Paket & Riwayat' : 'Lihat & Pilih Paket') ?>
                    </a>
                <?php else: ?>
                    <a href="<?= $locked_href ?>" class="btn btn-outline-purple btn-locked-action" style="white-space:nowrap;">
                        <i class="ri-lock-2-line"></i> Lihat &amp; Pilih Paket
                    </a>
                <?php endif; ?>
            </section>

            <!-- ================= RINGKASAN METRIK PROVIDER ================= -->
            <section class="summary-grid-five">
                <div class="summary-card card-purple-grad">
                    <div class="summary-icon"><i class="ri-award-fill"></i></div>
                    <div>
                        <span class="summary-label">Total Program</span>
                        <h3><?= $cnt_total_prog ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon icon-green"><i class="ri-global-line"></i></div>
                    <div>
                        <span class="summary-label">Tayang (Disetujui)</span>
                        <h3><?= $cnt_disetujui ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon icon-orange"><i class="ri-hourglass-2-fill"></i></div>
                    <div>
                        <span class="summary-label">Menunggu Review Admin</span>
                        <h3><?= $cnt_menunggu_rev ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon icon-purple"><i class="ri-group-fill"></i></div>
                    <div>
                        <span class="summary-label">Pelamar Masuk</span>
                        <h3><?= $cnt_pelamar ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon" style="background:#e0f2fe; color:#0369a1;"><i class="ri-user-star-fill"></i></div>
                    <div>
                        <span class="summary-label">Pelamar Lolos</span>
                        <h3><?= $cnt_pelamar_ok ?></h3>
                    </div>
                </div>
            </section>

            <!-- ================= STATUS PENGAJUAN PROGRAM BEASISWA SAYA ================= -->
            <section class="dash-section">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-award-fill"></i> Program Beasiswa &amp; Status Review Admin SIMBA</h2>
                        <p>Program yang Anda ajukan akan ditinjau oleh Admin SIMBA terlebih dahulu sebelum tayang di portal mahasiswa.</p>
                    </div>
                    <a href="<?= $is_verified ? 'kelola_beasiswa_provider.php' : $locked_href ?>" class="btn <?= $is_verified ? 'btn-orange' : 'btn-outline-purple btn-locked-action' ?>" style="padding: 9px 18px; font-size: 0.85rem;">
                        <i class="<?= $is_verified ? 'ri-add-line' : 'ri-lock-2-line' ?>"></i> Kelola &amp; Ajukan Program
                    </a>
                </div>

                <div class="table-card">
                    <?php if (count($list_program) > 0): ?>
                        <div class="table-responsive">
                            <table class="modern-table">
                                <thead>
                                    <tr>
                                        <th>Program Beasiswa</th>
                                        <th>Kuota &amp; Pelamar</th>
                                        <th>Deadline</th>
                                        <th>Status Review Admin SIMBA</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($list_program as $prog):
                                        $sr = strtolower(trim((string) ($prog['status_review'] ?? 'disetujui')));
                                        $sr_badge = 'badge-pending';
                                        $sr_icon  = 'ri-time-line';
                                        $sr_label = 'Menunggu Review Admin';
                                        if ($sr === 'disetujui') {
                                            $sr_badge = 'badge-approved';
                                            $sr_icon  = 'ri-checkbox-circle-line';
                                            $sr_label = 'Disetujui & Tayang';
                                        } elseif ($sr === 'ditolak') {
                                            $sr_badge = 'badge-rejected';
                                            $sr_icon  = 'ri-close-circle-line';
                                            $sr_label = 'Ditolak Admin';
                                        }
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($prog['nama_beasiswa']) ?></strong>
                                            <div style="font-size:0.78rem; color:var(--text-muted); margin-top:2px;">
                                                <?= htmlspecialchars($prog['jenjang'] ?? 'S1 / D3') ?> &bull; <?= htmlspecialchars($prog['jurusan'] ?? 'Semua Jurusan') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="kuota-pill"><?= (int) $prog['kuota'] ?> Kuota</span>
                                            <div style="font-size:0.78rem; color:var(--text-muted); margin-top:4px;">
                                                <?= (int) $prog['total_pelamar'] ?> pelamar masuk
                                            </div>
                                        </td>
                                        <td>
                                            <span class="deadline-pill">
                                                <?= !empty($prog['deadline']) ? date('d M Y', strtotime($prog['deadline'])) : '-' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge <?= $sr_badge ?>">
                                                <i class="<?= $sr_icon ?>"></i> <?= $sr_label ?>
                                            </span>
                                            <?php if (!empty($prog['catatan_review'])): ?>
                                                <div class="catatan-box">
                                                    <strong>Catatan Admin SIMBA:</strong> <?= htmlspecialchars($prog['catatan_review']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="<?= $is_verified ? ('seleksi_pendaftar_provider.php?id_beasiswa=' . (int) $prog['id_beasiswa']) : $locked_href ?>" class="doc-link" style="padding:6px 12px;">
                                                <i class="<?= $is_verified ? 'ri-user-search-line' : 'ri-lock-2-line' ?>"></i> Seleksi Pelamar
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="ri-award-line"></i>
                            <h4>Belum Ada Program Beasiswa Diajukan</h4>
                            <p style="margin-bottom:16px;">Lengkapi profil instansi terlebih dahulu lalu ajukan program beasiswa pertamamu beserta tahapan seleksinya.</p>
                            <a href="<?= $is_verified ? 'kelola_beasiswa_provider.php' : 'profil_provider.php' ?>" class="btn btn-orange">
                                <i class="<?= $is_verified ? 'ri-add-circle-line' : 'ri-shield-check-line' ?>"></i>
                                <?= $is_verified ? 'Ajukan Program Pertama' : ($verif_status === 'menunggu_verifikasi' ? 'Lihat Status Profil & Legalitas' : 'Lengkapi Profil Instansi') ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- ================= PELAMAR TERBARU MASUK KE PROGRAM PROVIDER ================= -->
            <section class="dash-section">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-user-received-2-fill"></i> Pelamar Terbaru Masuk</h2>
                        <p>Mahasiswa yang melamar ke program beasiswa Anda masuk langsung di sini untuk Anda seleksi secara mandiri.</p>
                    </div>
                    <a href="<?= $is_verified ? 'seleksi_pendaftar_provider.php' : $locked_href ?>" class="btn btn-outline-purple <?= !$is_verified ? 'btn-locked-action' : '' ?>" style="padding: 8px 16px; font-size: 0.85rem;">
                        <?= !$is_verified ? '<i class="ri-lock-2-line"></i> ' : '' ?>Kelola Semua Pelamar <i class="ri-arrow-right-line"></i>
                    </a>
                </div>

                <div class="table-card">
                    <?php if (count($list_pelamar) > 0): ?>
                        <div class="table-responsive">
                            <table class="modern-table">
                                <thead>
                                    <tr>
                                        <th>Mahasiswa</th>
                                        <th>Program Beasiswa</th>
                                        <th>IPK</th>
                                        <th>Status Seleksi</th>
                                        <th>Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($list_pelamar as $pel):
                                        $st = strtolower(trim((string) ($pel['status'] ?? 'menunggu')));
                                        $badge_cls = 'badge-pending';
                                        if ($st === 'diterima') $badge_cls = 'badge-approved';
                                        elseif ($st === 'revisi') $badge_cls = 'badge-revisi';
                                        elseif ($st === 'ditolak') $badge_cls = 'badge-rejected';
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($pel['nama_lengkap']) ?></strong>
                                            <div style="font-size:0.78rem; color:var(--text-muted);">
                                                <?= !empty($pel['nim']) ? 'NIM ' . htmlspecialchars($pel['nim']) . ' &bull; ' : '' ?>
                                                <?= !empty($pel['tanggal_daftar']) ? date('d M Y', strtotime($pel['tanggal_daftar'])) : '-' ?>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($pel['nama_beasiswa']) ?></td>
                                        <td><span class="ipk-tag"><?= number_format((float) ($pel['ipk'] ?? 0), 2) ?></span></td>
                                        <td>
                                            <span class="status-badge <?= $badge_cls ?>"><?= htmlspecialchars(ucfirst($st)) ?></span>
                                        </td>
                                        <td>
                                            <a href="screening_berkas.php?id=<?= (int) $pel['id_pendaftaran'] ?>" class="btn btn-orange" style="padding:6px 14px; font-size:0.8rem;">
                                                <i class="ri-file-search-line"></i> Review &amp; Seleksi
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="ri-user-search-line"></i>
                            <h4>Belum Ada Pelamar Masuk</h4>
                            <p>Setelah program beasiswamu disetujui Admin SIMBA dan tayang di portal, mahasiswa pendaftar akan otomatis muncul di sini.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <script>
        const dashBody      = document.getElementById('dashBody');
        const sidebar       = document.getElementById('sidebar');
        const collapseBtn   = document.getElementById('collapseBtn');
        const collapseIcon  = document.getElementById('collapseIcon');
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');

        if (collapseBtn) {
            collapseBtn.addEventListener('click', () => {
                if (window.innerWidth <= 820) {
                    sidebar.classList.remove('open');
                } else {
                    dashBody.classList.toggle('sidebar-collapsed');
                    collapseIcon.className = dashBody.classList.contains('sidebar-collapsed')
                        ? 'ri-sidebar-unfold-line'
                        : 'ri-sidebar-fold-line';
                }
            });
        }
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
        }
    </script>
    <script src="../assets/js/dashboard.js?v=<?= $js_dash_v ?>"></script>
</body>
</html>
