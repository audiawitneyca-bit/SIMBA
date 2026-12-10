<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$cur_role = $_SESSION['role'] ?? '';
if ($cur_role === 'admin') {
    header("Location: verifikasi_pendaftar.php?error=" . urlencode("Screening & seleksi pelamar dilakukan langsung oleh Provider Beasiswa terkait."));
    exit;
}
if ($cur_role !== 'provider') {
    header("Location: login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

$id_provider    = (int) $_SESSION['id_user'];

// Guard Anti-Akses URL Langsung sebelum instansi di-ACC Admin SIMBA
$verif = function_exists('simba_get_provider_verifikasi_status')
    ? simba_get_provider_verifikasi_status($conn, $id_provider)
    : ['status' => 'terverifikasi', 'is_verified' => true, 'catatan' => null, 'message' => ''];
if (empty($verif['is_verified'])) {
    header("Location: dashboard_provider.php?error=" . urlencode($verif['message']));
    exit;
}

$id_pendaftaran = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id_pendaftaran <= 0) {
    header("Location: seleksi_pendaftar_provider.php?error=" . urlencode("ID pendaftaran tidak valid."));
    exit;
}

// Cek kolom id_provider & tabel beasiswa_tahap secara defensif
$b_cols = [];
$res_bc = @mysqli_query($conn, "SHOW COLUMNS FROM beasiswa");
if ($res_bc) {
    while ($c = mysqli_fetch_assoc($res_bc)) {
        $b_cols[$c['Field']] = true;
    }
}
$has_id_provider = isset($b_cols['id_provider']);

$sql_data = "
    SELECT p.*,
           u.nama_lengkap, u.email, u.nim, u.universitas AS profil_universitas, u.jenjang, u.jurusan, u.ipk AS profil_ipk, u.semester AS profil_semester, u.no_hp AS profil_no_hp,
           b.nama_beasiswa, b.penyelenggara, b.jenjang AS beasiswa_jenjang, b.kuota, b.deadline"
    . ($has_id_provider ? ", b.id_provider" : "") . "
    FROM pendaftaran p
    JOIN users u ON p.id_user = u.id_user
    JOIN beasiswa b ON p.id_beasiswa = b.id_beasiswa
    WHERE p.id_pendaftaran = ?" . ($has_id_provider ? " AND b.id_provider = ?" : "");

$stmt = mysqli_prepare($conn, $sql_data);
if ($has_id_provider) {
    mysqli_stmt_bind_param($stmt, "ii", $id_pendaftaran, $id_provider);
} else {
    mysqli_stmt_bind_param($stmt, "i", $id_pendaftaran);
}
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$data) {
    header("Location: seleksi_pendaftar_provider.php?error=" . urlencode("Data pengajuan pendaftar tidak ditemukan atau bukan milik program Anda."));
    exit;
}

// Cari ID pengajuan sebelum & sesudah milik provider ini
$prev_id = null;
$next_id = null;
if ($has_id_provider) {
    $q_prev = mysqli_prepare($conn, "SELECT p.id_pendaftaran FROM pendaftaran p JOIN beasiswa b ON p.id_beasiswa = b.id_beasiswa WHERE b.id_provider = ? AND p.id_pendaftaran > ? ORDER BY p.id_pendaftaran ASC LIMIT 1");
    mysqli_stmt_bind_param($q_prev, "ii", $id_provider, $id_pendaftaran);
    mysqli_stmt_execute($q_prev);
    $row_prev = mysqli_fetch_assoc(mysqli_stmt_get_result($q_prev));
    if ($row_prev) $prev_id = (int) $row_prev['id_pendaftaran'];

    $q_next = mysqli_prepare($conn, "SELECT p.id_pendaftaran FROM pendaftaran p JOIN beasiswa b ON p.id_beasiswa = b.id_beasiswa WHERE b.id_provider = ? AND p.id_pendaftaran < ? ORDER BY p.id_pendaftaran DESC LIMIT 1");
    mysqli_stmt_bind_param($q_next, "ii", $id_provider, $id_pendaftaran);
    mysqli_stmt_execute($q_next);
    $row_next = mysqli_fetch_assoc(mysqli_stmt_get_result($q_next));
    if ($row_next) $next_id = (int) $row_next['id_pendaftaran'];
}

// Muat custom tahapan milik program beasiswa ini (fallback ke 5 tahap default SIMBA)
$custom_stages = [];
$res_tt = @mysqli_query($conn, "SHOW TABLES LIKE 'beasiswa_tahap'");
if ($res_tt && mysqli_num_rows($res_tt) > 0) {
    $qt = @mysqli_prepare($conn, "SELECT * FROM beasiswa_tahap WHERE id_beasiswa = ? ORDER BY urutan ASC, id_tahap ASC");
    if ($qt) {
        $bid_cur = (int) $data['id_beasiswa'];
        mysqli_stmt_bind_param($qt, "i", $bid_cur);
        if (@mysqli_stmt_execute($qt)) {
            $rt = mysqli_stmt_get_result($qt);
            while ($rt && ($tr = mysqli_fetch_assoc($rt))) {
                $custom_stages[] = $tr;
            }
        }
    }
}

$css_style_v = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v  = @filemtime('../assets/css/dashboard.css') ?: time();
$js_dash_v   = @filemtime('../assets/js/dashboard.js') ?: time();

