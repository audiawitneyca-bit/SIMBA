<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

// Ringkasan angka panel admin (5 metrik utama)
$q_beasiswa   = mysqli_query($conn, "SELECT COUNT(*) AS total FROM beasiswa WHERE LOWER(status) = 'aktif' OR status IS NULL");
$tot_beasiswa = (int)(mysqli_fetch_assoc($q_beasiswa)['total'] ?? 0);

$q_pendaftar   = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pendaftaran");
$tot_pendaftar = (int)(mysqli_fetch_assoc($q_pendaftar)['total'] ?? 0);

$q_menunggu   = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pendaftaran WHERE LOWER(status) LIKE '%menunggu%' OR LOWER(status) LIKE '%proses%' OR LOWER(status) LIKE '%pending%'");
$tot_menunggu = (int)(mysqli_fetch_assoc($q_menunggu)['total'] ?? 0);

$q_revisi   = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pendaftaran WHERE LOWER(status) = 'revisi'");
$tot_revisi = (int)(mysqli_fetch_assoc($q_revisi)['total'] ?? 0);

$q_lolos   = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pendaftaran WHERE LOWER(status) = 'diterima'");
$tot_lolos = (int)(mysqli_fetch_assoc($q_lolos)['total'] ?? 0);

$css_style_v = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v  = @filemtime('../assets/css/dashboard.css') ?: time();
$js_dash_v   = @filemtime('../assets/js/dashboard.js') ?: time();

// Hitung pendaftar baru yang belum dilihat admin untuk badge notifikasi sidebar
$last_seen_id   = $_SESSION['last_seen_pendaftar_id'] ?? 0;
$q_notif        = mysqli_query($conn, "SELECT COUNT(*) AS baru FROM pendaftaran WHERE (LOWER(status) LIKE '%menunggu%' OR LOWER(status) LIKE '%proses%' OR LOWER(status) LIKE '%pending%') AND id_pendaftaran > $last_seen_id");
$jml_notif_baru = (int)(mysqli_fetch_assoc($q_notif)['baru'] ?? 0);

