<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

// Deteksi defensif kolom review & aktor provider
$b_cols = [];
$res_bc = @mysqli_query($conn, "SHOW COLUMNS FROM beasiswa");
if ($res_bc) {
    while ($c = mysqli_fetch_assoc($res_bc)) {
        $b_cols[$c['Field']] = true;
    }
}
$has_status_review = isset($b_cols['status_review']);

// Ringkasan angka panel Admin SIMBA (Kurator & Pengawas Anti-SCAM)
if ($has_status_review) {
    $q_pending_rev   = mysqli_query($conn, "SELECT COUNT(*) AS total FROM beasiswa WHERE LOWER(status_review) = 'menunggu_review'");
    $tot_pending_rev = (int)(mysqli_fetch_assoc($q_pending_rev)['total'] ?? 0);

    $q_beasiswa   = mysqli_query($conn, "SELECT COUNT(*) AS total FROM beasiswa WHERE LOWER(COALESCE(status_review, 'disetujui')) = 'disetujui' AND (LOWER(status) = 'aktif' OR status IS NULL)");
    $tot_beasiswa = (int)(mysqli_fetch_assoc($q_beasiswa)['total'] ?? 0);

    $q_rejected_rev   = mysqli_query($conn, "SELECT COUNT(*) AS total FROM beasiswa WHERE LOWER(status_review) = 'ditolak'");
    $tot_rejected_rev = (int)(mysqli_fetch_assoc($q_rejected_rev)['total'] ?? 0);
} else {
    $tot_pending_rev  = 0;
    $tot_rejected_rev = 0;
    $q_beasiswa   = mysqli_query($conn, "SELECT COUNT(*) AS total FROM beasiswa WHERE LOWER(status) = 'aktif' OR status IS NULL");
    $tot_beasiswa = (int)(mysqli_fetch_assoc($q_beasiswa)['total'] ?? 0);
}

$q_provider   = @mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'provider'");
$tot_provider = $q_provider ? (int)(mysqli_fetch_assoc($q_provider)['total'] ?? 0) : 0;

$q_pendaftar   = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pendaftaran");
$tot_pendaftar = (int)(mysqli_fetch_assoc($q_pendaftar)['total'] ?? 0);

// Hitung pengajuan paket layanan & verifikasi instansi provider yang menunggu ACC Admin
$tot_paket_pending    = 0;
$tot_instansi_pending = 0;
if (function_exists('simba_get_all_paket_orders')) {
    $tot_paket_pending = count(simba_get_all_paket_orders($conn, 'menunggu_konfirmasi'));
}
if (function_exists('simba_get_all_provider_verifikasi')) {
    $tot_instansi_pending = count(simba_get_all_provider_verifikasi($conn, 'menunggu_verifikasi'));
}

$css_style_v = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v  = @filemtime('../assets/css/dashboard.css') ?: time();
$js_dash_v   = @filemtime('../assets/js/dashboard.js') ?: time();

