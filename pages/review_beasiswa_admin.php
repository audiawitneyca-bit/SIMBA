<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

// Deteksi defensif tabel/kolom 3-aktor backend
$b_cols = [];
$res_bc = @mysqli_query($conn, "SHOW COLUMNS FROM beasiswa");
if ($res_bc) {
    while ($c = mysqli_fetch_assoc($res_bc)) {
        $b_cols[$c['Field']] = true;
    }
}
$has_id_provider   = isset($b_cols['id_provider']);
$has_status_review = isset($b_cols['status_review']);

$has_provider_table = false;
$res_pt = @mysqli_query($conn, "SHOW TABLES LIKE 'provider_profiles'");
if ($res_pt && mysqli_num_rows($res_pt) > 0) {
    $has_provider_table = true;
}

$has_tahap_table = false;
$res_tt = @mysqli_query($conn, "SHOW TABLES LIKE 'beasiswa_tahap'");
if ($res_tt && mysqli_num_rows($res_tt) > 0) {
    $has_tahap_table = true;
}

// Filter tab aktif (?tab=menunggu_review|disetujui|ditolak|semua|paket|instansi)
$active_tab = isset($_GET['tab']) ? strtolower(trim($_GET['tab'])) : 'menunggu_review';
if (!in_array($active_tab, ['menunggu_review', 'disetujui', 'ditolak', 'semua', 'paket', 'instansi'], true)) {
    $active_tab = 'menunggu_review';
}

// Ambil seluruh pengajuan paket layanan Provider secara defensif
$paket_orders      = function_exists('simba_get_all_paket_orders') ? simba_get_all_paket_orders($conn) : [];
$cnt_paket_pending = 0;
foreach ($paket_orders as $po) {
    if (strtolower(trim((string) ($po['status_order'] ?? ''))) === 'menunggu_konfirmasi') {
        $cnt_paket_pending++;
    }
}

// Ambil seluruh akun instansi Provider untuk verifikasi anti-SCAM (ACC Admin) secara defensif
$instansi_list        = function_exists('simba_get_all_provider_verifikasi') ? simba_get_all_provider_verifikasi($conn) : [];
$cnt_instansi_pending = 0;
foreach ($instansi_list as $ins) {
    if (strtolower(trim((string) ($ins['status_verifikasi'] ?? ''))) === 'menunggu_verifikasi') {
        $cnt_instansi_pending++;
    }
}

// Ambil seluruh pengajuan program beasiswa beserta profil instansi provider (jika tersedia)
$list_all       = [];
$cnt_menunggu   = 0;
$cnt_disetujui  = 0;
$cnt_ditolak    = 0;
$tahap_by_bid   = [];

if ($has_id_provider && $has_provider_table) {
    $sql = "
        SELECT b.*,
               u.nama_lengkap AS akun_pic_nama, u.email AS akun_email,
               pp.nama_instansi, pp.jenis_instansi, pp.no_legalitas, pp.website,
               pp.media_sosial, pp.email_resmi, pp.no_telp_instansi, pp.alamat_instansi,
               pp.nama_pic, pp.jabatan_pic, pp.no_hp_pic, pp.deskripsi_instansi, pp.file_legalitas
        FROM beasiswa b
        LEFT JOIN users u ON b.id_provider = u.id_user
        LEFT JOIN provider_profiles pp ON b.id_provider = pp.id_user
        ORDER BY FIELD(COALESCE(b.status_review, 'disetujui'), 'menunggu_review', 'ditolak', 'disetujui'), b.id_beasiswa DESC
    ";
} else {
    $sql = "SELECT b.* FROM beasiswa b ORDER BY b.id_beasiswa DESC";
}

