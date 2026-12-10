<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'pendaftar') {
    header("Location: login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

$id_user = (int) $_SESSION['id_user'];

// Ambil profil singkat user
$stmt_user = mysqli_prepare($conn, "SELECT nama_lengkap, email, nim, universitas, jenjang, jurusan, ipk FROM users WHERE id_user = ?");
mysqli_stmt_bind_param($stmt_user, "i", $id_user);
mysqli_stmt_execute($stmt_user);
$profil_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_user)) ?: [
    'nama_lengkap' => $_SESSION['nama'] ?? 'Mahasiswa',
    'nim'          => '',
    'universitas'  => '',
];

// Ambil semua riwayat pendaftaran mahasiswa ini
$stmt_riwayat = mysqli_prepare($conn, "
    SELECT p.*, b.nama_beasiswa, b.penyelenggara, b.jenjang AS beasiswa_jenjang, b.deadline
    FROM pendaftaran p
    JOIN beasiswa b ON p.id_beasiswa = b.id_beasiswa
    WHERE p.id_user = ?
    ORDER BY p.id_pendaftaran DESC
");
mysqli_stmt_bind_param($stmt_riwayat, "i", $id_user);
mysqli_stmt_execute($stmt_riwayat);
$res_riwayat = mysqli_stmt_get_result($stmt_riwayat);

$list_riwayat = [];
$total_revisi = 0;
while ($row = mysqli_fetch_assoc($res_riwayat)) {
    $list_riwayat[] = $row;
    if (strtolower($row['status'] ?? '') === 'revisi') {
        $total_revisi++;
    }
}

// Tentukan pengajuan yang sedang dipantau (?id=...)
$selected_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$active_app  = null;
if (count($list_riwayat) > 0) {
    if ($selected_id > 0) {
        foreach ($list_riwayat as $item) {
            if ((int) $item['id_pendaftaran'] === $selected_id) {
                $active_app = $item;
                break;
            }
        }
    }
    if (!$active_app) {
        $active_app = $list_riwayat[0];
    }
}

$tahap_list  = simba_get_tahap_list();
$css_style_v = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v  = @filemtime('../assets/css/dashboard.css') ?: time();
$js_dash_v   = @filemtime('../assets/js/dashboard.js') ?: time();

// Siapkan variabel visual jika ada pengajuan aktif
$active_tahap      = 'screening';
$active_order      = 2;
$active_status     = 'menunggu';
$state_modifier    = '';
$pill_modifier     = '';
$line_modifier     = '';
$info_modifier     = '';
$pill_text         = '';
$progress_pct      = 20;
$info_proses_text  = '';
$ktm_meta          = simba_doc_status_meta('menunggu');
$transkrip_meta    = simba_doc_status_meta('menunggu');
$audit_logs        = [];

if ($active_app) {
    $active_status = strtolower(trim($active_app['status'] ?? 'menunggu'));

    // Cek apakah program beasiswa ini memiliki Custom Tahapan dari Provider
    $custom_stages = [];
    $res_tt = @mysqli_query($conn, "SHOW TABLES LIKE 'beasiswa_tahap'");
    if ($res_tt && mysqli_num_rows($res_tt) > 0) {
        $qt = @mysqli_prepare($conn, "SELECT * FROM beasiswa_tahap WHERE id_beasiswa = ? ORDER BY urutan ASC, id_tahap ASC");
        if ($qt) {
            $bid_act = (int) $active_app['id_beasiswa'];
            mysqli_stmt_bind_param($qt, "i", $bid_act);
            if (@mysqli_stmt_execute($qt)) {
                $rt = mysqli_stmt_get_result($qt);
                while ($rt && ($tr = mysqli_fetch_assoc($rt))) {
                    $custom_stages[] = $tr;
                }
            }
        }
    }

    if (count($custom_stages) > 0) {
        $tahap_list = [];
        foreach ($custom_stages as $idx => $cs) {
            $k = 'tahap_' . (int) $cs['id_tahap'];
            $tahap_list[$k] = [
                'order'     => $idx + 1,
                'label'     => $cs['nama_tahap'],
                'short'     => $cs['nama_tahap'],
                'icon'      => ($idx === count($custom_stages) - 1) ? 'ri-megaphone-line' : 'ri-flag-2-line',
                'user_info' => !empty($cs['deskripsi_tahap']) ? $cs['deskripsi_tahap'] : 'Pengajuanmu saat ini berada pada tahap ' . $cs['nama_tahap'] . ' oleh tim seleksi provider.',
                'jadwal'    => $cs['jadwal'] ?? '',
            ];
        }
        $keys_list = array_keys($tahap_list);
        $raw_t     = trim((string) ($active_app['tahap_verifikasi'] ?? ''));
        if ($active_status === 'diterima' || $active_status === 'ditolak') {
            $active_tahap = end($keys_list);
        } elseif (isset($tahap_list[$raw_t])) {
            $active_tahap = $raw_t;
        } elseif (isset($tahap_list['tahap_' . $raw_t])) {
            $active_tahap = 'tahap_' . $raw_t;
        } else {
            $active_tahap = $keys_list[0];
        }
        $active_order = $tahap_list[$active_tahap]['order'];
        $tahap_label  = $tahap_list[$active_tahap]['label'];
        $total_steps  = max(2, count($tahap_list));
        $progress_pct = (($active_order - 1) / ($total_steps - 1)) * 80;
    } else {
        $active_tahap = simba_normalize_tahap($active_app['tahap_verifikasi'] ?? null, $active_status);
        $active_order = simba_get_tahap_order($active_tahap);
        $tahap_label  = simba_get_tahap_label($active_tahap);
        $progress_pct = (($active_order - 1) / 4) * 80;
    }

    if ($active_status === 'diterima') {
        $state_modifier = 'state-approved';
        $pill_modifier  = 'pill-approved';
        $line_modifier  = 'line-approved';
        $info_modifier  = 'info-approved';
        $pill_text      = 'Hasil: Diterima';
    } elseif ($active_status === 'ditolak') {
        $state_modifier = 'state-rejected';
        $pill_modifier  = 'pill-rejected';
        $line_modifier  = 'line-rejected';
        $info_modifier  = 'info-rejected';
        $pill_text      = 'Hasil: Ditolak';
    } elseif ($active_status === 'revisi') {
        $state_modifier = 'state-revisi';
        $pill_modifier  = 'pill-revisi';
        $line_modifier  = 'line-revisi';
        $info_modifier  = 'info-revisi';
        $pill_text      = 'Perlu Revisi • ' . $tahap_label;
    } else {
        $pill_text = 'Tahap: ' . $tahap_label;
    }

    if (count($custom_stages) > 0 && !in_array($active_status, ['diterima', 'ditolak', 'revisi'], true)) {
        $info_proses_text = $tahap_list[$active_tahap]['user_info'];
    } else {
        $info_proses_text = simba_get_info_proses($active_tahap, $active_status, $active_app['catatan_admin'] ?? null);
    }
    $ktm_meta       = simba_doc_status_meta($active_app['status_ktm'] ?? 'menunggu');
    $transkrip_meta = simba_doc_status_meta($active_app['status_transkrip'] ?? 'menunggu');

    // Ambil riwayat audit verifikasi secara defensif
    if (function_exists('simba_get_log_verifikasi')) {
        $audit_logs = simba_get_log_verifikasi($conn, (int) $active_app['id_pendaftaran']);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Status Proses — SIMBA</title>
    <link rel="icon" type="image/png" href="../assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= $css_style_v ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= $css_dash_v ?>">
</head>
<body class="dash-body" id="dashBody">

    <!-- ================= FLOATING SIDEBAR ================= -->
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
            <span class="menu-label sidebar-text">MENU</span>
            <a href="dashboard_pendaftar.php#ringkasan" class="menu-item" title="Ringkasan">
                <i class="ri-pie-chart-2-line"></i>
                <span class="sidebar-text">Ringkasan</span>
            </a>
            <a href="dashboard_pendaftar.php#katalog-beasiswa" class="menu-item" title="Eksplorasi Beasiswa">
                <i class="ri-graduation-cap-line"></i>
                <span class="sidebar-text">Eksplorasi Beasiswa</span>
            </a>
            <a href="monitoring_status.php" class="menu-item active" title="Monitoring Status">
                <i class="ri-radar-line"></i>
                <span class="sidebar-text">Monitoring Status</span>
                <?php if ($total_revisi > 0): ?>
                    <span class="notif-badge" title="Ada berkas perlu revisi"><?= $total_revisi ?></span>
                <?php endif; ?>
            </a>
            <a href="dashboard_pendaftar.php#status-pendaftaran" class="menu-item" title="Riwayat Lamaran">
                <i class="ri-file-list-3-line"></i>
                <span class="sidebar-text">Riwayat Lamaran</span>
            </a>

            <span class="menu-label sidebar-text mt-section">AKUN & LAINNYA</span>
            <a href="dashboard_pendaftar.php#profil-akademik" class="menu-item" title="Profil Akademik">
                <i class="ri-user-settings-line"></i>
                <span class="sidebar-text">Profil Akademik</span>
            </a>
            <a href="../index.php" class="menu-item" title="Beranda Utama">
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

    <!-- ================= KONTEN UTAMA ================= -->
    <main class="dash-main">
        <header class="dash-topbar">
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka Menu">
                    <i class="ri-menu-2-line"></i>
                </button>
                <div>
                    <h1>Monitoring Status Proses</h1>
                    <p>Pantau setiap tahapan verifikasi berkas dan seleksi beasiswa milikmu secara real-time.</p>
                </div>
            </div>
            <div class="topbar-right">
                <a href="dashboard_pendaftar.php" class="btn btn-outline-purple" style="padding: 9px 18px; font-size: 0.85rem;">
                    <i class="ri-arrow-left-line"></i> Kembali ke Dashboard
                </a>
            </div>
        </header>

        <div class="dash-content">
            <!-- Alert Sukses / Info -->
            <?php if (isset($_GET['sukses']) && $_GET['sukses'] === '1'): ?>
                <div class="dash-alert alert-success">
                    <i class="ri-checkbox-circle-fill"></i>
                    <span>Pendaftaran dan kelengkapan berkas berhasil dikirim! Tim verifikator SIMBA akan segera meninjau dokumen kamu.</span>
                </div>
            <?php elseif (isset($_GET['sukses']) && $_GET['sukses'] === 'revisi'): ?>
                <div class="dash-alert alert-success">
                    <i class="ri-checkbox-circle-fill"></i>
                    <span>Perbaikan berkas berhasil dikirim! Pengajuanmu kembali masuk tahap Screening Berkas untuk verifikasi ulang.</span>
                </div>
            <?php elseif (isset($_GET['success'])): ?>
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

            <?php if ($active_app): ?>
                <!-- Tab Switcher Jika Mahasiswa Mendaftar Lebih Dari 1 Beasiswa -->
                <?php if (count($list_riwayat) > 1): ?>
                    <div class="monitor-tabs" role="tablist" aria-label="Pilih Program Beasiswa">
                        <?php foreach ($list_riwayat as $item):
                            $is_cur   = ((int) $item['id_pendaftaran'] === (int) $active_app['id_pendaftaran']);
                            $st_item  = strtolower($item['status'] ?? 'menunggu');
                            $tab_cls  = '';
                            if ($st_item === 'diterima') $tab_cls = 'tab-approved';
                            elseif ($st_item === 'revisi') $tab_cls = 'tab-revisi';
                            elseif ($st_item === 'ditolak') $tab_cls = 'tab-rejected';
                        ?>
                            <a href="monitoring_status.php?id=<?= (int) $item['id_pendaftaran'] ?>"
                               class="monitor-tab <?= $tab_cls ?> <?= $is_cur ? 'active' : '' ?>">
                                <span class="tab-dot"></span>
                                <?= htmlspecialchars($item['nama_beasiswa']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- ================= HERO KARTU MONITORING PROSES ================= -->
                <section class="status-tracker-card">
                    <div class="tracker-header">
                        <div>
                            <span class="tracker-eyebrow">STATUS PENDAFTARAN SAAT INI</span>
                            <h2 class="tracker-title"><?= htmlspecialchars($active_app['nama_beasiswa']) ?></h2>
                            <div class="tracker-meta">
                                <span>
                                    <i class="ri-calendar-event-line"></i>
                                    Didaftar pada: <?= !empty($active_app['tanggal_daftar']) ? date('d M Y, H:i', strtotime($active_app['tanggal_daftar'])) : '-' ?>
                                </span>
                                <span>
                                    <i class="ri-building-2-line"></i>
                                    <?= htmlspecialchars($active_app['penyelenggara'] ?? 'SIMBA Foundation') ?>
                                </span>
                                <span>
                                    <i class="ri-bar-chart-box-line"></i>
                                    IPK Diajukan: <strong><?= number_format((float)($active_app['ipk'] ?? 0), 2) ?></strong>
                                </span>
                            </div>
                        </div>

                        <span class="tracker-stage-pill <?= $pill_modifier ?>">
                            <i class="<?= $active_status === 'diterima' ? 'ri-checkbox-circle-fill' : ($active_status === 'ditolak' ? 'ri-close-circle-fill' : ($active_status === 'revisi' ? 'ri-edit-circle-fill' : 'ri-loader-4-line')) ?>"></i>
                            <?= htmlspecialchars($pill_text) ?>
                        </span>
                    </div>

                    <!-- Horizontal Progress Tracker (Dinamis mengikuti jumlah tahapan) -->
                    <?php
                        $step_count = max(2, count($tahap_list));
                        $step_progress = max(0, min(1, ($active_order - 1) / ($step_count - 1)));
                    ?>
                    <div class="tracker-stepper" style="--step-count: <?= $step_count ?>; --step-progress: <?= number_format($step_progress, 4, '.', '') ?>;">
                        <div class="tracker-progress-line <?= $line_modifier ?>"></div>
                        <?php foreach ($tahap_list as $key => $t):
                            $order = $t['order'];
                            $step_class = '';
                            if ($order < $active_order) {
                                $step_class = 'is-done';
                            } elseif ($order === $active_order) {
                                $step_class = 'is-active ' . $state_modifier;
                            }
                        ?>
                            <div class="tracker-step <?= $step_class ?>">
                                <div class="step-node">
                                    <?php if ($order < $active_order): ?>
                                        <i class="ri-check-line"></i>
                                    <?php elseif ($order === $active_order): ?>
                                        <?php if ($active_status === 'diterima'): ?>
                                            <i class="ri-check-double-line"></i>
                                        <?php elseif ($active_status === 'ditolak'): ?>
                                            <i class="ri-close-line"></i>
                                        <?php elseif ($active_status === 'revisi'): ?>
                                            <i class="ri-error-warning-line"></i>
                                        <?php else: ?>
                                            <i class="<?= $t['icon'] ?>"></i>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="inner-dot"></span>
                                    <?php endif; ?>
                                </div>
                                <span class="step-label"><?= htmlspecialchars($t['short']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Box Informasi Proses -->
                    <div class="tracker-info-box <?= $info_modifier ?>">
                        <div class="tracker-info-title">
                            <i class="ri-information-fill"></i>
                            <span>Informasi Proses:</span>
                        </div>
                        <p><?= htmlspecialchars($info_proses_text) ?></p>

                        <?php if (!empty($active_app['catatan_admin'])): ?>
                            <div class="tracker-admin-note">
                                <strong><i class="ri-chat-3-line"></i> Catatan Admin Verifikator:</strong>
                                <?= nl2br(htmlspecialchars($active_app['catatan_admin'])) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($active_status === 'revisi'): ?>
                            <div style="margin-top: 16px;">
                                <a href="daftar_beasiswa.php?revisi=<?= (int) $active_app['id_pendaftaran'] ?>" class="btn btn-orange">
                                    <i class="ri-upload-cloud-2-line"></i> Perbaiki &amp; Unggah Ulang Berkas
                                </a>
                            </div>
                        <?php elseif ($active_status === 'diterima'): ?>
                            <div style="margin-top: 16px;">
                                <a href="cetak_bukti.php?id=<?= (int) $active_app['id_pendaftaran'] ?>" class="btn btn-orange">
                                    <i class="ri-printer-fill"></i> Cetak Bukti Lolos Seleksi
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- ================= HASIL SCREENING BERKAS & DOKUMEN ================= -->
                <section class="dash-section">
                    <div class="section-bar">
                        <div>
                            <h2><i class="ri-folder-shield-2-fill"></i> Hasil Screening Berkas & Dokumen</h2>
                            <p>Status pemeriksaan masing-masing dokumen persyaratan yang kamu unggah oleh admin verifikator.</p>
                        </div>
                    </div>

                    <div class="screening-doc-grid">
                        <!-- Kartu KTM -->
                        <div class="doc-check-card">
                            <div class="doc-check-head">
                                <div class="doc-check-title">
                                    <div class="doc-check-icon"><i class="ri-id-card-line"></i></div>
                                    <div>
                                        <h4>Kartu Tanda Mahasiswa (KTM)</h4>
                                        <span><?= !empty($active_app['file_ktm']) ? basename($active_app['file_ktm']) : 'Belum diunggah' ?></span>
                                    </div>
                                </div>
                                <span class="doc-status-badge <?= $ktm_meta['class'] ?>">
                                    <i class="<?= $ktm_meta['icon'] ?>"></i> <?= htmlspecialchars($ktm_meta['label']) ?>
                                </span>
                            </div>

                            <?php if (!empty($active_app['catatan_ktm'])): ?>
                                <div class="doc-note-box">
                                    <strong>Catatan Screening KTM:</strong> <?= htmlspecialchars($active_app['catatan_ktm']) ?>
                                </div>
                            <?php endif; ?>

                            <div style="display:flex; gap:10px; align-items:center; margin-top:auto;">
                                <?php if (!empty($active_app['file_ktm'])): ?>
                                    <a href="../<?= htmlspecialchars($active_app['file_ktm']) ?>" target="_blank" class="btn btn-outline-purple" style="padding: 8px 16px; font-size: 0.84rem;">
                                        <i class="ri-external-link-line"></i> Lihat Berkas KTM
                                    </a>
                                <?php else: ?>
                                    <span style="font-size:0.84rem; color:var(--text-muted);">File KTM tidak tersedia.</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Kartu Transkrip Nilai -->
                        <div class="doc-check-card">
                            <div class="doc-check-head">
                                <div class="doc-check-title">
                                    <div class="doc-check-icon"><i class="ri-file-text-line"></i></div>
                                    <div>
                                        <h4>Transkrip Nilai Terakhir</h4>
                                        <span><?= !empty($active_app['file_transkrip']) ? basename($active_app['file_transkrip']) : 'Belum diunggah' ?></span>
                                    </div>
                                </div>
                                <span class="doc-status-badge <?= $transkrip_meta['class'] ?>">
                                    <i class="<?= $transkrip_meta['icon'] ?>"></i> <?= htmlspecialchars($transkrip_meta['label']) ?>
                                </span>
                            </div>

                            <?php if (!empty($active_app['catatan_transkrip'])): ?>
                                <div class="doc-note-box">
                                    <strong>Catatan Screening Transkrip:</strong> <?= htmlspecialchars($active_app['catatan_transkrip']) ?>
                                </div>
                            <?php endif; ?>

                            <div style="display:flex; gap:10px; align-items:center; margin-top:auto;">
                                <?php if (!empty($active_app['file_transkrip'])): ?>
                                    <a href="../<?= htmlspecialchars($active_app['file_transkrip']) ?>" target="_blank" class="btn btn-outline-purple" style="padding: 8px 16px; font-size: 0.84rem;">
                                        <i class="ri-external-link-line"></i> Lihat Transkrip Nilai
                                    </a>
                                <?php else: ?>
                                    <span style="font-size:0.84rem; color:var(--text-muted);">File Transkrip tidak tersedia.</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ================= RIWAYAT PERUBAHAN TAHAP & KEPUTUSAN (AUDIT TRAIL) ================= -->
                <section class="dash-section">
                    <div class="screening-panel audit-trail-card">
                        <div class="screening-panel-title">
                            <h3><i class="ri-history-line"></i> Riwayat Perubahan Tahap &amp; Keputusan</h3>
                            <span class="audit-count-pill">
                                <i class="ri-file-list-3-line"></i> <?= count($audit_logs) ?> Aktivitas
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
                                    $verifikator = !empty($log['nama_admin']) ? $log['nama_admin'] : 'Tim Verifikator SIMBA';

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
                                                    <i class="ri-shield-user-line"></i> <?= htmlspecialchars($verifikator) ?>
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
                                <i class="ri-time-line"></i>
                                <div>
                                    <strong>Belum Ada Riwayat Pembaruan Verifikasi</strong>
                                    <p>Pengajuanmu sedang dalam antrean pemeriksaan. Setiap perubahan tahap, status seleksi, dan catatan dari tim verifikator akan tercatat otomatis di sini.</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- ================= DETAIL RINGKASAN PENGAJUAN ================= -->
                <section class="dash-section">
                    <div class="screening-panel">
                        <div class="screening-panel-title">
                            <h3><i class="ri-file-info-line"></i> Detail Data Pengajuan</h3>
                            <span style="font-size:0.8rem; color:var(--text-muted);">
                                ID Pengajuan #<?= (int) $active_app['id_pendaftaran'] ?>
                            </span>
                        </div>
                        <div class="applicant-meta-grid">
                            <div class="applicant-meta-item">
                                <span>Nama Pendaftar</span>
                                <strong><?= htmlspecialchars($profil_user['nama_lengkap']) ?></strong>
                            </div>
                            <div class="applicant-meta-item">
                                <span>Asal Universitas</span>
                                <strong><?= htmlspecialchars($active_app['universitas'] ?: ($profil_user['universitas'] ?? '-')) ?></strong>
                            </div>
                            <div class="applicant-meta-item">
                                <span>Program Beasiswa</span>
                                <strong><?= htmlspecialchars($active_app['nama_beasiswa']) ?></strong>
                            </div>
                            <div class="applicant-meta-item">
                                <span>IPK Diajukan</span>
                                <strong><?= number_format((float)($active_app['ipk'] ?? 0), 2) ?></strong>
                            </div>
                            <div class="applicant-meta-item">
                                <span>Pembaruan Terakhir</span>
                                <strong>
                                    <?= !empty($active_app['updated_at']) ? date('d M Y, H:i', strtotime($active_app['updated_at'])) : (!empty($active_app['tanggal_daftar']) ? date('d M Y, H:i', strtotime($active_app['tanggal_daftar'])) : '-') ?>
                                </strong>
                            </div>
                        </div>
                        <?php if (!empty($active_app['file_pendukung'])): ?>
                            <div style="margin-bottom:14px;">
                                <a href="../<?= htmlspecialchars($active_app['file_pendukung']) ?>" target="_blank" class="doc-link" style="padding:8px 14px;">
                                    <i class="ri-attachment-2"></i> Lihat Dokumen Pendukung (<?= htmlspecialchars(basename($active_app['file_pendukung'])) ?>)
                                </a>
                            </div>
                        <?php endif; ?>
                        <div class="applicant-meta-item">
                            <span>Alasan & Motivasi Mendaftar</span>
                            <p style="font-size:0.9rem; color:var(--text-dark); margin-top:6px; line-height:1.6;">
                                <?= !empty($active_app['alasan_mendaftar']) ? nl2br(htmlspecialchars($active_app['alasan_mendaftar'])) : '<em style="color:var(--text-muted);">Belum diisi.</em>' ?>
                            </p>
                        </div>
                    </div>
                </section>
            <?php else: ?>
                <div class="empty-state">
                    <i class="ri-radar-line"></i>
                    <h4>Belum Ada Proses Pendaftaran untuk Dipantau</h4>
                    <p style="margin-bottom: 18px;">Kamu belum mendaftar ke program beasiswa mana pun. Mulai eksplorasi beasiswa dan unggah berkasmu sekarang!</p>
                    <a href="dashboard_pendaftar.php#katalog-beasiswa" class="btn btn-orange">
                        <i class="ri-compass-3-line"></i> Eksplorasi Beasiswa
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- ================= MODAL PERBAIKAN / REVISI BERKAS ================= -->
    <div class="modal-backdrop" id="revisiModal">
        <div class="modal-box modal-lg">
            <div class="modal-header">
                <h3>Perbaiki Berkas Lamaran</h3>
                <button type="button" class="modal-close" id="closeRevisiModal"><i class="ri-close-line"></i></button>
            </div>
            <p class="modal-desc" id="revisiModalSub"></p>
            <div class="catatan-box" id="revisiCatatanBox" style="max-width:100%; margin-bottom:16px; display:none;"></div>

            <form action="../pendaftar/proses_daftar.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="revisi_id" id="revisiId">

                <div class="dash-form-group">
                    <label for="revisiIpk">IPK Terakhir</label>
                    <input type="number" id="revisiIpk" name="ipk" step="0.01" min="0" max="4" class="dash-input" required>
                </div>

                <div class="dash-form-group">
                    <label for="revisiAlasan">Alasan & Motivasi Mendaftar</label>
                    <textarea id="revisiAlasan" name="alasan_mendaftar" rows="3" class="dash-textarea" required></textarea>
                </div>

                <div class="form-grid-2">
                    <div class="dash-form-group">
                        <label for="revisiKtm">Ganti File KTM (Opsional)</label>
                        <input type="file" id="revisiKtm" name="file_ktm" accept=".pdf,.jpg,.jpeg,.png" class="dash-input">
                        <span class="file-hint">Format PDF/JPG/PNG, maks 2 MB.</span>
                    </div>
                    <div class="dash-form-group">
                        <label for="revisiTranskrip">Ganti Transkrip Nilai (Opsional)</label>
                        <input type="file" id="revisiTranskrip" name="file_transkrip" accept=".pdf,.jpg,.jpeg,.png" class="dash-input">
                        <span class="file-hint">Format PDF/JPG/PNG, maks 2 MB.</span>
                    </div>
                </div>

                <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:18px;">
                    <button type="button" class="btn btn-outline-purple" id="cancelRevisiModal">Batal</button>
                    <button type="submit" class="btn btn-orange">
                        <i class="ri-upload-cloud-2-line"></i> Kirim Ulang Berkas
                    </button>
                </div>
            </form>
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

        // Modal Revisi
        const revisiModal      = document.getElementById('revisiModal');
        const closeRevisiModal = document.getElementById('closeRevisiModal');
        const cancelRevisiModal = document.getElementById('cancelRevisiModal');

        document.querySelectorAll('.open-revisi-modal').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('revisiId').value = btn.dataset.id;
                document.getElementById('revisiModalSub').innerHTML =
                    'Perbaikan berkas untuk program: <strong>' + btn.dataset.nama + '</strong>';
                document.getElementById('revisiIpk').value = btn.dataset.ipk;
                document.getElementById('revisiAlasan').value = btn.dataset.alasan;

                const catBox = document.getElementById('revisiCatatanBox');
                if (btn.dataset.catatan) {
                    catBox.innerHTML = '<strong>Catatan Admin:</strong> ' + btn.dataset.catatan;
                    catBox.style.display = 'block';
                } else {
                    catBox.style.display = 'none';
                }
                revisiModal.classList.add('show');
            });
        });

        [closeRevisiModal, cancelRevisiModal].forEach(el => {
            if (el) el.addEventListener('click', () => revisiModal.classList.remove('show'));
        });
        revisiModal.addEventListener('click', (e) => {
            if (e.target === revisiModal) revisiModal.classList.remove('show');
        });
    </script>
    <script src="../assets/js/dashboard.js?v=<?= $js_dash_v ?>"></script>
</body>
</html>