// Pengajuan beasiswa terbaru dari provider untuk di-review Admin SIMBA
if ($has_status_review) {
    $q_antrean = @mysqli_query($conn, "
        SELECT id_beasiswa, nama_beasiswa, penyelenggara, jenjang, kuota, deadline, status_review
        FROM beasiswa
        ORDER BY FIELD(COALESCE(status_review, 'disetujui'), 'menunggu_review', 'ditolak', 'disetujui'), id_beasiswa DESC
        LIMIT 6
    ");
} else {
    $q_antrean = @mysqli_query($conn, "
        SELECT id_beasiswa, nama_beasiswa, penyelenggara, jenjang, kuota, deadline
        FROM beasiswa
        ORDER BY id_beasiswa DESC
        LIMIT 6
    ");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin — SIMBA</title>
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
            <span class="menu-label sidebar-text">ADMIN SIMBA</span>
            <a href="dashboard_admin.php" class="menu-item active" title="Ringkasan Admin">
                <i class="ri-pie-chart-2-line"></i>
                <span class="sidebar-text">Ringkasan</span>
            </a>
            <a href="review_beasiswa_admin.php" class="menu-item" title="Review Beasiswa Provider">
                <i class="ri-shield-check-line"></i>
                <span class="sidebar-text">Review Beasiswa</span>
                <?php $tot_review_notif = $tot_pending_rev + $tot_paket_pending + $tot_instansi_pending; ?>
                <?php if ($tot_review_notif > 0): ?>
                    <span class="notif-badge" title="Pengajuan instansi / program / paket menunggu review"><?= $tot_review_notif ?></span>
                <?php endif; ?>
            </a>
            <a href="kelola_beasiswa.php" class="menu-item" title="Direktori Beasiswa">
                <i class="ri-award-line"></i>
                <span class="sidebar-text">Direktori Beasiswa</span>
            </a>
            <a href="verifikasi_pendaftar.php" class="menu-item" title="Pantau Pendaftar (Read-Only)">
                <i class="ri-eye-line"></i>
                <span class="sidebar-text">Pantau Pendaftar</span>
            </a>
            <a href="cetak_rekap.php" class="menu-item" title="Rekap Penerima Beasiswa">
                <i class="ri-file-chart-line"></i>
                <span class="sidebar-text">Rekap Penerima</span>
            </a>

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

    <!-- ================= KONTEN UTAMA ADMIN ================= -->
    <main class="dash-main">
        <header class="dash-topbar">
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn"><i class="ri-menu-2-line"></i></button>
                <div>
                    <h1>Panel Administrator SIMBA</h1>
                    <p>Halo, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong>! Review pengajuan program dari Provider Instansi (anti-SCAM) sebelum ditayangkan ke portal mahasiswa.</p>
                </div>
            </div>
            <div class="topbar-right">
                <span class="role-badge"><i class="ri-shield-star-fill"></i> Pemilik &amp; Kurator SIMBA</span>
            </div>
        </header>

        <div class="dash-content">
            <?php if ($tot_instansi_pending > 0): ?>
                <div class="dash-alert alert-warning" data-persist="true">
                    <i class="ri-building-4-fill"></i>
                    <span>Ada <strong><?= $tot_instansi_pending ?></strong> akun instansi Provider menunggu verifikasi legalitas (Anti-SCAM) &amp; ACC Admin SIMBA. <a href="review_beasiswa_admin.php?tab=instansi" style="text-decoration:underline; font-weight:800;">Verifikasi instansi &rarr;</a></span>
                </div>
            <?php endif; ?>
            <?php if ($tot_pending_rev > 0): ?>
                <div class="dash-alert alert-warning" data-persist="true">
                    <i class="ri-shield-keyhole-fill"></i>
                    <span>Ada <strong><?= $tot_pending_rev ?></strong> pengajuan program beasiswa baru dari Provider menunggu review legalitas &amp; kelayakan. <a href="review_beasiswa_admin.php" style="text-decoration:underline; font-weight:800;">Review sekarang &rarr;</a></span>
                </div>
            <?php endif; ?>
            <?php if ($tot_paket_pending > 0): ?>
                <div class="dash-alert alert-info" data-persist="true">
                    <i class="ri-vip-crown-fill"></i>
                    <span>Ada <strong><?= $tot_paket_pending ?></strong> pengajuan paket layanan Provider menunggu konfirmasi aktivasi MOU/administrasi. <a href="review_beasiswa_admin.php?tab=paket" style="text-decoration:underline; font-weight:800;">Konfirmasi paket &rarr;</a></span>
                </div>
            <?php endif; ?>

            <!-- Kartu Statistik Admin SIMBA (5 Metrik Kurasi & Ekosistem) -->
            <section class="summary-grid-five">
                <div class="summary-card card-purple-grad">
                    <div class="summary-icon"><i class="ri-hourglass-2-fill"></i></div>
                    <div>
                        <span class="summary-label">Menunggu Review</span>
                        <h3><?= $tot_pending_rev ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon icon-green"><i class="ri-checkbox-circle-fill"></i></div>
                    <div>
                        <span class="summary-label">Beasiswa Tayang</span>
                        <h3><?= $tot_beasiswa ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon" style="background:#fee2e2; color:#dc2626;"><i class="ri-close-circle-fill"></i></div>
                    <div>
                        <span class="summary-label">Pengajuan Ditolak</span>
                        <h3><?= $tot_rejected_rev ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon icon-purple"><i class="ri-building-2-fill"></i></div>
                    <div>
                        <span class="summary-label">Provider Terdaftar</span>
                        <h3><?= $tot_provider ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon icon-orange"><i class="ri-group-fill"></i></div>
                    <div>
                        <span class="summary-label">Total Lamaran (Info)</span>
                        <h3><?= $tot_pendaftar ?></h3>
                    </div>
                </div>
            </section>

            <!-- Kartu Akses Cepat Pengelolaan -->
            <section class="dash-section">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-apps-2-fill"></i> Wewenang Pengelolaan Admin SIMBA</h2>
                        <p>Admin SIMBA berfokus memverifikasi legalitas provider &amp; menayangkan program beasiswa; seleksi pelamar sepenuhnya dikelola masing-masing Provider.</p>
                    </div>
                </div>

                <div class="summary-grid">
                    <a href="review_beasiswa_admin.php" class="beasiswa-card" style="text-decoration: none;">
                        <div class="b-card-top">
                            <div class="summary-icon icon-orange"><i class="ri-shield-check-fill"></i></div>
                            <span class="deadline-pill">Prioritas Utama</span>
                        </div>
                        <h3>Review Pengajuan Provider</h3>
                        <p class="b-desc">Periksa profil &amp; dokumen legalitas instansi (anti-SCAM), detail program, dan tahapan custom, lalu Setujui agar tayang atau Tolak.</p>
                        <span class="btn btn-orange w-100">Buka Antrean Review <i class="ri-arrow-right-line"></i></span>
                    </a>

                    <a href="kelola_beasiswa.php" class="beasiswa-card" style="text-decoration: none;">
                        <div class="b-card-top">
                            <div class="summary-icon icon-purple"><i class="ri-award-fill"></i></div>
                            <span class="kuota-pill">Kurasi Portal</span>
                        </div>
                        <h3>Direktori &amp; Program Unggulan</h3>
                        <p class="b-desc">Pantau seluruh program beasiswa tayang di halaman utama SIMBA, tetapkan badge Unggulan, atau nonaktifkan program bermasalah.</p>
                        <span class="btn btn-outline-purple w-100">Buka Direktori Beasiswa <i class="ri-arrow-right-line"></i></span>
                    </a>

                    <a href="verifikasi_pendaftar.php" class="beasiswa-card" style="text-decoration: none;">
                        <div class="b-card-top">
                            <div class="summary-icon icon-green"><i class="ri-eye-fill"></i></div>
                            <span class="kuota-pill">Mode Read-Only</span>
                        </div>
                        <h3>Pantau Statistik Pendaftar</h3>
                        <p class="b-desc">Pantau sebaran lamaran mahasiswa di setiap program secara read-only (keputusan seleksi dilakukan penuh oleh Provider terkait).</p>
                        <span class="btn btn-outline-purple w-100">Pantau Pendaftar <i class="ri-arrow-right-line"></i></span>
                    </a>
                </div>
            </section>

            <!-- Antrean Review Pengajuan Beasiswa Provider -->
            <section class="dash-section">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-shield-flash-line"></i> Pengajuan Program Beasiswa Provider</h2>
                        <p>Daftar program terbaru dari instansi provider beserta status kurasi Admin SIMBA.</p>
                    </div>
                    <a href="review_beasiswa_admin.php" class="btn btn-outline-purple" style="padding: 8px 16px; font-size: 0.85rem;">
                        Lihat Semua Antrean <i class="ri-arrow-right-line"></i>
                    </a>
                </div>

                <div class="table-card">
                    <?php if ($q_antrean && mysqli_num_rows($q_antrean) > 0): ?>
                        <div class="table-responsive">
                            <table class="modern-table">
                                <thead>
                                    <tr>
                                        <th>Program Beasiswa</th>
                                        <th>Instansi Provider</th>
                                        <th>Kuota &amp; Deadline</th>
                                        <th>Status Review Admin</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($b = mysqli_fetch_assoc($q_antrean)):
                                        $sr = strtolower(trim((string) ($b['status_review'] ?? 'disetujui')));
                                        $sr_badge = 'badge-pending';
                                        $sr_icon  = 'ri-time-line';
                                        $sr_label = 'Menunggu Review';
                                        if ($sr === 'disetujui') {
                                            $sr_badge = 'badge-approved';
                                            $sr_icon  = 'ri-checkbox-circle-line';
                                            $sr_label = 'Disetujui / Tayang';
                                        } elseif ($sr === 'ditolak') {
                                            $sr_badge = 'badge-rejected';
                                            $sr_icon  = 'ri-close-circle-line';
                                            $sr_label = 'Ditolak';
                                        }
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($b['nama_beasiswa']) ?></strong>
                                            <div style="font-size:0.76rem; color:var(--text-muted);"><?= htmlspecialchars($b['jenjang'] ?? 'S1 / D3') ?></div>
                                        </td>
                                        <td><?= htmlspecialchars($b['penyelenggara'] ?? 'SIMBA Foundation') ?></td>
                                        <td>
                                            <span class="kuota-pill"><?= (int) ($b['kuota'] ?? 0) ?> Kuota</span>
                                            <div style="font-size:0.76rem; color:var(--text-muted); margin-top:3px;">
                                                <?= !empty($b['deadline']) ? date('d M Y', strtotime($b['deadline'])) : '-' ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-badge <?= $sr_badge ?>">
                                                <i class="<?= $sr_icon ?>"></i> <?= $sr_label ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="review_beasiswa_admin.php?tab=<?= urlencode($sr) ?>" class="doc-link" style="padding:6px 12px;">
                                                <i class="ri-shield-check-line"></i> <?= $sr === 'menunggu_review' ? 'Review Sekarang' : 'Lihat Detail' ?>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="ri-inbox-line"></i>
                            <h4>Belum Ada Pengajuan Beasiswa</h4>
                            <p>Program beasiswa yang diajukan oleh Provider akan muncul otomatis di sini untuk direview.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <script>
        const dashBody = document.getElementById('dashBody');
        const sidebar = document.getElementById('sidebar');
        const collapseBtn = document.getElementById('collapseBtn');
        const collapseIcon = document.getElementById('collapseIcon');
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