$res_list = @mysqli_query($conn, $sql);
if ($res_list) {
    while ($row = mysqli_fetch_assoc($res_list)) {
        $sr = strtolower(trim((string) ($row['status_review'] ?? 'disetujui')));
        if ($sr === 'menunggu_review') $cnt_menunggu++;
        elseif ($sr === 'ditolak') $cnt_ditolak++;
        else {
            $sr = 'disetujui';
            $cnt_disetujui++;
        }
        $row['_sr_norm'] = $sr;
        $list_all[] = $row;

        if ($has_tahap_table) {
            $bid = (int) $row['id_beasiswa'];
            $qt = @mysqli_prepare($conn, "SELECT * FROM beasiswa_tahap WHERE id_beasiswa = ? ORDER BY urutan ASC, id_tahap ASC");
            if ($qt) {
                mysqli_stmt_bind_param($qt, "i", $bid);
                if (@mysqli_stmt_execute($qt)) {
                    $rt = mysqli_stmt_get_result($qt);
                    while ($rt && ($tr = mysqli_fetch_assoc($rt))) {
                        $tahap_by_bid[$bid][] = $tr;
                    }
                }
            }
        }
    }
}

$filtered_list = array_values(array_filter($list_all, function ($item) use ($active_tab) {
    if ($active_tab === 'semua') return true;
    return $item['_sr_norm'] === $active_tab;
}));

$css_style_v = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v  = @filemtime('../assets/css/dashboard.css') ?: time();
$js_dash_v   = @filemtime('../assets/js/dashboard.js') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Pengajuan Beasiswa Provider — SIMBA Admin</title>
    <link rel="icon" type="image/png" href="../assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= $css_style_v ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= $css_dash_v ?>">
