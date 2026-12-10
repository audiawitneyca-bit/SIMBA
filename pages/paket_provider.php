<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

// Guard khusus Provider Beasiswa (info harga & paket hanya tampil setelah login sebagai Provider)
if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'provider') {
    header("Location: login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

$id_provider = (int) $_SESSION['id_user'];
$nama_pic    = $_SESSION['nama'] ?? 'Provider Beasiswa';

// Guard Anti-Akses URL Langsung sebelum instansi di-ACC Admin SIMBA
$verif = function_exists('simba_get_provider_verifikasi_status')
    ? simba_get_provider_verifikasi_status($conn, $id_provider)
    : ['status' => 'terverifikasi', 'is_verified' => true, 'catatan' => null, 'message' => ''];
if (empty($verif['is_verified'])) {
    header("Location: dashboard_provider.php?error=" . urlencode($verif['message']));
    exit;
}

$profil         = function_exists('simba_get_provider_profile') ? simba_get_provider_profile($conn, $id_provider) : null;
$anti_scam      = function_exists('simba_validate_provider_anti_scam') ? simba_validate_provider_anti_scam($profil) : ['complete' => false, 'missing' => []];
$profil_lengkap = (bool) ($anti_scam['complete'] ?? false);

$catalog      = function_exists('simba_get_paket_catalog') ? simba_get_paket_catalog() : [];
$paket_status = function_exists('simba_get_provider_paket_status')
    ? simba_get_provider_paket_status($conn, $id_provider)
    : ['paket_aktif' => 'belum_aktif', 'paket_aktif_sejak' => null, 'pending_order' => null, 'riwayat_orders' => []];

$paket_aktif    = $paket_status['paket_aktif'] ?? 'belum_aktif';
$aktif_sejak    = $paket_status['paket_aktif_sejak'] ?? null;
$pending_order  = $paket_status['pending_order'] ?? null;
$riwayat_orders = $paket_status['riwayat_orders'] ?? [];
$active_prog    = function_exists('simba_count_provider_active_beasiswa') ? simba_count_provider_active_beasiswa($conn, $id_provider) : 0;

$reguler_pkg  = $catalog['reguler'] ?? null;
$unggulan_pkg = $catalog['unggulan'] ?? null;
$upgrade_pkg  = $catalog['upgrade_unggulan'] ?? null;

$paket_label = 'Belum Aktif';
$paket_desc  = 'Instansi Anda belum mengaktifkan paket layanan untuk batch saat ini. Pilih paket di bawah untuk memulai kerja sama resmi bersama Admin SIMBA.';
$paket_badge_cls = 'badge-pending';
$paket_icon      = 'ri-vip-crown-line';

if ($paket_aktif === 'unggulan') {
    $paket_label     = 'Paket Unggulan Batch (All-In)';
    $paket_desc      = 'Seluruh fitur sewa sistem seleksi + Slot "Paling Banyak Diminati" di posisi teratas beranda SIMBA telah aktif untuk program instansi Anda.';
    $paket_badge_cls = 'badge-approved';
    $paket_icon      = 'ri-vip-crown-fill';
} elseif ($paket_aktif === 'reguler') {
    $paket_label     = 'Paket Reguler Batch';
    $paket_desc      = 'Infrastruktur sistem seleksi SIMBA (custom tahapan, upload berkas, screening, audit trail, bukti lolos PDF, export CSV) aktif untuk 1 program instansi Anda.';
    $paket_badge_cls = 'badge-revisi';
    $paket_icon      = 'ri-shield-star-fill';
}

$css_style_v = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v  = @filemtime('../assets/css/dashboard.css') ?: time();
$js_dash_v   = @filemtime('../assets/js/dashboard.js') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paket &amp; Layanan Instansi — SIMBA Provider</title>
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
            <a href="dashboard_provider.php" class="menu-item" title="Ringkasan Provider">
                <i class="ri-pie-chart-2-line"></i>
                <span class="sidebar-text">Ringkasan</span>
            </a>
            <a href="profil_provider.php" class="menu-item" title="Profil & Legalitas Instansi">
                <i class="ri-shield-check-line"></i>
                <span class="sidebar-text">Profil &amp; Legalitas</span>
                <?php if (!$profil_lengkap): ?>
                    <span class="notif-badge" title="Profil instansi belum lengkap">!</span>
                <?php endif; ?>
            </a>
            <?php if (!empty($verif['is_verified'])): ?>
                <a href="paket_provider.php" class="menu-item active" title="Paket & Layanan Instansi">
                    <i class="ri-vip-crown-line"></i>
                    <span class="sidebar-text">Paket &amp; Layanan</span>
                    <?php if ($pending_order !== null): ?>
                        <span class="notif-badge" title="Pengajuan paket menunggu konfirmasi Admin">1</span>
                    <?php endif; ?>
                </a>
                <a href="kelola_beasiswa_provider.php" class="menu-item" title="Ajukan & Kelola Beasiswa">
                    <i class="ri-award-line"></i>
                    <span class="sidebar-text">Program Beasiswa</span>
                </a>
                <a href="seleksi_pendaftar_provider.php" class="menu-item" title="Seleksi Pendaftar">
                    <i class="ri-user-search-line"></i>
                    <span class="sidebar-text">Seleksi Pendaftar</span>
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

    <!-- ================= KONTEN UTAMA PAKET & LAYANAN PROVIDER ================= -->
    <main class="dash-main">
        <header class="dash-topbar">
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka Menu">
                    <i class="ri-menu-2-line"></i>
                </button>
                <div>
                    <h1>Paket &amp; Layanan Provider SIMBA</h1>
                    <p>Pilih skema sewa infrastruktur seleksi per batch &amp; slot sorotan unggulan khusus untuk <strong><?= htmlspecialchars($profil['nama_instansi'] ?? $nama_pic) ?></strong>.</p>
                </div>
            </div>
            <div class="topbar-right">
                <a href="dashboard_provider.php" class="btn btn-outline-purple" style="padding: 9px 18px; font-size: 0.85rem;">
                    <i class="ri-arrow-left-line"></i> Kembali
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

            <!-- ================= 1. KARTU STATUS PAKET AKTIF INSTANSI ================= -->
            <section class="paket-status-card <?= $paket_aktif === 'unggulan' ? 'is-unggulan' : ($paket_aktif === 'reguler' ? 'is-reguler' : '') ?>">
                <div class="paket-status-main">
                    <div class="summary-icon <?= $paket_aktif === 'unggulan' ? 'icon-orange' : ($paket_aktif === 'reguler' ? 'icon-purple' : 'icon-orange') ?>">
                        <i class="<?= $paket_icon ?>"></i>
                    </div>
                    <div style="flex:1;">
                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:6px;">
                            <span class="paket-status-eyebrow">STATUS PAKET LAYANAN INSTANSI</span>
                            <span class="status-badge <?= $paket_badge_cls ?>" style="padding:4px 12px; font-size:0.76rem;">
                                <?= htmlspecialchars($paket_label) ?>
                            </span>
                            <span class="meta-tag">
                                <i class="ri-award-line"></i> Kuota Program: <?= $active_prog ?> / 1 Beasiswa
                            </span>
                        </div>
                        <h3><?= htmlspecialchars($paket_label) ?></h3>
                        <p><?= htmlspecialchars($paket_desc) ?></p>
                        <?php if (!empty($aktif_sejak) && $paket_aktif !== 'belum_aktif'): ?>
                            <div class="paket-active-since">
                                <i class="ri-calendar-check-line"></i> Aktif sejak <?= date('d M Y, H:i', strtotime($aktif_sejak)) ?> WIB
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($pending_order !== null): ?>
                    <div class="paket-pending-box">
                        <div class="paket-pending-head">
                            <span class="status-badge badge-pending" style="font-size:0.75rem;">
                                <i class="ri-time-fill"></i> Pengajuan Menunggu Konfirmasi Admin
                            </span>
                            <span style="font-size:0.78rem; color:var(--text-muted);">
                                Order #<?= (int) $pending_order['id_order'] ?> &bull; <?= !empty($pending_order['created_at']) ? date('d M Y, H:i', strtotime($pending_order['created_at'])) : '-' ?>
                            </span>
                        </div>
                        <p style="margin-top:6px; font-size:0.86rem; color:var(--purple-dark);">
                            Anda telah mengajukan <strong><?= htmlspecialchars($pending_order['nama_paket']) ?></strong>
                            (<strong>Rp <?= number_format((int) $pending_order['harga'], 0, ',', '.') ?></strong>).
                            Silakan koordinasikan MOU &amp; administrasi bersama Admin SIMBA agar paket segera diaktifkan.
                        </p>
                        <?php if (!empty($pending_order['catatan_provider'])): ?>
                            <div style="font-size:0.8rem; color:var(--text-muted); margin-top:4px;">
                                <strong>Catatan Anda:</strong> <?= htmlspecialchars($pending_order['catatan_provider']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- ================= KOTAK INFO TRANSPARAN MOU & PEMBAYARAN ================= -->
            <div class="dash-alert alert-info" data-persist="true" style="align-items:flex-start;">
                <i class="ri-handshake-fill" style="margin-top:2px; font-size:1.25rem;"></i>
                <div>
                    <strong>Transparansi Layanan &amp; Aturan 1 Instansi = 1 Program Beasiswa:</strong><br>
                    Kesepakatan MOU &amp; pembayaran paket layanan diselesaikan secara administratif di luar sistem bersama Admin SIMBA; setelah dikonfirmasi, Admin akan langsung mengaktifkan paket Anda di portal ini. Setiap akun instansi memiliki alokasi <strong>1 program beasiswa per batch</strong> dengan harga terjangkau maksimal <strong>Rp 200.000</strong>.
                </div>
            </div>

            <!-- ================= BANNER UPGRADE CEPAT (KHUSUS PROVIDER PAKET REGULER) ================= -->
            <?php if ($paket_aktif === 'reguler' && $pending_order === null && $upgrade_pkg): ?>
                <section class="paket-upgrade-banner">
                    <div class="paket-upgrade-info">
                        <span class="paket-upgrade-pill"><i class="ri-fire-fill"></i> UPGRADE SLOT UNGGULAN</span>
                        <h3>Ingin Programmu Tampil Paling Atas di Beranda SIMBA?</h3>
                        <p>
                            Karena instansi Anda sudah mengaktifkan <strong>Paket Reguler Batch (Rp 100.000)</strong>, Anda cukup menambah selisih
                            <strong><?= htmlspecialchars($upgrade_pkg['harga_label']) ?></strong> (total tetap Rp 200.000) untuk menyalakan slot
                            <strong>"Paling Banyak Diminati"</strong> secara otomatis pada program beasiswa Anda!
                        </p>
                    </div>
                    <button type="button"
                            class="btn btn-orange btn-lg open-paket-modal"
                            data-kode="upgrade_unggulan"
                            data-nama="<?= htmlspecialchars($upgrade_pkg['nama'], ENT_QUOTES, 'UTF-8') ?>"
                            data-harga="<?= htmlspecialchars($upgrade_pkg['harga_label'], ENT_QUOTES, 'UTF-8') ?>"
                            data-periode="<?= htmlspecialchars($upgrade_pkg['periode'], ENT_QUOTES, 'UTF-8') ?>">
                        <i class="ri-rocket-2-fill"></i> Upgrade ke Unggulan (+Rp 100.000)
                    </button>
                </section>
            <?php endif; ?>

            <!-- ================= 2. DUA KARTU PERBANDINGAN PAKET UTAMA ================= -->
            <section class="dash-section">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-price-tag-3-fill"></i> Pilihan Paket Layanan Provider</h2>
                        <p>Bandingkan skema sewa sistem seleksi per batch (Model #4) dan paket lengkap dengan Slot Unggulan (Model #2).</p>
                    </div>
                </div>

                <div class="paket-pricing-grid">
                    <!-- KARTU 1: PAKET REGULER BATCH -->
                    <?php if ($reguler_pkg): ?>
                        <article class="paket-card">
                            <div class="paket-card-head">
                                <span class="paket-tag-reguler"><i class="ri-server-line"></i> Model #4 &bull; Sewa Sistem per Batch</span>
                                <h3><?= htmlspecialchars($reguler_pkg['nama']) ?></h3>
                                <p class="paket-tagline"><?= htmlspecialchars($reguler_pkg['tagline']) ?></p>
                            </div>

                            <div class="paket-price-row">
                                <span class="paket-price-amount"><?= htmlspecialchars($reguler_pkg['harga_label']) ?></span>
                                <span class="paket-price-period">/ batch (1 Program / Instansi)</span>
                            </div>

                            <ul class="paket-feature-list">
                                <?php foreach ($reguler_pkg['fitur'] as $fitur): ?>
                                    <li><i class="ri-checkbox-circle-fill"></i> <span><?= htmlspecialchars($fitur) ?></span></li>
                                <?php endforeach; ?>
                            </ul>

                            <div class="paket-card-cta">
                                <?php if ($paket_aktif === 'reguler'): ?>
                                    <button type="button" class="btn btn-outline-purple w-100" disabled style="opacity:0.7; cursor:default;">
                                        <i class="ri-checkbox-circle-fill"></i> Paket Sedang Aktif
                                    </button>
                                <?php elseif ($paket_aktif === 'unggulan'): ?>
                                    <button type="button" class="btn btn-outline-purple w-100" disabled style="opacity:0.65; cursor:default;">
                                        <i class="ri-check-double-line"></i> Sudah Tercakup di Paket Unggulan
                                    </button>
                                <?php elseif ($pending_order !== null): ?>
                                    <button type="button" class="btn btn-outline-purple w-100" disabled style="opacity:0.65; cursor:not-allowed;">
                                        <i class="ri-time-line"></i> Menunggu Konfirmasi Admin
                                    </button>
                                <?php else: ?>
                                    <button type="button"
                                            class="btn btn-outline-purple w-100 btn-lg open-paket-modal"
                                            data-kode="reguler"
                                            data-nama="<?= htmlspecialchars($reguler_pkg['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-harga="<?= htmlspecialchars($reguler_pkg['harga_label'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-periode="<?= htmlspecialchars($reguler_pkg['periode'], ENT_QUOTES, 'UTF-8') ?>">
                                        Pilih Paket Reguler <i class="ri-arrow-right-line"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endif; ?>

                    <!-- KARTU 2: PAKET UNGGULAN BATCH (ALL-IN) -->
                    <?php if ($unggulan_pkg): ?>
                        <article class="paket-card paket-card-featured">
                            <div class="paket-featured-ribbon"><i class="ri-fire-fill"></i> Paling Direkomendasikan &bull; All-In</div>

                            <div class="paket-card-head">
                                <span class="paket-tag-unggulan"><i class="ri-vip-crown-fill"></i> Model #4 + Model #2 Slot Unggulan</span>
                                <h3><?= htmlspecialchars($unggulan_pkg['nama']) ?></h3>
                                <p class="paket-tagline"><?= htmlspecialchars($unggulan_pkg['tagline']) ?></p>
                            </div>

                            <div class="paket-price-row">
                                <span class="paket-price-amount"><?= htmlspecialchars($unggulan_pkg['harga_label']) ?></span>
                                <span class="paket-price-period">/ batch (All-In + Slot Teratas Beranda)</span>
                            </div>

                            <ul class="paket-feature-list">
                                <?php foreach ($unggulan_pkg['fitur'] as $fitur): ?>
                                    <li><i class="ri-checkbox-circle-fill"></i> <span><?= htmlspecialchars($fitur) ?></span></li>
                                <?php endforeach; ?>
                            </ul>

                            <div class="paket-card-cta">
                                <?php if ($paket_aktif === 'unggulan'): ?>
                                    <button type="button" class="btn btn-orange w-100" disabled style="opacity:0.85; cursor:default;">
                                        <i class="ri-vip-crown-fill"></i> Paket Unggulan Aktif
                                    </button>
                                <?php elseif ($pending_order !== null): ?>
                                    <button type="button" class="btn btn-orange w-100" disabled style="opacity:0.65; cursor:not-allowed;">
                                        <i class="ri-time-line"></i> Menunggu Konfirmasi Admin
                                    </button>
                                <?php elseif ($paket_aktif === 'reguler' && $upgrade_pkg): ?>
                                    <button type="button"
                                            class="btn btn-orange w-100 btn-lg open-paket-modal"
                                            data-kode="upgrade_unggulan"
                                            data-nama="<?= htmlspecialchars($upgrade_pkg['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-harga="<?= htmlspecialchars($upgrade_pkg['harga_label'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-periode="<?= htmlspecialchars($upgrade_pkg['periode'], ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="ri-rocket-2-fill"></i> Upgrade ke Unggulan (+Rp 100.000)
                                    </button>
                                <?php else: ?>
                                    <button type="button"
                                            class="btn btn-orange w-100 btn-lg open-paket-modal"
                                            data-kode="unggulan"
                                            data-nama="<?= htmlspecialchars($unggulan_pkg['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-harga="<?= htmlspecialchars($unggulan_pkg['harga_label'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-periode="<?= htmlspecialchars($unggulan_pkg['periode'], ENT_QUOTES, 'UTF-8') ?>">
                                        Pilih Paket Unggulan (All-In) <i class="ri-arrow-right-up-line"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endif; ?>
                </div>
            </section>

            <!-- ================= 3. RIWAYAT PENGAJUAN PAKET INSTANSI ================= -->
            <section class="dash-section">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-history-line"></i> Riwayat Pengajuan Paket Instansi</h2>
                        <p>Catatan seluruh permintaan aktivasi &amp; upgrade paket layanan instansi Anda bersama Admin SIMBA.</p>
                    </div>
                </div>

                <div class="table-card">
                    <?php if (count($riwayat_orders) > 0): ?>
                        <div class="table-responsive">
                            <table class="modern-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Paket Layanan</th>
                                        <th>Biaya Paket</th>
                                        <th>Tanggal Ajuan</th>
                                        <th>Catatan Provider &amp; Admin</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach ($riwayat_orders as $ord):
                                        $st_ord = strtolower(trim((string) ($ord['status_order'] ?? 'menunggu_konfirmasi')));
                                        $ord_cls   = 'badge-pending';
                                        $ord_icon  = 'ri-time-line';
                                        $ord_label = 'Menunggu Konfirmasi';
                                        if ($st_ord === 'aktif') {
                                            $ord_cls   = 'badge-approved';
                                            $ord_icon  = 'ri-checkbox-circle-fill';
                                            $ord_label = 'Aktif';
                                        } elseif ($st_ord === 'ditolak') {
                                            $ord_cls   = 'badge-rejected';
                                            $ord_icon  = 'ri-close-circle-fill';
                                            $ord_label = 'Ditolak';
                                        }
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($ord['nama_paket']) ?></strong>
                                            <div style="font-size:0.76rem; color:var(--text-muted); margin-top:2px;">
                                                Order #<?= (int) $ord['id_order'] ?> &bull; Kode: <code><?= htmlspecialchars($ord['kode_paket']) ?></code>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="ipk-tag">Rp <?= number_format((int) ($ord['harga'] ?? 0), 0, ',', '.') ?></span>
                                        </td>
                                        <td style="font-size:0.85rem; color:var(--text-muted);">
                                            <?= !empty($ord['created_at']) ? date('d M Y, H:i', strtotime($ord['created_at'])) . ' WIB' : '-' ?>
                                        </td>
                                        <td style="max-width:300px;">
                                            <?php if (!empty($ord['catatan_provider'])): ?>
                                                <div style="font-size:0.82rem; color:var(--text-dark);">
                                                    <strong>Anda:</strong> <?= htmlspecialchars($ord['catatan_provider']) ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($ord['catatan_admin'])): ?>
                                                <div class="catatan-box">
                                                    <strong>Admin SIMBA:</strong> <?= htmlspecialchars($ord['catatan_admin']) ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (empty($ord['catatan_provider']) && empty($ord['catatan_admin'])): ?>
                                                <span style="font-size:0.8rem; color:#9f92b0;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status-badge <?= $ord_cls ?>">
                                                <i class="<?= $ord_icon ?>"></i> <?= $ord_label ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="ri-vip-crown-line"></i>
                            <h4>Belum Ada Riwayat Pengajuan Paket</h4>
                            <p>Pilih Paket Reguler Batch (Rp 100.000) atau Paket Unggulan Batch All-In (Rp 200.000) di atas untuk mulai mengajukan kerja sama.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <!-- ================= MODAL KONFIRMASI PENGAJUAN PAKET ================= -->
    <div class="modal-backdrop" id="paketOrderModal">
        <div class="modal-box modal-lg">
            <div class="modal-header">
                <h3>Ajukan Aktivasi Paket Layanan</h3>
                <button type="button" class="modal-close" id="closePaketModal"><i class="ri-close-line"></i></button>
            </div>
            <p class="modal-desc" id="paketModalDesc">Kirim permintaan aktivasi paket layanan ke Admin SIMBA.</p>

            <div class="paket-modal-summary">
                <div>
                    <span style="font-size:0.74rem; font-weight:700; text-transform:uppercase; color:var(--text-muted);">Paket Dipilih</span>
                    <strong id="paketModalNama" style="display:block; font-size:1.05rem; color:var(--purple-dark);">-</strong>
                    <small id="paketModalPeriode" style="color:var(--text-muted); font-size:0.8rem;">-</small>
                </div>
                <span class="paket-modal-price" id="paketModalHarga">Rp 0</span>
            </div>

            <form action="../provider/proses_paket_provider.php" method="POST">
                <input type="hidden" name="kode_paket" id="paketKodeInput" value="">

                <div class="dash-form-group">
                    <label for="catatanProvider">Catatan untuk Admin SIMBA (Opsional)</label>
                    <textarea id="catatanProvider" name="catatan_provider" rows="3" class="dash-textarea"
                              placeholder="Contoh: Nomor WA PIC aktif 0812-xxxx-xxxx, siap penandatanganan MOU & konfirmasi transfer besok pukul 10.00 WIB."></textarea>
                    <span class="file-hint">Kesepakatan MOU &amp; pembayaran dilakukan administratif di luar sistem bersama Admin SIMBA.</span>
                </div>

                <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:18px;">
                    <button type="button" class="btn btn-outline-purple" id="cancelPaketModal">Batal</button>
                    <button type="submit" class="btn btn-orange">
                        <i class="ri-send-plane-fill"></i> Kirim Pengajuan Paket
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

        // Modal Pengajuan Paket Layanan
        const paketModal    = document.getElementById('paketOrderModal');
        const closePaketBtn = document.getElementById('closePaketModal');
        const cancelPaket   = document.getElementById('cancelPaketModal');

        document.querySelectorAll('.open-paket-modal').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('paketKodeInput').value = btn.dataset.kode || '';
                document.getElementById('paketModalNama').textContent = btn.dataset.nama || '-';
                document.getElementById('paketModalHarga').textContent = btn.dataset.harga || '-';
                document.getElementById('paketModalPeriode').textContent = btn.dataset.periode || '';
                paketModal.classList.add('show');
            });
        });

        [closePaketBtn, cancelPaket].forEach(el => {
            if (el) el.addEventListener('click', () => paketModal.classList.remove('show'));
        });
        if (paketModal) {
            paketModal.addEventListener('click', (e) => {
                if (e.target === paketModal) paketModal.classList.remove('show');
            });
        }
    </script>
    <script src="../assets/js/dashboard.js?v=<?= $js_dash_v ?>"></script>
</body>
</html>
