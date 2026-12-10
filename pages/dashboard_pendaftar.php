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

// Ambil data profil akademik pendaftar
$stmt_user = mysqli_prepare($conn, "SELECT nama_lengkap, email, nim, universitas, jenjang, jurusan, ipk, semester, no_hp FROM users WHERE id_user = ?");
mysqli_stmt_bind_param($stmt_user, "i", $id_user);
mysqli_stmt_execute($stmt_user);
$profil_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_user)) ?: [
    'nama_lengkap' => $_SESSION['nama'],
    'email'        => '',
    'nim'          => '',
    'universitas'  => '',
    'jenjang'      => '',
    'jurusan'      => '',
    'ipk'          => '',
    'semester'     => '',
    'no_hp'        => ''
];

// Ambil daftar program beasiswa yang sudah disetujui Admin SIMBA (defensif untuk semua versi tabel DB)
$has_status_review = false;
$res_sr = @mysqli_query($conn, "SHOW COLUMNS FROM beasiswa LIKE 'status_review'");
if ($res_sr && mysqli_num_rows($res_sr) > 0) {
    $has_status_review = true;
}
$where_approved = $has_status_review ? "WHERE LOWER(COALESCE(status_review, 'disetujui')) = 'disetujui'" : "";

try {
    $beasiswa = mysqli_query($conn, "SELECT * FROM beasiswa $where_approved ORDER BY is_unggulan DESC, id_beasiswa DESC");
    if (!$beasiswa) {
        $beasiswa = mysqli_query($conn, "SELECT * FROM beasiswa $where_approved ORDER BY id_beasiswa DESC");
    }
} catch (mysqli_sql_exception $e) {
    $beasiswa = mysqli_query($conn, "SELECT * FROM beasiswa ORDER BY id_beasiswa DESC");
}

// Hitung jumlah custom tahapan seleksi per beasiswa (defensif)
$tahap_count_by_bid = [];
$res_tt = @mysqli_query($conn, "SHOW TABLES LIKE 'beasiswa_tahap'");
if ($res_tt && mysqli_num_rows($res_tt) > 0) {
    $q_tc = @mysqli_query($conn, "SELECT id_beasiswa, COUNT(*) AS jml FROM beasiswa_tahap GROUP BY id_beasiswa");
    while ($q_tc && ($tc = mysqli_fetch_assoc($q_tc))) {
        $tahap_count_by_bid[(int) $tc['id_beasiswa']] = (int) $tc['jml'];
    }
}
$list_beasiswa = [];
$opsi_jenjang  = [];
$opsi_jurusan  = [];
if ($beasiswa) {
    while ($row = mysqli_fetch_assoc($beasiswa)) {
        $list_beasiswa[] = $row;
        $j = trim($row['jenjang'] ?? '');
        $p = trim($row['jurusan'] ?? '');
        if ($j !== '' && !in_array($j, $opsi_jenjang, true)) $opsi_jenjang[] = $j;
        if ($p !== '' && !in_array($p, $opsi_jurusan, true)) $opsi_jurusan[] = $p;
    }
}