// Ambil riwayat audit verifikasi (audit trail) secara defensif
$audit_logs = [];
if (function_exists('simba_get_log_verifikasi')) {
    $audit_logs = simba_get_log_verifikasi($conn, $id_pendaftaran);
}

// Bangun daftar tahapan dinamis: gunakan custom tahapan provider jika tersedia
$has_custom_stages = count($custom_stages) > 0;
if ($has_custom_stages) {
    $tahap_list = [];
    foreach ($custom_stages as $idx => $cs) {
        $key = 'tahap_' . (int) $cs['id_tahap'];
        $tahap_list[$key] = [
            'order'      => $idx + 1,
            'label'      => $cs['nama_tahap'],
            'short'      => $cs['nama_tahap'],
            'icon'       => ($idx === count($custom_stages) - 1) ? 'ri-megaphone-line' : 'ri-flag-2-line',
            'admin_desc' => !empty($cs['deskripsi_tahap']) ? $cs['deskripsi_tahap'] : (!empty($cs['jadwal']) ? 'Jadwal: ' . $cs['jadwal'] : 'Tahap seleksi program provider.'),
        ];
    }
    $raw_t     = trim((string) ($data['tahap_verifikasi'] ?? ''));
    $keys_list = array_keys($tahap_list);
    $cur_status = strtolower(trim($data['status'] ?? 'menunggu'));
    if ($cur_status === 'diterima' || $cur_status === 'ditolak') {
        $cur_tahap = end($keys_list);
    } elseif (isset($tahap_list[$raw_t])) {
        $cur_tahap = $raw_t;
    } elseif (isset($tahap_list['tahap_' . $raw_t])) {
        $cur_tahap = 'tahap_' . $raw_t;
    } else {
        $cur_tahap = $keys_list[0];
    }
    $cur_order  = $tahap_list[$cur_tahap]['order'];
    $cur_label  = $tahap_list[$cur_tahap]['label'];
    $cur_idx    = array_search($cur_tahap, $keys_list, true);
    $next_tahap = ($cur_idx !== false && isset($keys_list[$cur_idx + 1])) ? $keys_list[$cur_idx + 1] : null;
    $total_steps = max(2, count($tahap_list));
    $progress_pct = (($cur_order - 1) / ($total_steps - 1)) * 80;
} else {
    $tahap_list    = simba_get_tahap_list();
    $cur_status    = strtolower(trim($data['status'] ?? 'menunggu'));
    $cur_tahap     = simba_normalize_tahap($data['tahap_verifikasi'] ?? null, $cur_status);
    $cur_order     = simba_get_tahap_order($cur_tahap);
    $cur_label     = simba_get_tahap_label($cur_tahap);
    $next_tahap    = simba_get_next_tahap($cur_tahap);
    $progress_pct  = (($cur_order - 1) / 4) * 80;
}
$status_ktm    = strtolower(trim($data['status_ktm'] ?? 'menunggu'));
$status_trans  = strtolower(trim($data['status_transkrip'] ?? 'menunggu'));
$ktm_meta      = simba_doc_status_meta($status_ktm);
$trans_meta    = simba_doc_status_meta($status_trans);

// Modifier visual untuk tracker
$state_modifier = '';
$pill_modifier  = '';
$line_modifier  = '';
$pill_text      = 'Tahap: ' . $cur_label;
if ($cur_status === 'diterima') {
    $state_modifier = 'state-approved';
    $pill_modifier  = 'pill-approved';
    $line_modifier  = 'line-approved';
    $pill_text      = 'Hasil: Diterima';
} elseif ($cur_status === 'ditolak') {
    $state_modifier = 'state-rejected';
    $pill_modifier  = 'pill-rejected';
    $line_modifier  = 'line-rejected';
    $pill_text      = 'Hasil: Ditolak';
} elseif ($cur_status === 'revisi') {
    $state_modifier = 'state-revisi';
    $pill_modifier  = 'pill-revisi';
    $line_modifier  = 'line-revisi';
    $pill_text      = 'Perlu Revisi • ' . $cur_label;
}

// Helper kecil untuk cek ekstensi file dokumen
function simba_doc_type(?string $path): string {
    if (empty($path)) return 'none';
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) return 'image';
    if ($ext === 'pdf') return 'pdf';
    return 'other';
}

$ktm_path       = $data['file_ktm'] ?? '';
$trans_path     = $data['file_transkrip'] ?? '';
$pendukung_path = $data['file_pendukung'] ?? '';
$ktm_exists     = !empty($ktm_path) && file_exists(dirname(__DIR__) . '/' . $ktm_path);
$trans_exists   = !empty($trans_path) && file_exists(dirname(__DIR__) . '/' . $trans_path);
$pend_exists    = !empty($pendukung_path) && file_exists(dirname(__DIR__) . '/' . $pendukung_path);
$ktm_type       = $ktm_exists ? simba_doc_type($ktm_path) : 'none';
$trans_type     = $trans_exists ? simba_doc_type($trans_path) : 'none';
$pend_type      = $pend_exists ? simba_doc_type($pendukung_path) : 'none';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Screening Berkas &amp; Seleksi Pelamar — SIMBA Provider</title>
    <link rel="icon" type="image/png" href="../assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= $css_style_v ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= $css_dash_v ?>">