</head>
<body class="dash-body" id="dashBody">

    <!-- ================= FLOATING SIDEBAR ADMIN SIMBA ================= -->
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
            <a href="dashboard_admin.php" class="menu-item" title="Ringkasan Admin">
                <i class="ri-pie-chart-2-line"></i>
                <span class="sidebar-text">Ringkasan</span>
            </a>
            <a href="review_beasiswa_admin.php" class="menu-item active" title="Review Beasiswa Provider">
                <i class="ri-shield-check-line"></i>
                <span class="sidebar-text">Review Beasiswa</span>
                <?php $tot_admin_badge = $cnt_menunggu + $cnt_paket_pending + $cnt_instansi_pending; ?>
                <?php if ($tot_admin_badge > 0): ?>
                    <span class="notif-badge" title="Pengajuan instansi / program / paket menunggu review"><?= $tot_admin_badge ?></span>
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

    <!-- ================= KONTEN UTAMA REVIEW ADMIN SIMBA ================= -->
    <main class="dash-main">
        <header class="dash-topbar">
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn"><i class="ri-menu-2-line"></i></button>
                <div>
                    <h1>Review Pengajuan Beasiswa Provider</h1>
                    <p>Verifikasi keabsahan instansi (anti-SCAM), detail program, dan rangkaian tahapan sebelum menyetujui tayang ke portal utama SIMBA.</p>
                </div>
            </div>
            <div class="topbar-right">
                <span class="role-badge"><i class="ri-shield-star-fill"></i> Kurator Admin SIMBA</span>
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

            <!-- Tab Filter Status Review -->
            <div class="monitor-tabs" role="tablist" aria-label="Filter Status Review Beasiswa & Paket">
                <a href="review_beasiswa_admin.php?tab=menunggu_review" class="monitor-tab tab-revisi <?= $active_tab === 'menunggu_review' ? 'active' : '' ?>">
                    <span class="tab-dot"></span> Menunggu Review (<?= $cnt_menunggu ?>)
                </a>
                <a href="review_beasiswa_admin.php?tab=disetujui" class="monitor-tab tab-approved <?= $active_tab === 'disetujui' ? 'active' : '' ?>">
                    <span class="tab-dot"></span> Disetujui / Tayang (<?= $cnt_disetujui ?>)
                </a>
                <a href="review_beasiswa_admin.php?tab=ditolak" class="monitor-tab tab-rejected <?= $active_tab === 'ditolak' ? 'active' : '' ?>">
                    <span class="tab-dot"></span> Ditolak (<?= $cnt_ditolak ?>)
                </a>
                <a href="review_beasiswa_admin.php?tab=semua" class="monitor-tab <?= $active_tab === 'semua' ? 'active' : '' ?>">
                    <span class="tab-dot"></span> Semua Pengajuan (<?= count($list_all) ?>)
                </a>
                <a href="review_beasiswa_admin.php?tab=instansi" class="monitor-tab tab-instansi <?= $active_tab === 'instansi' ? 'active' : '' ?>">
                    <i class="ri-shield-check-fill" style="color:var(--purple);"></i> Verifikasi Instansi (Anti-SCAM)
                    <?php if ($cnt_instansi_pending > 0): ?>
                        <span class="tab-count-badge"><?= $cnt_instansi_pending ?></span>
                    <?php endif; ?>
                </a>
                <a href="review_beasiswa_admin.php?tab=paket" class="monitor-tab tab-paket <?= $active_tab === 'paket' ? 'active' : '' ?>">
                    <i class="ri-vip-crown-fill" style="color:var(--orange);"></i> Konfirmasi Paket Provider
                    <?php if ($cnt_paket_pending > 0): ?>
                        <span class="tab-count-badge"><?= $cnt_paket_pending ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <?php if ($active_tab === 'instansi'): ?>
                <!-- ================= TAB VERIFIKASI INSTANSI PROVIDER (ANTI-SCAM GATE) ================= -->
                <div class="dash-alert alert-info" data-persist="true">
                    <i class="ri-shield-user-fill"></i>
                    <span><strong>Verifikasi Instansi Provider (Anti-SCAM):</strong> Periksa keabsahan identitas, nomor legalitas, website, PIC, dan dokumen SK/NPWP instansi. Setelah klik <strong>ACC / Verifikasi Instansi</strong>, menu Paket &amp; Program Beasiswa di akun Provider akan otomatis terbuka.</span>
                </div>

                <?php if (count($instansi_list) > 0): ?>
                    <div class="review-queue-list">
                        <?php foreach ($instansi_list as $inst):
                            $pid          = (int) $inst['id_provider'];
                            $sv           = strtolower(trim((string) ($inst['status_verifikasi'] ?? 'belum_lengkap')));
                            $inst_nm      = trim((string) ($inst['nama_instansi'] ?? '')) !== '' ? $inst['nama_instansi'] : ($inst['akun_pic_nama'] ?? 'Akun Provider #' . $pid);
                            $check_inst   = function_exists('simba_validate_provider_anti_scam') ? simba_validate_provider_anti_scam($inst) : ['complete' => true, 'missing' => []];
                            $inst_ok_data = !empty($check_inst['complete']);

                            $sv_cls = 'badge-pending';
                            $sv_lbl = 'Belum Lengkap';
                            if ($sv === 'terverifikasi') {
                                $sv_cls = 'badge-approved';
                                $sv_lbl = 'Terverifikasi Admin SIMBA';
                            } elseif ($sv === 'menunggu_verifikasi') {
                                $sv_cls = 'badge-revisi';
                                $sv_lbl = 'Menunggu ACC Admin';
                            } elseif ($sv === 'ditolak') {
                                $sv_cls = 'badge-rejected';
                                $sv_lbl = 'Ditolak Admin';
                            }
                        ?>
                            <article class="review-program-card paket-admin-card <?= $sv === 'menunggu_verifikasi' ? 'is-pending-order' : '' ?>">
                                <div class="review-program-head">
                                    <div>
                                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:6px;">
                                            <span class="status-badge <?= $sv_cls ?>"><?= $sv_lbl ?></span>
                                            <?php if (!empty($inst['jenis_instansi'])): ?>
                                                <span class="meta-tag tag-provider"><i class="ri-government-line"></i> <?= htmlspecialchars($inst['jenis_instansi']) ?></span>
                                            <?php endif; ?>
                                            <span class="meta-tag">ID Provider #<?= $pid ?></span>
                                            <?php if (!$inst_ok_data): ?>
                                                <span class="status-badge badge-pending" style="font-size:0.74rem; padding:3px 10px;">
                                                    Kurang <?= count($check_inst['missing'] ?? []) ?> field wajib
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <h3>
                                            <i class="ri-building-4-fill" style="color:var(--purple);"></i>
                                            <?= htmlspecialchars($inst_nm) ?>
                                        </h3>
                                    </div>
                                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                        <?php if (!empty($inst['file_legalitas'])): ?>
                                            <a href="../<?= htmlspecialchars($inst['file_legalitas']) ?>" target="_blank" class="doc-link" style="padding:8px 14px;">
                                                <i class="ri-file-shield-2-line"></i> Lihat Dokumen Legalitas (SK/NPWP)
                                            </a>
                                        <?php else: ?>
                                            <span class="status-badge badge-rejected" style="font-size:0.76rem;">
                                                <i class="ri-alert-fill"></i> Dokumen Legalitas Belum Diunggah
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="applicant-meta-grid" style="margin-bottom:12px;">
                                    <div class="applicant-meta-item">
                                        <span>No. Legalitas / SK / NPWP</span>
                                        <strong><?= htmlspecialchars($inst['no_legalitas'] ?: 'Belum diisi') ?></strong>
                                    </div>
                                    <div class="applicant-meta-item">
                                        <span>Website &amp; Media Sosial</span>
                                        <strong>
                                            <?php if (!empty($inst['website'])): ?>
                                                <a href="<?= htmlspecialchars($inst['website']) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--purple); text-decoration:underline;">
                                                    <?= htmlspecialchars($inst['website']) ?> <i class="ri-external-link-line"></i>
                                                </a>
                                            <?php else: ?>
                                                Belum diisi
                                            <?php endif; ?>
                                            <?= !empty($inst['media_sosial']) ? ' • ' . htmlspecialchars($inst['media_sosial']) : '' ?>
                                        </strong>
                                    </div>
                                    <div class="applicant-meta-item">
                                        <span>Email Resmi &amp; Telepon</span>
                                        <strong><?= htmlspecialchars(($inst['email_resmi'] ?: ($inst['akun_email'] ?? '-')) . ' • ' . ($inst['no_telp_instansi'] ?: '-')) ?></strong>
                                    </div>
                                    <div class="applicant-meta-item">
                                        <span>Penanggung Jawab (PIC)</span>
                                        <strong>
                                            <?= htmlspecialchars($inst['nama_pic'] ?: ($inst['akun_pic_nama'] ?? '-')) ?>
                                            <?= !empty($inst['jabatan_pic']) ? ' (' . htmlspecialchars($inst['jabatan_pic']) . ')' : '' ?>
                                            <?= !empty($inst['no_hp_pic']) ? ' • WA: ' . htmlspecialchars($inst['no_hp_pic']) : '' ?>
                                        </strong>
                                    </div>
                                    <div class="applicant-meta-item">
                                        <span>Alamat Kantor</span>
                                        <strong><?= htmlspecialchars($inst['alamat_instansi'] ?: 'Belum diisi') ?></strong>
                                    </div>
                                    <div class="applicant-meta-item">
                                        <span>Terdaftar / Diverifikasi</span>
                                        <strong>
                                            <?= !empty($inst['akun_dibuat']) ? date('d M Y', strtotime($inst['akun_dibuat'])) : '-' ?>
                                            <?= !empty($inst['verified_at']) ? ' • ACC: ' . date('d M Y, H:i', strtotime($inst['verified_at'])) : '' ?>
                                        </strong>
                                    </div>
                                </div>

                                <?php if (!empty($inst['deskripsi_instansi'])): ?>
                                    <div class="audit-note" style="margin-top:0; margin-bottom:14px;">
                                        <i class="ri-information-line"></i>
                                        <div><strong>Deskripsi Instansi:</strong> <?= nl2br(htmlspecialchars($inst['deskripsi_instansi'])) ?></div>
                                    </div>
                                <?php endif; ?>

                                <form action="../admin/proses_verifikasi_provider.php" method="POST" class="review-decision-bar">
                                    <input type="hidden" name="id_provider" value="<?= $pid ?>">
                                    <div style="flex:1; min-width:240px;">
                                        <label for="catatanVerifInst<?= $pid ?>" style="display:block; font-size:0.78rem; font-weight:700; color:var(--purple-dark); margin-bottom:5px;">
                                            Catatan Verifikasi Admin SIMBA (tampil di Dashboard &amp; Profil Provider)
                                        </label>
                                        <input type="text" id="catatanVerifInst<?= $pid ?>" name="catatan_verifikasi" class="dash-input"
                                               value="<?= htmlspecialchars($inst['catatan_verifikasi'] ?? '') ?>"
                                               placeholder="Contoh: Dokumen SK Kemenkumham & website resmi valid / Alasan penolakan jika ditolak...">
                                    </div>
                                    <div class="review-decision-actions">
                                        <?php if ($inst_ok_data): ?>
                                            <button type="submit" name="keputusan" value="terverifikasi" class="btn btn-orange">
                                                <i class="ri-verified-badge-fill"></i> ACC / Verifikasi Instansi
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-quota-full" disabled title="Provider belum melengkapi seluruh profil & dokumen legalitas wajib">
                                                <i class="ri-lock-2-line"></i> Data Belum Lengkap
                                            </button>
                                        <?php endif; ?>
                                        <button type="submit" name="keputusan" value="ditolak" class="btn btn-reject-outline"
                                                onclick="return confirm('Tolak verifikasi instansi ini? Pastikan alasan sudah ditulis pada kolom catatan.')">
                                            <i class="ri-close-circle-line"></i> Tolak
                                        </button>
                                    </div>
                                </form>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="ri-building-2-line"></i>
                        <h4>Belum Ada Akun Provider Terdaftar</h4>
                        <p>Akun instansi yang mendaftar sebagai Provider Beasiswa akan muncul di sini untuk diverifikasi legalitasnya oleh Admin SIMBA.</p>
                    </div>
                <?php endif; ?>

            <?php elseif ($active_tab === 'paket'): ?>
                <!-- ================= TAB KONFIRMASI PAKET LAYANAN PROVIDER ================= -->
                <div class="dash-alert alert-info" data-persist="true">
                    <i class="ri-handshake-fill"></i>
                    <span><strong>Aktivasi Paket Layanan Provider:</strong> Setelah kesepakatan MOU &amp; pembayaran administratif (Rp 100.000 Reguler / Rp 200.000 Unggulan / +Rp 100.000 Upgrade) dikonfirmasi di luar sistem, klik <strong>Aktifkan Paket</strong> agar status paket &amp; slot unggulan instansi aktif otomatis di portal.</span>
                </div>

                <?php if (count($paket_orders) > 0): ?>
                    <div class="review-queue-list">
                        <?php foreach ($paket_orders as $ord):
                            $oid        = (int) $ord['id_order'];
                            $st_ord     = strtolower(trim((string) ($ord['status_order'] ?? 'menunggu_konfirmasi')));
                            $inst_name  = trim((string) ($ord['nama_instansi'] ?? '')) !== '' ? $ord['nama_instansi'] : ($ord['akun_pic_nama'] ?? 'Provider Instansi');
                            $is_upg     = in_array(strtolower((string) ($ord['kode_paket'] ?? '')), ['unggulan', 'upgrade_unggulan'], true);

                            $ord_cls    = 'badge-pending';
                            $ord_label  = 'Menunggu Konfirmasi';
                            if ($st_ord === 'aktif') { $ord_cls = 'badge-approved'; $ord_label = 'Paket Aktif'; }
                            elseif ($st_ord === 'ditolak') { $ord_cls = 'badge-rejected'; $ord_label = 'Ditolak'; }
                        ?>
                            <article class="review-program-card paket-admin-card <?= $st_ord === 'menunggu_konfirmasi' ? 'is-pending-order' : '' ?>">
                                <div class="review-program-head">
                                    <div>
                                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:6px;">
                                            <span class="status-badge <?= $ord_cls ?>"><?= $ord_label ?></span>
                                            <span class="meta-tag tag-provider">
                                                <i class="ri-building-2-line"></i> <?= htmlspecialchars($inst_name) ?>
                                            </span>
                                            <?php if (!empty($ord['jenis_instansi'])): ?>
                                                <span class="meta-tag"><?= htmlspecialchars($ord['jenis_instansi']) ?></span>
                                            <?php endif; ?>
                                            <span class="meta-tag">Order #<?= $oid ?></span>
                                        </div>
                                        <h3>
                                            <i class="<?= $is_upg ? 'ri-vip-crown-fill' : 'ri-server-line' ?>" style="color:var(--orange);"></i>
                                            <?= htmlspecialchars($ord['nama_paket']) ?>
                                        </h3>
                                    </div>
                                    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                                        <span class="paket-order-price-pill">
                                            Rp <?= number_format((int) ($ord['harga'] ?? 0), 0, ',', '.') ?>
                                        </span>
                                        <span class="deadline-pill">
                                            <i class="ri-time-line"></i>
                                            <?= !empty($ord['created_at']) ? date('d M Y, H:i', strtotime($ord['created_at'])) : '-' ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="applicant-meta-grid" style="margin-bottom:14px;">
                                    <div class="applicant-meta-item">
                                        <span>Instansi &amp; PIC</span>
                                        <strong><?= htmlspecialchars($inst_name) ?> (<?= htmlspecialchars($ord['akun_pic_nama'] ?? '-') ?>)</strong>
                                    </div>
                                    <div class="applicant-meta-item">
                                        <span>Kontak Email / Telepon</span>
                                        <strong><?= htmlspecialchars(($ord['akun_email'] ?? '-') . (!empty($ord['no_telp_instansi']) ? ' • ' . $ord['no_telp_instansi'] : '')) ?></strong>
                                    </div>
                                    <div class="applicant-meta-item">
                                        <span>Paket Saat Ini di Profil</span>
                                        <strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($ord['paket_aktif'] ?? 'belum_aktif')))) ?></strong>
                                    </div>
                                    <div class="applicant-meta-item">
                                        <span>Kode Paket Diajukan</span>
                                        <strong><code><?= htmlspecialchars($ord['kode_paket']) ?></code></strong>
                                    </div>
                                </div>

                                <?php if (!empty($ord['catatan_provider'])): ?>
                                    <div class="audit-note" style="margin-top:0; margin-bottom:14px;">
                                        <i class="ri-chat-3-line"></i>
                                        <div><strong>Catatan Provider:</strong> <?= nl2br(htmlspecialchars($ord['catatan_provider'])) ?></div>
                                    </div>
                                <?php endif; ?>

                                <form action="../admin/proses_paket_admin.php" method="POST" class="review-decision-bar">
                                    <input type="hidden" name="id_order" value="<?= $oid ?>">
                                    <div style="flex:1; min-width:240px;">
                                        <label for="catatanPaket<?= $oid ?>" style="display:block; font-size:0.78rem; font-weight:700; color:var(--purple-dark); margin-bottom:5px;">
                                            Catatan Konfirmasi Admin SIMBA (tampil di Riwayat Paket Provider)
                                        </label>
                                        <input type="text" id="catatanPaket<?= $oid ?>" name="catatan_admin" class="dash-input"
                                               value="<?= htmlspecialchars($ord['catatan_admin'] ?? '') ?>"
                                               placeholder="Contoh: MOU & pembayaran Rp <?= number_format((int) ($ord['harga'] ?? 0), 0, ',', '.') ?> terkonfirmasi. Paket aktif!">
                                    </div>
                                    <div class="review-decision-actions">
                                        <button type="submit" name="keputusan" value="aktif" class="btn btn-orange">
                                            <i class="ri-checkbox-circle-fill"></i> Aktifkan Paket
                                        </button>
                                        <button type="submit" name="keputusan" value="ditolak" class="btn btn-reject-outline"
                                                onclick="return confirm('Tolak pengajuan paket layanan ini?')">
                                            <i class="ri-close-circle-line"></i> Tolak
                                        </button>
                                    </div>
                                </form>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="ri-vip-crown-line"></i>
                        <h4>Belum Ada Pengajuan Paket Provider</h4>
                        <p>Permintaan aktivasi Paket Reguler Batch (Rp 100.000), Paket Unggulan Batch (Rp 200.000), atau Upgrade Unggulan dari Provider akan muncul di sini.</p>
                    </div>
                <?php endif; ?>

            <?php elseif (count($filtered_list) > 0): ?>
                <div class="review-queue-list">
                    <?php foreach ($filtered_list as $item):
                        $bid     = (int) $item['id_beasiswa'];
                        $sr      = $item['_sr_norm'];
                        $stages  = $tahap_by_bid[$bid] ?? [];
                        $inst_nm = $item['nama_instansi'] ?? ($item['penyelenggara'] ?? 'SIMBA Foundation');
                        $is_from_provider = !empty($item['id_provider']);

                        $sr_badge_cls = 'badge-pending';
                        $sr_label     = 'Menunggu Review Admin';
                        if ($sr === 'disetujui') { $sr_badge_cls = 'badge-approved'; $sr_label = 'Disetujui & Tayang'; }
                        elseif ($sr === 'ditolak') { $sr_badge_cls = 'badge-rejected'; $sr_label = 'Ditolak Admin'; }
                    ?>
                        <article class="review-program-card">
                            <div class="review-program-head">
                                <div>
                                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:6px;">
                                        <span class="status-badge <?= $sr_badge_cls ?>"><?= $sr_label ?></span>
                                        <span class="meta-tag tag-provider">
                                            <i class="ri-building-2-line"></i> <?= htmlspecialchars($inst_nm) ?>
                                        </span>
                                        <?php if (!empty($item['jenis_instansi'])): ?>
                                            <span class="meta-tag"><?= htmlspecialchars($item['jenis_instansi']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <h3><?= htmlspecialchars($item['nama_beasiswa']) ?></h3>
                                </div>
                                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                    <span class="kuota-pill"><i class="ri-group-line"></i> Kuota: <?= (int) ($item['kuota'] ?? 0) ?></span>
                                    <span class="deadline-pill"><i class="ri-calendar-event-line"></i> Deadline: <?= !empty($item['deadline']) ? date('d M Y', strtotime($item['deadline'])) : '-' ?></span>
                                </div>
                            </div>

                            <div class="review-program-grid">
                                <!-- KOLOM KIRI: PROFIL & LEGALITAS PROVIDER (ANTI-SCAM) -->
                                <div class="review-subpanel">
                                    <h4><i class="ri-shield-check-fill"></i> Verifikasi Identitas &amp; Legalitas Provider (Anti-SCAM)</h4>

                                    <?php if ($is_from_provider): ?>
                                        <div class="applicant-meta-grid" style="margin-bottom:12px;">
                                            <div class="applicant-meta-item">
                                                <span>Nama Resmi Instansi</span>
                                                <strong><?= htmlspecialchars($item['nama_instansi'] ?: '-') ?></strong>
                                            </div>
                                            <div class="applicant-meta-item">
                                                <span>No. Legalitas / SK / NPWP</span>
                                                <strong><?= htmlspecialchars($item['no_legalitas'] ?: 'Belum diisi') ?></strong>
                                            </div>
                                            <div class="applicant-meta-item">
                                                <span>Website Resmi</span>
                                                <strong>
                                                    <?php if (!empty($item['website'])): ?>
                                                        <a href="<?= htmlspecialchars($item['website']) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--purple); text-decoration:underline;">
                                                            <?= htmlspecialchars($item['website']) ?> <i class="ri-external-link-line"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>
                                                </strong>
                                            </div>
                                            <div class="applicant-meta-item">
                                                <span>Email &amp; Telepon Resmi</span>
                                                <strong><?= htmlspecialchars(($item['email_resmi'] ?? $item['akun_email'] ?? '-') . ' • ' . ($item['no_telp_instansi'] ?? '-')) ?></strong>
                                            </div>
                                            <div class="applicant-meta-item">
                                                <span>Penanggung Jawab (PIC)</span>
                                                <strong><?= htmlspecialchars(trim(($item['nama_pic'] ?? $item['akun_pic_nama'] ?? '-') . (!empty($item['jabatan_pic']) ? ' (' . $item['jabatan_pic'] . ')' : ''))) ?></strong>
                                            </div>
                                            <div class="applicant-meta-item">
                                                <span>Alamat Kantor</span>
                                                <strong><?= htmlspecialchars($item['alamat_instansi'] ?: '-') ?></strong>
                                            </div>
                                        </div>

                                        <?php if (!empty($item['file_legalitas'])): ?>
                                            <a href="../<?= htmlspecialchars($item['file_legalitas']) ?>" target="_blank" class="doc-link" style="padding:8px 14px;">
                                                <i class="ri-file-shield-2-line"></i> Periksa Dokumen Legalitas (<?= htmlspecialchars(basename($item['file_legalitas'])) ?>)
                                            </a>
                                        <?php else: ?>
                                            <span class="status-badge badge-rejected" style="font-size:0.76rem;">
                                                <i class="ri-alert-fill"></i> Dokumen Legalitas Belum Diunggah
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <p style="font-size:0.86rem; color:var(--text-muted);">
                                            Program internal SIMBA / legacy (dibuat sebelum modul akun Provider Instansi diaktifkan).
                                        </p>
                                    <?php endif; ?>
                                </div>

                                <!-- KOLOM KANAN: DETAIL PROGRAM & CUSTOM TAHAPAN -->
                                <div class="review-subpanel">
                                    <h4><i class="ri-award-fill"></i> Detail Program &amp; Rangkaian Tahapan Custom</h4>

                                    <p style="font-size:0.88rem; color:var(--text-dark); line-height:1.55; margin-bottom:10px;">
                                        <?= nl2br(htmlspecialchars($item['deskripsi'] ?? '-')) ?>
                                    </p>

                                    <?php if (!empty($item['benefit'])): ?>
                                        <div class="applicant-meta-item" style="margin-bottom:8px;">
                                            <span>Benefit / Cakupan Dana</span>
                                            <strong><?= htmlspecialchars($item['benefit']) ?></strong>
                                        </div>
                                    <?php endif; ?>

                                    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
                                        <span class="meta-tag"><i class="ri-graduation-cap-line"></i> <?= htmlspecialchars($item['jenjang'] ?? 'S1 / D3') ?></span>
                                        <span class="meta-tag"><i class="ri-book-open-line"></i> <?= htmlspecialchars($item['jurusan'] ?? 'Semua Jurusan') ?></span>
                                    </div>

                                    <div style="margin-top:10px;">
                                        <span style="display:block; font-size:0.78rem; font-weight:800; color:var(--purple); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:8px;">
                                            Rangkaian Tahapan Seleksi (<?= count($stages) > 0 ? count($stages) . ' Tahap Custom' : 'Tahap Standar SIMBA' ?>)
                                        </span>
                                        <?php if (count($stages) > 0): ?>
                                            <ol class="review-stage-ol">
                                                <?php foreach ($stages as $s_i => $st_row): ?>
                                                    <li>
                                                        <strong><?= ($s_i + 1) ?>. <?= htmlspecialchars($st_row['nama_tahap']) ?></strong>
                                                        <?php if (!empty($st_row['jadwal'])): ?>
                                                            <span class="stage-date-pill"><?= htmlspecialchars($st_row['jadwal']) ?></span>
                                                        <?php endif; ?>
                                                        <?php if (!empty($st_row['deskripsi_tahap'])): ?>
                                                            <small><?= htmlspecialchars($st_row['deskripsi_tahap']) ?></small>
                                                        <?php endif; ?>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ol>
                                        <?php else: ?>
                                            <p style="font-size:0.82rem; color:var(--text-muted);">Menggunakan 5 tahapan standar SIMBA.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- FORM KEPUTUSAN ADMIN SIMBA (TERIMA / TOLAK PROGRAM) -->
                            <form action="../admin/proses_review_beasiswa.php" method="POST" class="review-decision-bar">
                                <input type="hidden" name="id_beasiswa" value="<?= $bid ?>">
                                <div style="flex:1; min-width:240px;">
                                    <label for="catatanRev<?= $bid ?>" style="display:block; font-size:0.78rem; font-weight:700; color:var(--purple-dark); margin-bottom:5px;">
                                        Catatan Review Admin SIMBA (tampil di Dashboard Provider)
                                    </label>
                                    <input type="text" id="catatanRev<?= $bid ?>" name="catatan_review" class="dash-input"
                                           value="<?= htmlspecialchars($item['catatan_review'] ?? '') ?>"
                                           placeholder="Contoh: Legalitas terverifikasi, program layak tayang / Alasan penolakan jika ditolak...">
                                </div>
                                <div class="review-decision-actions">
                                    <button type="submit" name="keputusan" value="disetujui" class="btn btn-orange">
                                        <i class="ri-checkbox-circle-fill"></i> Setujui &amp; Tayangkan
                                    </button>
                                    <button type="submit" name="keputusan" value="ditolak" class="btn btn-reject-outline"
                                            onclick="return confirm('Tolak pengajuan program beasiswa ini? Pastikan alasan sudah ditulis pada kolom catatan.')">
                                        <i class="ri-close-circle-line"></i> Tolak Program
                                    </button>
                                </div>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="ri-shield-check-line"></i>
                    <h4>Tidak Ada Pengajuan di Tab Ini</h4>
                    <p>Belum ada pengajuan program beasiswa dari provider pada kategori status ini.</p>
                </div>
            <?php endif; ?>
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