// Ambil riwayat pendaftaran user + peta status per id_beasiswa
$riwayat = mysqli_query($conn, "
    SELECT p.*, b.nama_beasiswa, b.penyelenggara
    FROM pendaftaran p
    JOIN beasiswa b ON p.id_beasiswa = b.id_beasiswa
    WHERE p.id_user = $id_user
    ORDER BY p.id_pendaftaran DESC
");

$list_riwayat   = [];
$status_by_id   = [];
$total_proses   = 0;
$total_diterima = 0;
$total_revisi   = 0;
$notif_items    = [];

if ($riwayat) {
    while ($row = mysqli_fetch_assoc($riwayat)) {
        $list_riwayat[] = $row;
        $status_by_id[(int)$row['id_beasiswa']] = $row['status'];
        $st = strtolower($row['status'] ?? 'menunggu');
        if (str_contains($st, 'terima') || str_contains($st, 'lolos')) {
            $total_diterima++;
            $notif_items[] = ['type' => 'success', 'msg' => "Selamat! Lamaranmu di <strong>" . htmlspecialchars($row['nama_beasiswa']) . "</strong> berstatus <strong>Diterima</strong>."];
        } elseif (str_contains($st, 'revisi')) {
            $total_revisi++;
            $total_proses++;
            $notif_items[] = ['type' => 'warning', 'msg' => "Perhatian: Berkas lamaranmu di <strong>" . htmlspecialchars($row['nama_beasiswa']) . "</strong> perlu <strong>Revisi</strong>. Silakan periksa catatan admin & unggah ulang berkas."];
        } elseif (str_contains($st, 'tolak') || str_contains($st, 'gagal')) {
            $notif_items[] = ['type' => 'info', 'msg' => "Lamaranmu di <strong>" . htmlspecialchars($row['nama_beasiswa']) . "</strong> berstatus <strong>Ditolak</strong>."];
        } else {
            $total_proses++;
        }
    }
}

$profil_lengkap = !empty($profil_user['nim']) && !empty($profil_user['jenjang']) && !empty($profil_user['jurusan']);
$css_style_v    = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v     = @filemtime('../assets/css/dashboard.css') ?: time();
$js_dash_v      = @filemtime('../assets/js/dashboard.js') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pendaftar — SIMBA</title>
    <link rel="icon" type="image/png" href="../assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= $css_style_v ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= $css_dash_v ?>">
</head>
<body class="dash-body" id="dashBody">

    <!-- ================= FLOATING SIDEBAR (GAYA STOREUI + COLLAPSIBLE) ================= -->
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
            <a href="#ringkasan" class="menu-item active" title="Ringkasan">
                <i class="ri-pie-chart-2-line"></i>
                <span class="sidebar-text">Ringkasan</span>
            </a>
            <a href="#katalog-beasiswa" class="menu-item" title="Eksplorasi Beasiswa">
                <i class="ri-graduation-cap-line"></i>
                <span class="sidebar-text">Eksplorasi Beasiswa</span>
            </a>
            <a href="monitoring_status.php" class="menu-item" title="Monitoring Status Proses">
                <i class="ri-radar-line"></i>
                <span class="sidebar-text">Monitoring Status</span>
                <?php if ($total_revisi > 0): ?>
                    <span class="notif-badge" title="Ada berkas perlu revisi"><?= $total_revisi ?></span>
                <?php endif; ?>
            </a>
            <a href="#status-pendaftaran" class="menu-item" title="Status Lamaran">
                <i class="ri-file-list-3-line"></i>
                <span class="sidebar-text">Status Lamaran</span>
            </a>

            <span class="menu-label sidebar-text mt-section">AKUN & PROFIL</span>
            <a href="#profil-akademik" class="menu-item" id="openAcademicModalBtn" title="Profil Akademik">
                <i class="ri-user-settings-line"></i>
                <span class="sidebar-text">Profil Akademik</span>
            </a>
            <a href="#profil-modal" class="menu-item" id="openProfileBtn" title="Foto Profil">
                <i class="ri-camera-lens-line"></i>
                <span class="sidebar-text">Ubah Foto Profil</span>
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

    <!-- ================= KONTEN UTAMA DASBOR ================= -->
    <main class="dash-main">
        <!-- Topbar dengan Profil & Trigger Foto -->
        <header class="dash-topbar">
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka Menu">
                    <i class="ri-menu-2-line"></i>
                </button>
                <div>
                    <h1>Dashboard Mahasiswa</h1>
                    <p>Selamat datang kembali, <strong><?= htmlspecialchars($profil_user['nama_lengkap']) ?></strong>!</p>
                </div>
            </div>

            <div class="topbar-right">
                <div class="user-profile-pill" id="profilePill" title="Klik untuk ganti foto profil">
                    <div class="profile-avatar-wrap">
                        <img src="" alt="Foto Profil" id="headerAvatarImg" class="avatar-img hidden">
                        <span id="headerAvatarInitial"><?= strtoupper(substr($profil_user['nama_lengkap'], 0, 1)) ?></span>
                        <div class="cam-badge"><i class="ri-camera-fill"></i></div>
                    </div>
                    <div class="profile-meta">
                        <strong><?= htmlspecialchars($profil_user['nama_lengkap']) ?></strong>
                        <span><?= !empty($profil_user['nim']) ? 'NIM ' . htmlspecialchars($profil_user['nim']) : 'Mahasiswa Pendaftar' ?></span>
                    </div>
                </div>
            </div>
        </header>

        <div class="dash-content">
            <!-- Alert Notifikasi Aksi -->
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

            <!-- Notifikasi Status Seleksi Terbaru (Diterima / Revisi / Ditolak) -->
            <?php if (count($notif_items) > 0): ?>
                <?php $top_notif = $notif_items[0]; ?>
                <div class="dash-alert alert-<?= $top_notif['type'] ?>">
                    <i class="ri-notification-3-fill"></i>
                    <span><?= $top_notif['msg'] ?> <a href="#status-pendaftaran" style="font-weight:800; text-decoration:underline;">Lihat Detail &rarr;</a></span>
                </div>
            <?php endif; ?>

            <!-- 0. BANNER PROFIL AKADEMIK MAHASISWA -->
            <section class="profile-banner-card" id="profil-akademik">
                <div class="profile-banner-info">
                    <div class="summary-icon icon-purple"><i class="ri-graduation-cap-fill"></i></div>
                    <div class="profile-banner-details">
                        <h4>Profil Akademik Mahasiswa</h4>
                        <p><?= $profil_lengkap ? 'Data akademikmu sudah tersimpan dan siap digunakan untuk pendaftaran beasiswa.' : 'Lengkapi NIM, jenjang, jurusan, dan IPK terakhirmu agar proses pendaftaran lebih cepat.' ?></p>
                        <div class="profile-chips">
                            <span class="profile-chip">NIM: <?= htmlspecialchars($profil_user['nim'] ?: 'Belum diisi') ?></span>
                            <span class="profile-chip">Universitas: <?= htmlspecialchars($profil_user['universitas'] ?: 'Belum diisi') ?></span>
                            <span class="profile-chip">Jenjang: <?= htmlspecialchars($profil_user['jenjang'] ?: 'Belum diisi') ?></span>
                            <span class="profile-chip">Jurusan: <?= htmlspecialchars($profil_user['jurusan'] ?: 'Belum diisi') ?></span>
                            <span class="profile-chip">Semester: <?= !empty($profil_user['semester']) ? htmlspecialchars((string)$profil_user['semester']) : '-' ?></span>
                            <span class="profile-chip">IPK: <?= ($profil_user['ipk'] !== null && $profil_user['ipk'] !== '') ? number_format((float)$profil_user['ipk'], 2) : '-' ?></span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-outline-purple" id="editAcademicBtn">
                    <i class="ri-edit-box-line"></i> <?= $profil_lengkap ? 'Edit Profil' : 'Lengkapi Profil' ?>
                </button>
            </section>

            <!-- 1. KARTU STATISTIK RINGKASAN -->
            <section class="summary-grid" id="ringkasan">
                <div class="summary-card card-purple-grad">
                    <div class="summary-icon"><i class="ri-award-fill"></i></div>
                    <div>
                        <span class="summary-label">Beasiswa Tersedia</span>
                        <h3><?= count($list_beasiswa) ?> Program</h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon icon-orange"><i class="ri-time-fill"></i></div>
                    <div>
                        <span class="summary-label">Sedang Diproses / Revisi</span>
                        <h3><?= $total_proses ?> Berkas</h3>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon icon-green"><i class="ri-checkbox-circle-fill"></i></div>
                    <div>
                        <span class="summary-label">Beasiswa Diterima</span>
                        <h3><?= $total_diterima ?> Program</h3>
                    </div>
                </div>
            </section>

            <!-- 2. KATALOG & FILTER BEASISWA TERSEDIA -->
            <section class="dash-section" id="katalog-beasiswa">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-compass-3-fill"></i> Eksplorasi & Daftar Beasiswa</h2>
                        <p>Saring program berdasarkan jenjang atau jurusan, lalu unggah KTM & Transkrip Nilai untuk mendaftar.</p>
                    </div>
                    <div class="filter-controls">
                        <select id="filterJenjang" class="filter-select" aria-label="Filter Jenjang">
                            <option value="">Semua Jenjang</option>
                            <?php foreach ($opsi_jenjang as $j): ?>
                                <option value="<?= htmlspecialchars(strtolower($j), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($j) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="filterJurusan" class="filter-select" aria-label="Filter Jurusan">
                            <option value="">Semua Jurusan</option>
                            <?php foreach ($opsi_jurusan as $p): ?>
                                <option value="<?= htmlspecialchars(strtolower($p), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="filterKuota" class="filter-select" aria-label="Filter Kuota">
                            <option value="">Semua Kuota</option>
                            <option value="besar">Kuota Besar (&ge; 50)</option>
                            <option value="terbatas">Kuota Terbatas (&lt; 50)</option>
                        </select>
                        <div class="search-box">
                            <i class="ri-search-line"></i>
                            <input type="text" id="searchBeasiswa" placeholder="Cari nama / penyelenggara...">
                        </div>
                        <button type="button" id="resetBeasiswaFilter" class="btn-reset-filter" title="Atur ulang semua filter dan pencarian">
                            <i class="ri-refresh-line"></i> Reset Filter
                        </button>
                    </div>
                </div>

                <?php if (count($list_beasiswa) > 0): ?>
                    <div class="beasiswa-grid" id="beasiswaGrid">
                        <?php foreach ($list_beasiswa as $b):
                            $bid          = (int)$b['id_beasiswa'];
                            $already      = $status_by_id[$bid] ?? null;
                            $status_b     = strtolower($b['status'] ?? 'aktif');
                            $is_expired   = !empty($b['deadline']) && $b['deadline'] < date('Y-m-d');
                            $is_open      = ($status_b === 'aktif' && !$is_expired);
                            $b_jenjang    = $b['jenjang'] ?? 'S1 / D3';
                            $b_jurusan    = $b['jurusan'] ?? 'Semua Jurusan';
                            $b_provider   = $b['penyelenggara'] ?? 'SIMBA Foundation';
                            $b_kuota      = (int)($b['kuota'] ?? 0);
                            $sisa_kuota   = ($b_kuota > 0 && function_exists('simba_get_sisa_kuota'))
                                ? (int) simba_get_sisa_kuota($conn, $bid)
                                : $b_kuota;
                            $is_kuota_penuh = ($b_kuota > 0 && $sisa_kuota <= 0);
                            $is_kuota_low   = (!$is_kuota_penuh && $b_kuota > 0 && ($sisa_kuota <= 5 || ($sisa_kuota / max(1, $b_kuota)) <= 0.2));

                            $sisa_label = '';
                            $sisa_cls   = '';
                            if (!empty($b['deadline'])) {
                                $diff_d = (int) round((strtotime($b['deadline']) - strtotime(date('Y-m-d'))) / 86400);
                                if ($diff_d < 0) {
                                    $sisa_label = 'Berakhir';
                                    $sisa_cls   = 'deadline-soon';
                                } elseif ($diff_d === 0) {
                                    $sisa_label = 'Hari Terakhir';
                                    $sisa_cls   = 'deadline-soon';
                                } elseif ($diff_d <= 5) {
                                    $sisa_label = $diff_d . ' Hari Lagi';
                                    $sisa_cls   = 'deadline-soon';
                                } else {
                                    $sisa_label = $diff_d . ' Hari Lagi';
                                }
                            }
                        ?>
                            <div class="beasiswa-card <?= $is_kuota_penuh ? 'is-quota-full' : '' ?>"
                                 data-title="<?= htmlspecialchars(strtolower($b['nama_beasiswa'] . ' ' . $b_provider . ' ' . $b['deskripsi']), ENT_QUOTES, 'UTF-8') ?>"
                                 data-jenjang="<?= htmlspecialchars(strtolower($b_jenjang), ENT_QUOTES, 'UTF-8') ?>"
                                 data-jurusan="<?= htmlspecialchars(strtolower($b_jurusan), ENT_QUOTES, 'UTF-8') ?>"
                                 data-kuota="<?= $b_kuota ?>"
                                 data-sisa-kuota="<?= $sisa_kuota ?>">
                                <div class="b-card-top">
                                    <?php if ($is_kuota_penuh): ?>
                                        <span class="kuota-pill kuota-full" title="Kuota penerima program beasiswa ini telah terpenuhi">
                                            <i class="ri-error-warning-fill"></i> Kuota Penuh
                                        </span>
                                    <?php else: ?>
                                        <span class="kuota-pill <?= $is_kuota_low ? 'kuota-low' : '' ?>" title="Tersedia <?= $sisa_kuota ?> dari total <?= $b_kuota ?> kuota penerima">
                                            <i class="ri-group-line"></i> Sisa <?= $sisa_kuota ?> / <?= $b_kuota ?> Kuota
                                        </span>
                                    <?php endif; ?>
                                    <span class="deadline-pill <?= $sisa_cls ?>" title="Batas daftar: <?= htmlspecialchars($b['deadline'] ?? '-') ?>">
                                        <i class="ri-calendar-event-line"></i>
                                        <?= !empty($b['deadline']) ? date('d M Y', strtotime($b['deadline'])) : '-' ?>
                                        <?= $sisa_label !== '' ? ' • ' . $sisa_label : '' ?>
                                    </span>
                                </div>

                                <div class="b-meta-tags">
                                    <span class="meta-tag tag-provider"><i class="ri-building-2-line"></i> <?= htmlspecialchars($b_provider) ?></span>
                                    <span class="meta-tag"><i class="ri-graduation-cap-line"></i> <?= htmlspecialchars($b_jenjang) ?></span>
                                    <span class="meta-tag"><i class="ri-book-open-line"></i> <?= htmlspecialchars($b_jurusan) ?></span>
                                    <?php if (!empty($tahap_count_by_bid[$bid])): ?>
                                        <span class="meta-tag"><i class="ri-flow-chart"></i> <?= (int) $tahap_count_by_bid[$bid] ?> Tahap</span>
                                    <?php endif; ?>
                                    <?php if ($is_open && !$is_kuota_penuh): ?>
                                        <span class="meta-tag" style="background:#dcfce7; color:#15803d;"><i class="ri-checkbox-circle-line"></i> Dibuka</span>
                                    <?php elseif ($is_open && $is_kuota_penuh): ?>
                                        <span class="meta-tag tag-closed"><i class="ri-forbid-line"></i> Kuota Penuh</span>
                                    <?php else: ?>
                                        <span class="meta-tag tag-closed"><i class="ri-lock-line"></i> Ditutup</span>
                                    <?php endif; ?>
                                </div>

                                <h3><?= htmlspecialchars($b['nama_beasiswa']) ?></h3>
                                <p class="b-desc"><?= htmlspecialchars($b['deskripsi']) ?></p>

                                <?php if ($already !== null): ?>
                                    <a href="monitoring_status.php" class="btn btn-outline-purple w-100">
                                        <i class="ri-checkbox-circle-line"></i> Sudah Terdaftar (<?= htmlspecialchars(ucfirst($already)) ?>)
                                    </a>
                                <?php elseif ($is_open && $is_kuota_penuh): ?>
                                    <button type="button" class="btn btn-quota-full w-100" disabled>
                                        <i class="ri-forbid-line"></i> Kuota Penuh
                                    </button>
                                <?php elseif ($is_open): ?>
                                    <a href="daftar_beasiswa.php?id=<?= $bid ?>" class="btn btn-orange w-100">
                                        Daftar Sekarang <i class="ri-arrow-right-up-line"></i>
                                    </a>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline-purple w-100" disabled style="opacity:0.6; cursor:not-allowed;">
                                        Pendaftaran Ditutup
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="empty-state hidden" id="beasiswaFilterEmpty" style="margin-top: 12px;">
                        <i class="ri-search-eye-line"></i>
                        <h4>Program Beasiswa Tidak Ditemukan</h4>
                        <p>Tidak ada program yang cocok dengan filter atau kata kunci pencarianmu. Coba atur ulang filter di atas.</p>
                        <button type="button" class="btn btn-outline-purple" id="resetBeasiswaFilterEmpty" style="margin-top: 14px; padding: 9px 20px; font-size: 0.86rem;">
                            <i class="ri-refresh-line"></i> Reset Filter
                        </button>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="ri-folder-open-line"></i>
                        <h4>Belum Ada Program Beasiswa Aktif</h4>
                        <p>Silakan cek kembali secara berkala untuk pembaruan pembukaan beasiswa terbaru.</p>
                    </div>
                <?php endif; ?>
            </section>

            <!-- 3. STATUS PENDAFTARAN SAYA -->
            <section class="dash-section" id="status-pendaftaran">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-file-check-fill"></i> Status Pendaftaran Saya</h2>
                        <p>Pantau progres seleksi, catatan admin verifikator, dan hasil akhir beasiswa yang kamu ajukan.</p>
                    </div>
                </div>

                <div class="table-card">
                    <?php if (count($list_riwayat) > 0): ?>
                        <div class="table-responsive">
                            <table class="modern-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Program Beasiswa</th>
                                        <th>IPK & Alasan</th>
                                        <th>Berkas Syarat</th>
                                        <th>Tahap & Status</th>
                                        <th>Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach ($list_riwayat as $r):
                                        $status_raw = strtolower($r['status'] ?? 'menunggu');
                                        $badge_class = 'badge-pending';
                                        $badge_icon  = 'ri-time-line';
                                        if (str_contains($status_raw, 'terima') || str_contains($status_raw, 'lolos')) {
                                            $badge_class = 'badge-approved';
                                            $badge_icon  = 'ri-checkbox-circle-line';
                                        } elseif (str_contains($status_raw, 'revisi')) {
                                            $badge_class = 'badge-revisi';
                                            $badge_icon  = 'ri-edit-circle-line';
                                        } elseif (str_contains($status_raw, 'tolak') || str_contains($status_raw, 'gagal')) {
                                            $badge_class = 'badge-rejected';
                                            $badge_icon  = 'ri-close-circle-line';
                                        }
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($r['nama_beasiswa']) ?></strong>
                                            <div style="font-size:0.78rem; color:var(--text-muted); margin-top:2px;">
                                                <?= htmlspecialchars($r['penyelenggara'] ?? 'SIMBA Foundation') ?>
                                            </div>
                                        </td>
                                        <td style="max-width:240px;">
                                            <span class="ipk-tag"><?= number_format((float)$r['ipk'], 2) ?></span>
                                            <?php if (!empty($r['alasan_mendaftar'])): ?>
                                                <p style="font-size:0.8rem; color:var(--text-muted); margin-top:6px;">
                                                    <?= htmlspecialchars($r['alasan_mendaftar']) ?>
                                                </p>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="doc-links">
                                                <?php if (!empty($r['file_ktm'])): ?>
                                                    <a href="../<?= htmlspecialchars($r['file_ktm']) ?>" target="_blank" class="doc-link">
                                                        <i class="ri-id-card-line"></i> KTM
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (!empty($r['file_transkrip'])): ?>
                                                    <a href="../<?= htmlspecialchars($r['file_transkrip']) ?>" target="_blank" class="doc-link">
                                                        <i class="ri-file-text-line"></i> Transkrip
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (!empty($r['file_pendukung'])): ?>
                                                    <a href="../<?= htmlspecialchars($r['file_pendukung']) ?>" target="_blank" class="doc-link">
                                                        <i class="ri-attachment-2"></i> Pendukung
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (empty($r['file_ktm']) && empty($r['file_transkrip']) && empty($r['file_pendukung'])): ?>
                                                    <span style="font-size:0.78rem; color:#9f92b0;">-</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php
                                                $tahap_r       = simba_normalize_tahap($r['tahap_verifikasi'] ?? null, $r['status'] ?? 'menunggu');
                                                $tahap_order_r = simba_get_tahap_order($tahap_r);
                                                $tahap_label_r = simba_get_tahap_label($tahap_r);
                                                $dot_mod_r     = '';
                                                if ($status_raw === 'diterima') $dot_mod_r = 'dot-approved';
                                                elseif ($status_raw === 'revisi') $dot_mod_r = 'dot-revisi';
                                                elseif ($status_raw === 'ditolak') $dot_mod_r = 'dot-rejected';
                                            ?>
                                            <div class="mini-stage-pill">
                                                <i class="ri-flag-2-line"></i> Tahap <?= $tahap_order_r ?>/5 • <?= htmlspecialchars($tahap_label_r) ?>
                                            </div>
                                            <div style="margin-bottom:6px;">
                                                <span class="status-badge <?= $badge_class ?>">
                                                    <i class="<?= $badge_icon ?>"></i>
                                                    <?= htmlspecialchars(ucfirst($r['status'])) ?>
                                                </span>
                                            </div>
                                            <div class="mini-stage-dots" title="Progres tahap verifikasi <?= $tahap_order_r ?> dari 5">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <span class="<?= $i <= $tahap_order_r ? 'filled ' . $dot_mod_r : '' ?>"></span>
                                                <?php endfor; ?>
                                            </div>
                                            <?php if (!empty($r['catatan_admin'])): ?>
                                                <div class="catatan-box">
                                                    <strong>Catatan Admin:</strong> <?= htmlspecialchars($r['catatan_admin']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div style="display:flex; flex-direction:column; gap:6px; align-items:flex-start;">
                                                <a href="monitoring_status.php?id=<?= (int)$r['id_pendaftaran'] ?>"
                                                   class="doc-link" style="padding: 6px 12px; font-size:0.8rem;">
                                                    <i class="ri-radar-line"></i> Pantau Proses
                                                </a>
                                                <?php if ($status_raw === 'revisi'): ?>
                                                    <a href="daftar_beasiswa.php?revisi=<?= (int)$r['id_pendaftaran'] ?>"
                                                       class="status-badge badge-revisi" style="text-decoration:none;">
                                                        <i class="ri-upload-2-line"></i> Perbaiki Berkas
                                                    </a>
                                                <?php elseif ($status_raw === 'diterima'): ?>
                                                    <a href="cetak_bukti.php?id=<?= (int)$r['id_pendaftaran'] ?>"
                                                       class="btn btn-orange" style="padding: 6px 13px; font-size:0.78rem; border-radius:50px;">
                                                        <i class="ri-printer-line"></i> Cetak Bukti Lolos
                                                    </a>
                                                <?php else: ?>
                                                    <span style="font-size:0.78rem; color:var(--text-muted);">
                                                        <?= !empty($r['tanggal_daftar']) ? date('d M Y', strtotime($r['tanggal_daftar'])) : '-' ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="ri-file-search-line"></i>
                            <h4>Belum Ada Riwayat Pendaftaran</h4>
                            <p>Kamu belum mendaftar ke program beasiswa mana pun. Pilih program di atas untuk mulai mendaftar!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <!-- ================= MODAL PROFIL AKADEMIK MAHASISWA ================= -->
    <div class="modal-backdrop" id="academicModal">
        <div class="modal-box modal-lg">
            <div class="modal-header">
                <h3>Profil Akademik Mahasiswa</h3>
                <button type="button" class="modal-close" id="closeAcademicModal"><i class="ri-close-line"></i></button>
            </div>
            <p class="modal-desc">Lengkapi biodata akademikmu agar mempermudah verifikasi oleh panitia beasiswa.</p>

            <form action="../pendaftar/proses_profil.php" method="POST">
                <div class="form-grid-2">
                    <div class="dash-form-group">
                        <label for="profNama">Nama Lengkap</label>
                        <input type="text" id="profNama" name="nama_lengkap" class="dash-input"
                               value="<?= htmlspecialchars($profil_user['nama_lengkap']) ?>" required>
                    </div>
                    <div class="dash-form-group">
                        <label for="profUniversitas">Asal Universitas / Perguruan Tinggi</label>
                        <input type="text" id="profUniversitas" name="universitas" class="dash-input"
                               value="<?= htmlspecialchars($profil_user['universitas'] ?? '') ?>" placeholder="Contoh: Universitas Katolik Soegijapranata">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="dash-form-group">
                        <label for="profNim">NIM</label>
                        <input type="text" id="profNim" name="nim" class="dash-input"
                               value="<?= htmlspecialchars($profil_user['nim'] ?? '') ?>" placeholder="Contoh: 24.N1.0023">
                    </div>
                    <div class="dash-form-group">
                        <label for="profJenjang">Jenjang Pendidikan</label>
                        <select id="profJenjang" name="jenjang" class="dash-select">
                            <option value="">-- Pilih Jenjang --</option>
                            <?php foreach (['D3', 'S1', 'S2'] as $opt_j): ?>
                                <option value="<?= $opt_j ?>" <?= (($profil_user['jenjang'] ?? '') === $opt_j) ? 'selected' : '' ?>><?= $opt_j ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="dash-form-group">
                        <label for="profJurusan">Jurusan / Program Studi</label>
                        <input type="text" id="profJurusan" name="jurusan" class="dash-input"
                               value="<?= htmlspecialchars($profil_user['jurusan'] ?? '') ?>" placeholder="Contoh: Sistem Informasi">
                    </div>
                    <div class="dash-form-group">
                        <label for="profIpk">IPK Saat Ini</label>
                        <input type="number" id="profIpk" name="ipk" step="0.01" min="0" max="4" class="dash-input"
                               value="<?= ($profil_user['ipk'] !== null && $profil_user['ipk'] !== '') ? htmlspecialchars($profil_user['ipk']) : '' ?>" placeholder="Contoh: 3.75">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="dash-form-group">
                        <label for="profSemester">Semester Saat Ini</label>
                        <select id="profSemester" name="semester" class="dash-select">
                            <option value="">-- Pilih Semester --</option>
                            <?php for ($s = 1; $s <= 14; $s++): ?>
                                <option value="<?= $s ?>" <?= ((string)($profil_user['semester'] ?? '') === (string)$s) ? 'selected' : '' ?>>Semester <?= $s ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="dash-form-group">
                        <label for="profNoHp">No. HP / WhatsApp</label>
                        <input type="tel" id="profNoHp" name="no_hp" class="dash-input"
                               value="<?= htmlspecialchars($profil_user['no_hp'] ?? '') ?>" placeholder="Contoh: 081234567890">
                    </div>
                </div>

                <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:18px;">
                    <button type="button" class="btn btn-outline-purple" id="cancelAcademicModal">Batal</button>
                    <button type="submit" class="btn btn-orange">
                        <i class="ri-save-3-line"></i> Simpan Profil
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= MODAL UPLOAD FOTO PROFIL ================= -->
    <div class="modal-backdrop" id="photoModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Foto Profil Mahasiswa</h3>
                <button class="modal-close" id="closeModal"><i class="ri-close-line"></i></button>
            </div>
            <p class="modal-desc">Unggah foto formal atau semi-formal terbaikmu untuk ditampilkan pada profil pendaftar SIMBA.</p>

            <div class="modal-preview-area">
                <div class="big-avatar-preview" id="modalPreviewBox">
                    <img src="" alt="Preview" id="modalAvatarImg" class="hidden">
                    <span id="modalAvatarInitial"><?= strtoupper(substr($profil_user['nama_lengkap'], 0, 1)) ?></span>
                </div>
            </div>

            <div class="modal-actions">
                <label for="photoInput" class="btn btn-orange w-100">
                    <i class="ri-upload-cloud-2-line"></i> Pilih Foto dari Perangkat
                </label>
                <input type="file" id="photoInput" accept="image/*" hidden>
                <button type="button" class="btn btn-outline-purple w-100" id="removePhotoBtn">
                    Hapus Foto
                </button>
            </div>
        </div>
    </div>

    <script>
        const dashBody = document.getElementById('dashBody');
        const sidebar = document.getElementById('sidebar');
        const collapseBtn = document.getElementById('collapseBtn');
        const collapseIcon = document.getElementById('collapseIcon');
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');

        // 1. Toggle Hide / Collapse Sidebar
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

        // 2. Active State Menu Sidebar
        document.querySelectorAll('.sidebar-menu .menu-item[href^="#"]').forEach(link => {
            link.addEventListener('click', function() {
                if (this.id === 'openProfileBtn' || this.id === 'openAcademicModalBtn') return;
                document.querySelectorAll('.sidebar-menu .menu-item').forEach(el => el.classList.remove('active'));
                this.classList.add('active');
                if (window.innerWidth <= 820) sidebar.classList.remove('open');
            });
        });

        // 3. Pencarian & Filter Beasiswa (Nama + Jenjang + Jurusan + Kuota)
        const searchInput        = document.getElementById('searchBeasiswa');
        const filterJenjang      = document.getElementById('filterJenjang');
        const filterJurusan      = document.getElementById('filterJurusan');
        const filterKuota        = document.getElementById('filterKuota');
        const resetFilterBtn     = document.getElementById('resetBeasiswaFilter');
        const resetFilterEmptyEl = document.getElementById('resetBeasiswaFilterEmpty');
        const cards              = document.querySelectorAll('#beasiswaGrid .beasiswa-card');
        const emptyFilterEl      = document.getElementById('beasiswaFilterEmpty');

        function applyBeasiswaFilters() {
            const kw = searchInput ? searchInput.value.toLowerCase().trim() : '';
            const fj = filterJenjang ? filterJenjang.value.toLowerCase().trim() : '';
            const fp = filterJurusan ? filterJurusan.value.toLowerCase().trim() : '';
            const fk = filterKuota ? filterKuota.value : '';
            let visibleCount = 0;

            cards.forEach(card => {
                const title   = card.getAttribute('data-title') || '';
                const jenjang = card.getAttribute('data-jenjang') || '';
                const jurusan = card.getAttribute('data-jurusan') || '';
                const kuota   = parseInt(card.getAttribute('data-kuota') || '0', 10);

                const matchKw = !kw || title.includes(kw);
                const matchJ  = !fj || jenjang.includes(fj) || jenjang.includes('semua');
                const matchP  = !fp || jurusan.includes(fp) || jurusan.includes('semua');
                const matchK  = !fk || (fk === 'besar' ? kuota >= 50 : kuota < 50);

                const show = (matchKw && matchJ && matchP && matchK);
                card.style.display = show ? 'flex' : 'none';
                if (show) visibleCount++;
            });

            if (emptyFilterEl) {
                emptyFilterEl.classList.toggle('hidden', visibleCount > 0 || cards.length === 0);
            }

            if (resetFilterBtn) {
                const hasFilter = Boolean(kw || fj || fp || fk);
                resetFilterBtn.classList.toggle('has-active-filter', hasFilter);
            }
        }

        function resetBeasiswaFilters() {
            if (searchInput) searchInput.value = '';
            if (filterJenjang) filterJenjang.value = '';
            if (filterJurusan) filterJurusan.value = '';
            if (filterKuota) filterKuota.value = '';
            applyBeasiswaFilters();
        }

        if (searchInput) searchInput.addEventListener('input', applyBeasiswaFilters);
        if (filterJenjang) filterJenjang.addEventListener('change', applyBeasiswaFilters);
        if (filterJurusan) filterJurusan.addEventListener('change', applyBeasiswaFilters);
        if (filterKuota) filterKuota.addEventListener('change', applyBeasiswaFilters);
        if (resetFilterBtn) resetFilterBtn.addEventListener('click', resetBeasiswaFilters);
        if (resetFilterEmptyEl) resetFilterEmptyEl.addEventListener('click', resetBeasiswaFilters);

        // 4. Modal Profil Akademik
        const academicModal = document.getElementById('academicModal');
        const editAcademicBtn = document.getElementById('editAcademicBtn');
        const openAcademicModalBtn = document.getElementById('openAcademicModalBtn');
        const closeAcademicModal = document.getElementById('closeAcademicModal');
        const cancelAcademicModal = document.getElementById('cancelAcademicModal');

        [editAcademicBtn, openAcademicModalBtn].forEach(trigger => {
            if (trigger) {
                trigger.addEventListener('click', (e) => {
                    e.preventDefault();
                    academicModal.classList.add('show');
                    if (window.innerWidth <= 820) sidebar.classList.remove('open');
                });
            }
        });
        [closeAcademicModal, cancelAcademicModal].forEach(el => {
            if (el) el.addEventListener('click', () => academicModal.classList.remove('show'));
        });
        academicModal.addEventListener('click', (e) => {
            if (e.target === academicModal) academicModal.classList.remove('show');
        });

        // 7. Upload & Preview Foto Profil Mahasiswa
        const photoModal = document.getElementById('photoModal');
        const profilePill = document.getElementById('profilePill');
        const openProfileBtn = document.getElementById('openProfileBtn');
        const closeModal = document.getElementById('closeModal');
        const photoInput = document.getElementById('photoInput');
        const removePhotoBtn = document.getElementById('removePhotoBtn');

        const headerAvatarImg = document.getElementById('headerAvatarImg');
        const headerAvatarInitial = document.getElementById('headerAvatarInitial');
        const modalAvatarImg = document.getElementById('modalAvatarImg');
        const modalAvatarInitial = document.getElementById('modalAvatarInitial');

        const storageKey = 'simba_avatar_user_<?= $id_user ?>';

        function applyAvatar(dataUrl) {
            if (dataUrl) {
                headerAvatarImg.src = dataUrl;
                modalAvatarImg.src = dataUrl;
                headerAvatarImg.classList.remove('hidden');
                modalAvatarImg.classList.remove('hidden');
                headerAvatarInitial.classList.add('hidden');
                modalAvatarInitial.classList.add('hidden');
            } else {
                headerAvatarImg.classList.add('hidden');
                modalAvatarImg.classList.add('hidden');
                headerAvatarInitial.classList.remove('hidden');
                modalAvatarInitial.classList.remove('hidden');
            }
        }

        applyAvatar(localStorage.getItem(storageKey));

        [profilePill, openProfileBtn].forEach(trigger => {
            if (trigger) {
                trigger.addEventListener('click', (e) => {
                    e.preventDefault();
                    photoModal.classList.add('show');
                    if (window.innerWidth <= 820) sidebar.classList.remove('open');
                });
            }
        });

        closeModal.addEventListener('click', () => photoModal.classList.remove('show'));
        photoModal.addEventListener('click', (e) => {
            if (e.target === photoModal) photoModal.classList.remove('show');
        });

        photoInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (ev) => {
                localStorage.setItem(storageKey, ev.target.result);
                applyAvatar(ev.target.result);
            };
            reader.readAsDataURL(file);
        });

        removePhotoBtn.addEventListener('click', () => {
            localStorage.removeItem(storageKey);
            photoInput.value = '';
            applyAvatar(null);
        });
    </script>
    <script src="../assets/js/dashboard.js?v=<?= $js_dash_v ?>"></script>
</body>
</html>