// Pengajuan terbaru masuk (5 terakhir) untuk pemantauan cepat admin
$q_terbaru = mysqli_query($conn, "
    SELECT p.id_pendaftaran, p.ipk, p.status, p.tahap_verifikasi, p.tanggal_daftar, u.nama_lengkap, b.nama_beasiswa
    FROM pendaftaran p
    JOIN users u ON p.id_user = u.id_user
    JOIN beasiswa b ON p.id_beasiswa = b.id_beasiswa
    ORDER BY p.id_pendaftaran DESC
    LIMIT 5
");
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
            <span class="menu-label sidebar-text">PANEL ADMIN</span>
            <a href="dashboard_admin.php" class="menu-item active" title="Ringkasan Admin">
                <i class="ri-pie-chart-2-line"></i>
                <span class="sidebar-text">Ringkasan</span>
            </a>
            <a href="kelola_beasiswa.php" class="menu-item" title="Kelola Beasiswa">
                <i class="ri-award-line"></i>
                <span class="sidebar-text">Kelola Beasiswa</span>
            </a>
            <a href="verifikasi_pendaftar.php" class="menu-item" title="Verifikasi Pendaftar">
                <i class="ri-user-follow-line"></i>
                <span class="sidebar-text">Verifikasi Pendaftar</span>
                <?php if ($jml_notif_baru > 0): ?>
                    <span class="notif-badge"><?= $jml_notif_baru ?></span>
                <?php endif; ?>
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
                    <h1>Panel Administrator</h1>
                    <p>Halo, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong>! Kelola program beasiswa dan seleksi pendaftar di sini.</p>
                </div>
            </div>
            <div class="topbar-right">
                <span class="role-badge"><i class="ri-shield-star-fill"></i> Admin Verifikator</span>
            </div>
        </header>

        <div class="dash-content">
            <?php if ($jml_notif_baru > 0): ?>
                <div class="dash-alert alert-info">
                    <i class="ri-notification-3-fill"></i>
                    <span>Ada <strong><?= $jml_notif_baru ?></strong> pengajuan beasiswa baru menunggu tinjauan verifikasi. <a href="verifikasi_pendaftar.php" style="text-decoration:underline; font-weight:800;">Periksa sekarang &rarr;</a></span>
                </div>
            <?php endif; ?>

            <!-- Kartu Statistik Admin (5 Metrik Utama) -->
            <section class="summary-grid-five">
                <div class="summary-card card-purple-grad">
                    <div class="summary-icon"><i class="ri-award-fill"></i></div>
                    <div>
                        <span class="summary-label">Program Beasiswa</span>
                        <h3><?= $tot_beasiswa ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon icon-purple"><i class="ri-group-fill"></i></div>
                    <div>
                        <span class="summary-label">Total Pendaftar</span>
                        <h3><?= $tot_pendaftar ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon icon-orange"><i class="ri-time-fill"></i></div>
                    <div>
                        <span class="summary-label">Menunggu Verifikasi</span>
                        <h3><?= $tot_menunggu ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon" style="background:#e0f2fe; color:#0369a1;"><i class="ri-edit-circle-fill"></i></div>
                    <div>
                        <span class="summary-label">Perlu Revisi</span>
                        <h3><?= $tot_revisi ?></h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon icon-green"><i class="ri-checkbox-circle-fill"></i></div>
                    <div>
                        <span class="summary-label">Peserta Lolos</span>
                        <h3><?= $tot_lolos ?></h3>
                    </div>
                </div>
            </section>

            <!-- Kartu Akses Cepat Pengelolaan -->
            <section class="dash-section">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-apps-2-fill"></i> Menu Pengelolaan Utama</h2>
                        <p>Pilih modul pengelolaan yang ingin kamu akses sekarang.</p>
                    </div>
                </div>

                <div class="summary-grid">
                    <a href="kelola_beasiswa.php" class="beasiswa-card" style="text-decoration: none;">
                        <div class="b-card-top">
                            <div class="summary-icon icon-orange"><i class="ri-add-box-fill"></i></div>
                            <span class="kuota-pill">Manajemen Program</span>
                        </div>
                        <h3>Kelola Data Beasiswa</h3>
                        <p class="b-desc">Tambah atau edit program beasiswa, atur kuota penerima, jenjang, deadline, atau pilih program unggulan landing page.</p>
                        <span class="btn btn-outline-purple w-100">Buka Kelola Beasiswa <i class="ri-arrow-right-line"></i></span>
                    </a>

                    <a href="verifikasi_pendaftar.php" class="beasiswa-card" style="text-decoration: none;">
                        <div class="b-card-top">
                            <div class="summary-icon icon-purple"><i class="ri-checkbox-multiple-fill"></i></div>
                            <span class="deadline-pill">Seleksi Berkas</span>
                        </div>
                        <h3>Verifikasi Pendaftaran Mahasiswa</h3>
                        <p class="b-desc">Tinjau berkas KTM, transkrip nilai, dan IPK pelamar, lalu tetapkan status (Diterima, Revisi, atau Ditolak) beserta instruksi.</p>
                        <span class="btn btn-orange w-100">Buka Verifikasi Pendaftar <i class="ri-arrow-right-line"></i></span>
                    </a>

                    <a href="cetak_rekap.php" class="beasiswa-card" style="text-decoration: none;">
                        <div class="b-card-top">
                            <div class="summary-icon icon-green"><i class="ri-printer-fill"></i></div>
                            <span class="kuota-pill">Handover Penyelenggara</span>
                        </div>
                        <h3>Rekap &amp; Export Penerima</h3>
                        <p class="b-desc">Cetak berita acara atau unduh file CSV daftar penerima berstatus Diterima untuk diserahkan ke Instansi Penyelenggara.</p>
                        <span class="btn btn-outline-purple w-100">Buka Rekap Penerima <i class="ri-arrow-right-line"></i></span>
                    </a>
                </div>
            </section>

            <!-- Pengajuan Terbaru Masuk -->
            <section class="dash-section">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-history-line"></i> Pengajuan Terbaru Masuk</h2>
                        <p>5 pengajuan beasiswa paling baru dari mahasiswa pendaftar.</p>
                    </div>
                    <a href="verifikasi_pendaftar.php" class="btn btn-outline-purple" style="padding: 8px 16px; font-size: 0.85rem;">
                        Lihat Semua <i class="ri-arrow-right-line"></i>
                    </a>
                </div>

                <div class="table-card">
                    <?php if ($q_terbaru && mysqli_num_rows($q_terbaru) > 0): ?>
                        <div class="table-responsive">
                            <table class="modern-table">
                                <thead>
                                    <tr>
                                        <th>Mahasiswa</th>
                                        <th>Program Beasiswa</th>
                                        <th>IPK</th>
                                        <th>Tahap & Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($t = mysqli_fetch_assoc($q_terbaru)):
                                        $st = strtolower($t['status'] ?? 'menunggu');
                                        $th = simba_normalize_tahap($t['tahap_verifikasi'] ?? null, $st);
                                        $badge_class = 'badge-pending';
                                        $badge_icon  = 'ri-time-line';
                                        if (str_contains($st, 'terima') || str_contains($st, 'lolos')) {
                                            $badge_class = 'badge-approved';
                                            $badge_icon  = 'ri-checkbox-circle-line';
                                        } elseif (str_contains($st, 'revisi')) {
                                            $badge_class = 'badge-revisi';
                                            $badge_icon  = 'ri-edit-circle-line';
                                        } elseif (str_contains($st, 'tolak') || str_contains($st, 'gagal')) {
                                            $badge_class = 'badge-rejected';
                                            $badge_icon  = 'ri-close-circle-line';
                                        }
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($t['nama_lengkap']) ?></strong>
                                            <div style="font-size:0.76rem; color:var(--text-muted);"><?= !empty($t['tanggal_daftar']) ? date('d M Y', strtotime($t['tanggal_daftar'])) : '-' ?></div>
                                        </td>
                                        <td><?= htmlspecialchars($t['nama_beasiswa']) ?></td>
                                        <td><span class="ipk-tag"><?= number_format((float)($t['ipk'] ?? 0), 2) ?></span></td>
                                        <td>
                                            <div class="mini-stage-pill" style="margin-bottom:4px;">
                                                <?= htmlspecialchars(simba_get_tahap_label($th)) ?>
                                            </div><br>
                                            <span class="status-badge <?= $badge_class ?>">
                                                <i class="<?= $badge_icon ?>"></i> <?= htmlspecialchars(ucfirst($t['status'] ?? 'Menunggu')) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="screening_berkas.php?id=<?= (int)$t['id_pendaftaran'] ?>" class="doc-link" style="padding:6px 12px;">
                                                <i class="ri-file-search-line"></i> Screening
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
                            <h4>Belum Ada Pengajuan</h4>
                            <p>Pengajuan beasiswa dari mahasiswa akan muncul di sini.</p>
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