</head>
<body class="dash-body" id="dashBody">

    <!-- ================= FLOATING SIDEBAR ADMIN ================= -->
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
            <a href="dashboard_provider.php" class="menu-item" title="Ringkasan Provider">
                <i class="ri-pie-chart-2-line"></i>
                <span class="sidebar-text">Ringkasan</span>
            </a>
            <a href="profil_provider.php" class="menu-item" title="Profil & Legalitas Instansi">
                <i class="ri-shield-check-line"></i>
                <span class="sidebar-text">Profil &amp; Legalitas</span>
            </a>
            <?php if (!empty($verif['is_verified'])): ?>
                <a href="paket_provider.php" class="menu-item" title="Paket & Layanan Instansi">
                    <i class="ri-vip-crown-line"></i>
                    <span class="sidebar-text">Paket &amp; Layanan</span>
                </a>
                <a href="kelola_beasiswa_provider.php" class="menu-item" title="Program Beasiswa">
                    <i class="ri-award-line"></i>
                    <span class="sidebar-text">Program Beasiswa</span>
                </a>
                <a href="seleksi_pendaftar_provider.php" class="menu-item active" title="Seleksi Pendaftar">
                    <i class="ri-user-search-line"></i>
                    <span class="sidebar-text">Seleksi Pendaftar</span>
                </a>
                <a href="cetak_rekap.php" class="menu-item" title="Rekap Penerima">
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

    <!-- ================= KONTEN UTAMA SCREENING ADMIN ================= -->
    <main class="dash-main">
        <header class="dash-topbar">
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn"><i class="ri-menu-2-line"></i></button>
                <div>
                    <h1>Screening Berkas & Tahapan Verifikasi</h1>
                    <p>Tinjau dokumen unggahan <strong><?= htmlspecialchars($data['nama_lengkap']) ?></strong> dan perbarui progres tahapan seleksinya.</p>
                </div>
            </div>
            <div class="topbar-right applicant-nav-bar">
                <?php if ($prev_id): ?>
                    <a href="screening_berkas.php?id=<?= $prev_id ?>" class="btn btn-outline-purple" style="padding: 8px 14px; font-size: 0.82rem;" title="Pengajuan lebih baru">
                        <i class="ri-arrow-left-s-line"></i> Sebelumnya
                    </a>
                <?php endif; ?>
                <?php if ($next_id): ?>
                    <a href="screening_berkas.php?id=<?= $next_id ?>" class="btn btn-outline-purple" style="padding: 8px 14px; font-size: 0.82rem;" title="Pengajuan berikutnya">
                        Berikutnya <i class="ri-arrow-right-s-line"></i>
                    </a>
                <?php endif; ?>
                <a href="seleksi_pendaftar_provider.php" class="btn btn-outline-purple" style="padding: 8px 16px; font-size: 0.84rem;">
                    <i class="ri-arrow-left-line"></i> Daftar Pelamar
                </a>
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

            <!-- ================= PREVIEW LIVE TRACKER TAHAPAN VERIFIKASI ================= -->
            <section class="status-tracker-card">
                <div class="tracker-header">
                    <div>
                        <span class="tracker-eyebrow">PROGRES VERIFIKASI PENDAFTAR #<?= (int) $data['id_pendaftaran'] ?></span>
                        <h2 class="tracker-title"><?= htmlspecialchars($data['nama_lengkap']) ?> — <?= htmlspecialchars($data['nama_beasiswa']) ?></h2>
                        <div class="tracker-meta">
                            <span><i class="ri-mail-line"></i> <?= htmlspecialchars($data['email']) ?></span>
                            <?php if (!empty($data['nim'])): ?>
                                <span><i class="ri-id-card-line"></i> NIM: <?= htmlspecialchars($data['nim']) ?></span>
                            <?php endif; ?>
                            <span><i class="ri-calendar-event-line"></i> Didaftar: <?= !empty($data['tanggal_daftar']) ? date('d M Y, H:i', strtotime($data['tanggal_daftar'])) : '-' ?></span>
                        </div>
                    </div>
                    <span class="tracker-stage-pill <?= $pill_modifier ?>">
                        <i class="ri-shield-check-line"></i> <?= htmlspecialchars($pill_text) ?>
                    </span>
                </div>

                <?php
                    $step_count = max(2, count($tahap_list));
                    $step_progress = max(0, min(1, ($cur_order - 1) / ($step_count - 1)));
                ?>
                <div class="tracker-stepper" style="--step-count: <?= $step_count ?>; --step-progress: <?= number_format($step_progress, 4, '.', '') ?>;">
                    <div class="tracker-progress-line <?= $line_modifier ?>"></div>
                    <?php foreach ($tahap_list as $key => $t):
                        $order = $t['order'];
                        $step_class = '';
                        if ($order < $cur_order) $step_class = 'is-done';
                        elseif ($order === $cur_order) $step_class = 'is-active ' . $state_modifier;
                    ?>
                        <div class="tracker-step <?= $step_class ?>">
                            <div class="step-node">
                                <?php if ($order < $cur_order): ?>
                                    <i class="ri-check-line"></i>
                                <?php elseif ($order === $cur_order): ?>
                                    <i class="<?= $t['icon'] ?>"></i>
                                <?php else: ?>
                                    <span class="inner-dot"></span>
                                <?php endif; ?>
                            </div>
                            <span class="step-label"><?= htmlspecialchars($t['short']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- ================= PROFIL AKADEMIK PENDAFTAR (FULL WIDTH 4 KOLOM PADAT) ================= -->
            <section class="screening-panel" style="margin-top: 20px;">
                <div class="screening-panel-title">
                    <h3><i class="ri-user-3-fill"></i> Profil Akademik Pendaftar</h3>
                    <span class="ipk-tag">IPK <?= number_format((float)($data['ipk'] ?? 0), 2) ?></span>
                </div>

                <div class="applicant-meta-grid-wide">
                    <div class="applicant-meta-item">
                        <span>Nama Lengkap</span>
                        <strong><?= htmlspecialchars($data['nama_lengkap']) ?></strong>
                    </div>
                    <div class="applicant-meta-item">
                        <span>NIM</span>
                        <strong><?= htmlspecialchars($data['nim'] ?: '-') ?></strong>
                    </div>
                    <div class="applicant-meta-item">
                        <span>Asal Universitas</span>
                        <strong><?= htmlspecialchars($data['universitas'] ?: ($data['profil_universitas'] ?? '-')) ?></strong>
                    </div>
                    <div class="applicant-meta-item">
                        <span>Jenjang &amp; Jurusan</span>
                        <strong><?= htmlspecialchars(trim(($data['jenjang'] ?? '') . ' ' . ($data['jurusan'] ?? '')) ?: '-') ?></strong>
                    </div>
                    <div class="applicant-meta-item">
                        <span>IPK Profil / Diajukan</span>
                        <strong>
                            <?= ($data['profil_ipk'] !== null && $data['profil_ipk'] !== '') ? number_format((float)$data['profil_ipk'], 2) : '-' ?>
                            / <?= number_format((float)($data['ipk'] ?? 0), 2) ?>
                        </strong>
                    </div>
                    <div class="applicant-meta-item">
                        <span>Semester</span>
                        <strong><?= !empty($data['semester'] ?? $data['profil_semester'] ?? '') ? 'Semester ' . htmlspecialchars((string)($data['semester'] ?? $data['profil_semester'])) : '-' ?></strong>
                    </div>
                    <div class="applicant-meta-item">
                        <span>No. HP / WhatsApp</span>
                        <strong><?= htmlspecialchars($data['no_hp'] ?? $data['profil_no_hp'] ?? '-') ?></strong>
                    </div>
                    <div class="applicant-meta-item">
                        <span>Email Mahasiswa</span>
                        <strong><?= htmlspecialchars($data['email'] ?: '-') ?></strong>
                    </div>
                </div>

                <div class="applicant-meta-item">
                    <span>Alasan &amp; Motivasi Mendaftar</span>
                    <p style="font-size:0.86rem; color:var(--text-dark); margin-top:6px; line-height:1.55;">
                        <?= !empty($data['alasan_mendaftar']) ? nl2br(htmlspecialchars($data['alasan_mendaftar'])) : '<em style="color:var(--text-muted);">Tidak ada alasan tertulis.</em>' ?>
                    </p>
                </div>
            </section>

            <!-- ================= WORKSPACE SCREENING 2 KOLOM (PROVIDER) ================= -->
            <form action="../provider/proses_seleksi_provider.php" method="POST" id="screeningForm">
                <input type="hidden" name="id_pendaftaran" value="<?= (int) $data['id_pendaftaran'] ?>">
                <input type="hidden" name="from_screening" value="1">

                <div class="screening-workspace">
                    <!-- KOLOM KIRI: PREVIEW & SCREENING DOKUMEN -->
                    <div>
                        <!-- PANEL 1: SCREENING KTM -->
                        <div class="screening-panel">
                            <div class="screening-panel-title">
                                <h3><i class="ri-id-card-fill"></i> 1. Screening Dokumen KTM</h3>
                                <span class="doc-status-badge <?= $ktm_meta['class'] ?>">
                                    <i class="<?= $ktm_meta['icon'] ?>"></i> <?= htmlspecialchars($ktm_meta['label']) ?>
                                </span>
                            </div>

                            <div class="doc-preview-frame <?= $ktm_type === 'none' ? 'is-empty' : '' ?>">
                                <?php if ($ktm_type === 'image'): ?>
                                    <img src="../<?= htmlspecialchars($ktm_path) ?>"
                                         alt="Preview KTM <?= htmlspecialchars($data['nama_lengkap']) ?>"
                                         class="zoomable-doc-img"
                                         data-full="../<?= htmlspecialchars($ktm_path) ?>"
                                         title="Klik untuk memperbesar gambar">
                                <?php elseif ($ktm_type === 'pdf'): ?>
                                    <iframe src="../<?= htmlspecialchars($ktm_path) ?>" title="Preview PDF KTM"></iframe>
                                <?php else: ?>
                                    <div class="doc-preview-empty">
                                        <i class="ri-file-warning-line"></i>
                                        <p><strong>File KTM belum tersedia</strong></p>
                                        <span style="font-size:0.82rem;">
                                            <?= !empty($ktm_path) ? 'Berkas tercatat di database (' . htmlspecialchars(basename($ktm_path)) . ') tetapi file fisik tidak ditemukan di folder uploads.' : 'Mahasiswa belum mengunggah file KTM.' ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if ($ktm_exists): ?>
                                <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px;">
                                    <a href="../<?= htmlspecialchars($ktm_path) ?>" target="_blank" class="doc-link" style="padding:7px 14px;">
                                        <i class="ri-external-link-line"></i> Buka Tab Baru
                                    </a>
                                    <a href="../<?= htmlspecialchars($ktm_path) ?>" download class="doc-link" style="padding:7px 14px;">
                                        <i class="ri-download-2-line"></i> Unduh KTM
                                    </a>
                                </div>
                            <?php endif; ?>

                            <label style="display:block; font-size:0.83rem; font-weight:700; color:var(--purple-dark); margin-bottom:8px;">Hasil Screening KTM</label>
                            <div class="doc-decision-pills">
                                <label class="doc-radio-pill pill-wait">
                                    <input type="radio" name="status_ktm" value="menunggu" <?= $status_ktm === 'menunggu' ? 'checked' : '' ?>>
                                    <span><i class="ri-time-line"></i> Menunggu</span>
                                </label>
                                <label class="doc-radio-pill pill-ok">
                                    <input type="radio" name="status_ktm" value="sesuai" <?= $status_ktm === 'sesuai' ? 'checked' : '' ?>>
                                    <span><i class="ri-check-line"></i> Sesuai</span>
                                </label>
                                <label class="doc-radio-pill pill-revisi">
                                    <input type="radio" name="status_ktm" value="revisi" <?= $status_ktm === 'revisi' ? 'checked' : '' ?>>
                                    <span><i class="ri-edit-line"></i> Revisi</span>
                                </label>
                                <label class="doc-radio-pill pill-invalid">
                                    <input type="radio" name="status_ktm" value="tidak_valid" <?= $status_ktm === 'tidak_valid' ? 'checked' : '' ?>>
                                    <span><i class="ri-close-line"></i> Tidak Valid</span>
                                </label>
                            </div>

                            <div class="dash-form-group" style="margin-bottom:0;">
                                <input type="text" name="catatan_ktm" class="dash-input"
                                       value="<?= htmlspecialchars($data['catatan_ktm'] ?? '') ?>"
                                       placeholder="Catatan screening KTM (opsional, misal: Foto KTM jelas & sesuai NIM)">
                            </div>
                        </div>

                        <!-- PANEL 2: SCREENING TRANSKRIP NILAI -->
                        <div class="screening-panel">
                            <div class="screening-panel-title">
                                <h3><i class="ri-file-text-fill"></i> 2. Screening Transkrip Nilai</h3>
                                <span class="doc-status-badge <?= $trans_meta['class'] ?>">
                                    <i class="<?= $trans_meta['icon'] ?>"></i> <?= htmlspecialchars($trans_meta['label']) ?>
                                </span>
                            </div>

                            <div class="doc-preview-frame <?= $trans_type === 'none' ? 'is-empty' : '' ?>">
                                <?php if ($trans_type === 'image'): ?>
                                    <img src="../<?= htmlspecialchars($trans_path) ?>"
                                         alt="Preview Transkrip <?= htmlspecialchars($data['nama_lengkap']) ?>"
                                         class="zoomable-doc-img"
                                         data-full="../<?= htmlspecialchars($trans_path) ?>"
                                         title="Klik untuk memperbesar gambar">
                                <?php elseif ($trans_type === 'pdf'): ?>
                                    <iframe src="../<?= htmlspecialchars($trans_path) ?>" title="Preview PDF Transkrip"></iframe>
                                <?php else: ?>
                                    <div class="doc-preview-empty">
                                        <i class="ri-file-warning-line"></i>
                                        <p><strong>File Transkrip Nilai belum tersedia</strong></p>
                                        <span style="font-size:0.82rem;">
                                            <?= !empty($trans_path) ? 'Berkas tercatat di database (' . htmlspecialchars(basename($trans_path)) . ') tetapi file fisik tidak ditemukan di folder uploads.' : 'Mahasiswa belum mengunggah file Transkrip Nilai.' ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if ($trans_exists): ?>
                                <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px;">
                                    <a href="../<?= htmlspecialchars($trans_path) ?>" target="_blank" class="doc-link" style="padding:7px 14px;">
                                        <i class="ri-external-link-line"></i> Buka Tab Baru
                                    </a>
                                    <a href="../<?= htmlspecialchars($trans_path) ?>" download class="doc-link" style="padding:7px 14px;">
                                        <i class="ri-download-2-line"></i> Unduh Transkrip
                                    </a>
                                </div>
                            <?php endif; ?>

                            <label style="display:block; font-size:0.83rem; font-weight:700; color:var(--purple-dark); margin-bottom:8px;">Hasil Screening Transkrip Nilai</label>
                            <div class="doc-decision-pills">
                                <label class="doc-radio-pill pill-wait">
                                    <input type="radio" name="status_transkrip" value="menunggu" <?= $status_trans === 'menunggu' ? 'checked' : '' ?>>
                                    <span><i class="ri-time-line"></i> Menunggu</span>
                                </label>
                                <label class="doc-radio-pill pill-ok">
                                    <input type="radio" name="status_transkrip" value="sesuai" <?= $status_trans === 'sesuai' ? 'checked' : '' ?>>
                                    <span><i class="ri-check-line"></i> Sesuai</span>
                                </label>
                                <label class="doc-radio-pill pill-revisi">
                                    <input type="radio" name="status_transkrip" value="revisi" <?= $status_trans === 'revisi' ? 'checked' : '' ?>>
                                    <span><i class="ri-edit-line"></i> Revisi</span>
                                </label>
                                <label class="doc-radio-pill pill-invalid">
                                    <input type="radio" name="status_transkrip" value="tidak_valid" <?= $status_trans === 'tidak_valid' ? 'checked' : '' ?>>
                                    <span><i class="ri-close-line"></i> Tidak Valid</span>
                                </label>
                            </div>

                            <div class="dash-form-group" style="margin-bottom:0;">
                                <input type="text" name="catatan_transkrip" class="dash-input"
                                       value="<?= htmlspecialchars($data['catatan_transkrip'] ?? '') ?>"
                                       placeholder="Catatan screening Transkrip (opsional, misal: IPK sesuai dengan formulir)">
                            </div>
                        </div>

                        <?php if (!empty($pendukung_path)): ?>
                            <!-- PANEL 3: DOKUMEN PENDUKUNG (CV / SERTIFIKAT / SKTM) -->
                            <div class="screening-panel">
                                <div class="screening-panel-title">
                                    <h3><i class="ri-attachment-2"></i> 3. Dokumen Pendukung (Opsional)</h3>
                                    <span class="doc-status-badge doc-status-ok"><i class="ri-file-check-line"></i> Terlampir</span>
                                </div>

                                <div class="doc-preview-frame <?= $pend_type === 'none' ? 'is-empty' : '' ?>">
                                    <?php if ($pend_type === 'image'): ?>
                                        <img src="../<?= htmlspecialchars($pendukung_path) ?>"
                                             alt="Preview Dokumen Pendukung"
                                             class="zoomable-doc-img"
                                             data-full="../<?= htmlspecialchars($pendukung_path) ?>"
                                             title="Klik untuk memperbesar gambar">
                                    <?php elseif ($pend_type === 'pdf'): ?>
                                        <iframe src="../<?= htmlspecialchars($pendukung_path) ?>" title="Preview PDF Dokumen Pendukung"></iframe>
                                    <?php else: ?>
                                        <div class="doc-preview-empty">
                                            <i class="ri-file-warning-line"></i>
                                            <p><strong>File fisik tidak ditemukan</strong></p>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <?php if ($pend_exists): ?>
                                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                        <a href="../<?= htmlspecialchars($pendukung_path) ?>" target="_blank" class="doc-link" style="padding:7px 14px;">
                                            <i class="ri-external-link-line"></i> Buka Tab Baru
                                        </a>
                                        <a href="../<?= htmlspecialchars($pendukung_path) ?>" download class="doc-link" style="padding:7px 14px;">
                                            <i class="ri-download-2-line"></i> Unduh Berkas
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- KOLOM KANAN: KONTROL TAHAPAN VERIFIKASI & AUDIT TRAIL (SEIMBANG) -->
                    <div class="screening-sticky-col">
                        <!-- PANEL TAHAPAN VERIFIKASI & KEPUTUSAN -->
                        <div class="screening-panel">
                            <div class="screening-panel-title">
                                <h3><i class="ri-flow-chart"></i> Tahapan Verifikasi & Keputusan</h3>
                            </div>

                            <div class="dash-form-group">
                                <label>Pilih Tahap Verifikasi Saat Ini</label>
                                <div class="stage-selector-list" id="stageSelectorList">
                                    <?php foreach ($tahap_list as $key => $t):
                                        if (!$has_custom_stages && $key === 'pendaftaran') continue;
                                        $checked = ($cur_tahap === $key);
                                    ?>
                                        <label class="stage-option-card <?= $checked ? 'selected' : '' ?>">
                                            <input type="radio" name="tahap_verifikasi" value="<?= htmlspecialchars($key) ?>" <?= $checked ? 'checked' : '' ?>>
                                            <div>
                                                <strong>Tahap <?= $t['order'] ?>: <?= htmlspecialchars($t['label']) ?></strong>
                                                <small><?= htmlspecialchars($t['admin_desc']) ?></small>
                                            </div>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="dash-form-group">
                                <label for="screenStatus">Status Seleksi</label>
                                <select name="status" id="screenStatus" class="dash-select" required>
                                    <option value="menunggu" <?= $cur_status === 'menunggu' ? 'selected' : '' ?>>Dalam Proses / Menunggu (Lanjut Tahap)</option>
                                    <option value="revisi" <?= $cur_status === 'revisi' ? 'selected' : '' ?>>Revisi (Minta Mahasiswa Perbaiki Berkas)</option>
                                    <option value="diterima" <?= $cur_status === 'diterima' ? 'selected' : '' ?>>Diterima (Lolos Seleksi — Pengumuman)</option>
                                    <option value="ditolak" <?= $cur_status === 'ditolak' ? 'selected' : '' ?>>Ditolak (Tidak Lolos — Pengumuman)</option>
                                </select>
                                <span class="file-hint" id="statusSyncHint">
                                    Jika memilih <strong>Diterima</strong> atau <strong>Ditolak</strong>, tahap otomatis diatur ke <strong>Pengumuman</strong>.
                                </span>
                            </div>

                            <div class="dash-form-group">
                                <label for="screenCatatan">Catatan Admin / Informasi Proses untuk Mahasiswa</label>
                                <textarea name="catatan_admin" id="screenCatatan" rows="3" class="dash-textarea"
                                          placeholder="Contoh: Berkas KTM & Transkrip telah sesuai, lanjut ke tahap Verifikasi Akademik."><?= htmlspecialchars($data['catatan_admin'] ?? '') ?></textarea>
                                <span class="file-hint">Catatan ini langsung tampil pada halaman Monitoring Status mahasiswa.</span>
                            </div>

                            <div style="display:flex; flex-direction:column; gap:10px; margin-top:18px;">
                                <button type="submit" class="btn btn-orange w-100">
                                    <i class="ri-save-3-line"></i> Simpan Hasil Screening & Tahapan
                                </button>

                                <?php if ($next_tahap && !in_array($cur_status, ['diterima', 'ditolak'], true)): ?>
                                    <button type="button" class="btn btn-cyan w-100" id="advanceStageBtn"
                                            data-next="<?= htmlspecialchars($next_tahap) ?>">
                                        <i class="ri-arrow-right-circle-line"></i>
                                        Loloskan ke <?= htmlspecialchars($tahap_list[$next_tahap]['label'] ?? simba_get_tahap_label($next_tahap)) ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- ================= RIWAYAT PERUBAHAN TAHAP & KEPUTUSAN (AUDIT TRAIL) ================= -->
                        <div class="screening-panel audit-trail-card">
                            <div class="screening-panel-title">
                                <h3><i class="ri-history-line"></i> Riwayat Perubahan Tahap &amp; Keputusan</h3>
                                <span class="audit-count-pill">
                                    <i class="ri-shield-check-line"></i> <?= count($audit_logs) ?> Log Audit
                                </span>
                            </div>

                            <?php if (count($audit_logs) > 0): ?>
                                <div class="audit-timeline">
                                    <?php foreach ($audit_logs as $idx => $log):
                                        $st_before   = strtolower(trim((string) ($log['status_sebelum'] ?? '')));
                                        $st_after    = strtolower(trim((string) ($log['status_sesudah'] ?? 'menunggu')));
                                        $th_before   = trim((string) ($log['tahap_sebelum'] ?? ''));
                                        $th_after    = trim((string) ($log['tahap_sesudah'] ?? 'screening'));
                                        $lbl_before  = $th_before !== '' ? simba_get_tahap_label($th_before) : '';
                                        $lbl_after   = simba_get_tahap_label($th_after);
                                        $waktu_log   = !empty($log['created_at']) ? date('d M Y, H:i', strtotime($log['created_at'])) . ' WIB' : '-';
                                        $verifikator = !empty($log['nama_admin']) ? $log['nama_admin'] : 'Admin Verifikator';

                                        $dot_cls = 'dot-pending';
                                        $st_cls  = 'audit-status-pending';
                                        $st_icon = 'ri-time-fill';
                                        if ($st_after === 'diterima') {
                                            $dot_cls = 'dot-approved';
                                            $st_cls  = 'audit-status-approved';
                                            $st_icon = 'ri-checkbox-circle-fill';
                                        } elseif ($st_after === 'ditolak') {
                                            $dot_cls = 'dot-rejected';
                                            $st_cls  = 'audit-status-rejected';
                                            $st_icon = 'ri-close-circle-fill';
                                        } elseif ($st_after === 'revisi') {
                                            $dot_cls = 'dot-revisi';
                                            $st_cls  = 'audit-status-revisi';
                                            $st_icon = 'ri-edit-circle-fill';
                                        }
                                    ?>
                                        <div class="audit-item <?= $idx === 0 ? 'is-latest' : '' ?>">
                                            <span class="audit-dot <?= $dot_cls ?>"></span>
                                            <div class="audit-card-body">
                                                <div class="audit-meta-row">
                                                    <span class="audit-time">
                                                        <i class="ri-calendar-schedule-line"></i> <?= htmlspecialchars($waktu_log) ?>
                                                    </span>
                                                    <span class="audit-actor">
                                                        <i class="ri-admin-line"></i> <?= htmlspecialchars($verifikator) ?>
                                                    </span>
                                                </div>

                                                <div class="audit-changes-row">
                                                    <div class="audit-stage-flow">
                                                        <i class="ri-flag-2-line"></i>
                                                        <?php if ($lbl_before !== '' && $lbl_before !== $lbl_after): ?>
                                                            <span class="audit-before"><?= htmlspecialchars($lbl_before) ?></span>
                                                            <i class="ri-arrow-right-line audit-arrow"></i>
                                                        <?php endif; ?>
                                                        <strong class="audit-after"><?= htmlspecialchars($lbl_after) ?></strong>
                                                    </div>

                                                    <div class="audit-status-flow">
                                                        <?php if ($st_before !== '' && $st_before !== $st_after): ?>
                                                            <span class="audit-status-chip audit-status-muted"><?= htmlspecialchars(ucfirst($st_before)) ?></span>
                                                            <i class="ri-arrow-right-line audit-arrow"></i>
                                                        <?php endif; ?>
                                                        <span class="audit-status-chip <?= $st_cls ?>">
                                                            <i class="<?= $st_icon ?>"></i> <?= htmlspecialchars(ucfirst($st_after)) ?>
                                                        </span>
                                                    </div>
                                                </div>

                                                <?php if (!empty($log['catatan'])): ?>
                                                    <div class="audit-note">
                                                        <i class="ri-chat-3-line"></i>
                                                        <div><?= nl2br(htmlspecialchars($log['catatan'])) ?></div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="audit-empty">
                                    <i class="ri-file-history-line"></i>
                                    <div>
                                        <strong>Belum Ada Catatan Audit Verifikasi</strong>
                                        <p>Perubahan tahapan, status seleksi, maupun catatan yang disimpan pada pengajuan ini akan otomatis tercatat sebagai jejak audit di sini.</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <!-- ================= LIGHTBOX ZOOM DOKUMEN GAMBAR ================= -->
    <div class="lightbox-backdrop" id="docLightbox">
        <div class="lightbox-content">
            <button type="button" class="lightbox-close" id="closeDocLightbox" aria-label="Tutup Preview">
                <i class="ri-close-line"></i>
            </button>
            <img src="" alt="Perbesar Dokumen" id="lightboxImg">
        </div>
    </div>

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

        // Highlight stage cards saat dipilih
        const stageCards   = document.querySelectorAll('.stage-option-card');
        const statusSelect = document.getElementById('screenStatus');
        const hintEl       = document.getElementById('statusSyncHint');

        function refreshStageCards() {
            stageCards.forEach(card => {
                const radio = card.querySelector('input[type="radio"]');
                card.classList.toggle('selected', radio && radio.checked);
            });
        }

        stageCards.forEach(card => {
            const radio = card.querySelector('input[type="radio"]');
            if (radio) {
                radio.addEventListener('change', refreshStageCards);
            }
        });

        // Otomatis arahkan tahap ke Pengumuman saat status Diterima/Ditolak
        if (statusSelect) {
            statusSelect.addEventListener('change', () => {
                const val = statusSelect.value;
                if (val === 'diterima' || val === 'ditolak') {
                    const pengumumanRadio = document.querySelector('input[name="tahap_verifikasi"][value="pengumuman"]');
                    if (pengumumanRadio) {
                        pengumumanRadio.checked = true;
                        refreshStageCards();
                    }
                }
            });
        }

        // Beri petunjuk otomatis jika salah satu dokumen ditandai Revisi / Tidak Valid
        document.querySelectorAll('input[name="status_ktm"], input[name="status_transkrip"]').forEach(r => {
            r.addEventListener('change', () => {
                const ktmVal   = document.querySelector('input[name="status_ktm"]:checked')?.value || 'menunggu';
                const transVal = document.querySelector('input[name="status_transkrip"]:checked')?.value || 'menunggu';
                if (ktmVal === 'revisi' || ktmVal === 'tidak_valid' || transVal === 'revisi' || transVal === 'tidak_valid') {
                    hintEl.innerHTML = '<strong style="color:#b45309;">Tips:</strong> Ada dokumen berstatus Revisi/Tidak Valid. Kamu dapat mengubah Status Seleksi ke <strong>Revisi</strong> agar mahasiswa mengunggah ulang berkas.';
                } else {
                    hintEl.innerHTML = 'Jika memilih <strong>Diterima</strong> atau <strong>Ditolak</strong>, tahap otomatis diatur ke <strong>Pengumuman</strong>.';
                }
            });
        });

        // Tombol cepat Loloskan ke Tahap Berikutnya
        const advanceBtn = document.getElementById('advanceStageBtn');
        if (advanceBtn) {
            advanceBtn.addEventListener('click', () => {
                const nextKey = advanceBtn.dataset.next;
                const nextRadio = document.querySelector('input[name="tahap_verifikasi"][value="' + nextKey + '"]');
                if (nextRadio) {
                    nextRadio.checked = true;
                    refreshStageCards();
                }
                if (statusSelect && statusSelect.value === 'revisi') {
                    statusSelect.value = 'menunggu';
                }
                document.getElementById('screeningForm').submit();
            });
        }
        // Lightbox Zoom Preview Gambar Dokumen
        const docLightbox      = document.getElementById('docLightbox');
        const lightboxImg      = document.getElementById('lightboxImg');
        const closeDocLightbox = document.getElementById('closeDocLightbox');

        document.querySelectorAll('.zoomable-doc-img').forEach(img => {
            img.addEventListener('click', () => {
                lightboxImg.src = img.dataset.full || img.src;
                docLightbox.classList.add('show');
            });
        });

        if (closeDocLightbox) {
            closeDocLightbox.addEventListener('click', () => docLightbox.classList.remove('show'));
        }
        if (docLightbox) {
            docLightbox.addEventListener('click', (e) => {
                if (e.target === docLightbox) docLightbox.classList.remove('show');
            });
        }
    </script>
    <script src="../assets/js/dashboard.js?v=<?= $js_dash_v ?>"></script>
</body>
</html>
