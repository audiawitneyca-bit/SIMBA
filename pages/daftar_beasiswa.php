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

// Ambil profil lengkap user untuk pre-fill otomatis
$stmt_user = mysqli_prepare($conn, "SELECT nama_lengkap, email, nim, universitas, jenjang, jurusan, ipk, semester, no_hp FROM users WHERE id_user = ?");
mysqli_stmt_bind_param($stmt_user, "i", $id_user);
mysqli_stmt_execute($stmt_user);
$profil_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_user)) ?: [
    'nama_lengkap' => $_SESSION['nama'] ?? 'Mahasiswa',
    'email'        => '',
    'nim'          => '',
    'universitas'  => '',
    'jenjang'      => '',
    'jurusan'      => '',
    'ipk'          => '',
    'semester'     => '',
    'no_hp'        => ''
];

// Mode Revisi (?revisi=id_pendaftaran) vs Mode Pendaftaran Baru (?id=id_beasiswa)
$revisi_id      = isset($_GET['revisi']) ? (int) $_GET['revisi'] : 0;
$id_beasiswa    = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$is_revisi_mode = false;
$revisi_data    = null;
$beasiswa       = null;
$already_app    = null;
$page_error     = '';

// Ambil semua beasiswa yang disetujui Admin SIMBA untuk opsi ganti program di Mode Pendaftaran Baru
$has_status_review = false;
$res_sr = @mysqli_query($conn, "SHOW COLUMNS FROM beasiswa LIKE 'status_review'");
if ($res_sr && mysqli_num_rows($res_sr) > 0) {
    $has_status_review = true;
}
$where_approved = $has_status_review ? "WHERE LOWER(COALESCE(status_review, 'disetujui')) = 'disetujui'" : "";

$all_beasiswa = [];
$q_all = mysqli_query($conn, "SELECT * FROM beasiswa $where_approved ORDER BY is_unggulan DESC, id_beasiswa DESC");
if ($q_all) {
    while ($b_row = mysqli_fetch_assoc($q_all)) {
        $all_beasiswa[] = $b_row;
    }
}

if ($revisi_id > 0) {
    $q_rev = mysqli_prepare($conn, "
        SELECT p.*, b.nama_beasiswa, b.penyelenggara, b.deskripsi, b.jenjang AS beasiswa_jenjang, b.jurusan AS beasiswa_jurusan, b.kuota, b.deadline, b.status AS beasiswa_status
        FROM pendaftaran p
        JOIN beasiswa b ON p.id_beasiswa = b.id_beasiswa
        WHERE p.id_pendaftaran = ? AND p.id_user = ?
    ");
    mysqli_stmt_bind_param($q_rev, "ii", $revisi_id, $id_user);
    mysqli_stmt_execute($q_rev);
    $revisi_data = mysqli_fetch_assoc(mysqli_stmt_get_result($q_rev));

    if (!$revisi_data || strtolower($revisi_data['status'] ?? '') !== 'revisi') {
        $page_error = "Data pengajuan revisi tidak ditemukan atau sudah tidak berstatus revisi.";
    } else {
        $is_revisi_mode = true;
        $beasiswa = $revisi_data;
        $id_beasiswa = (int) $revisi_data['id_beasiswa'];
    }
} else {
    if ($id_beasiswa <= 0 && count($all_beasiswa) > 0) {
        // Pilih program aktif pertama yang masih memiliki sisa kuota (fallback ke program aktif pertama)
        $fallback_open_id = 0;
        foreach ($all_beasiswa as $cand) {
            $st_c  = strtolower($cand['status'] ?? 'aktif');
            $exp_c = !empty($cand['deadline']) && $cand['deadline'] < date('Y-m-d');
            if ($st_c === 'aktif' && !$exp_c) {
                $cand_id    = (int) $cand['id_beasiswa'];
                $cand_kuota = (int) ($cand['kuota'] ?? 0);
                $cand_sisa  = ($cand_kuota > 0 && function_exists('simba_get_sisa_kuota'))
                    ? (int) simba_get_sisa_kuota($conn, $cand_id)
                    : $cand_kuota;
                if ($fallback_open_id === 0) {
                    $fallback_open_id = $cand_id;
                }
                if ($cand_kuota <= 0 || $cand_sisa > 0) {
                    $id_beasiswa = $cand_id;
                    break;
                }
            }
        }
        if ($id_beasiswa <= 0 && $fallback_open_id > 0) {
            $id_beasiswa = $fallback_open_id;
        }
    }

    if ($id_beasiswa > 0) {
        $q_b = mysqli_prepare($conn, "SELECT * FROM beasiswa WHERE id_beasiswa = ?");
        mysqli_stmt_bind_param($q_b, "i", $id_beasiswa);
        mysqli_stmt_execute($q_b);
        $beasiswa = mysqli_fetch_assoc(mysqli_stmt_get_result($q_b));
    }

    if (!$beasiswa) {
        $page_error = "Program beasiswa tidak ditemukan atau belum tersedia.";
    } else {
        $sr_b  = strtolower(trim((string) ($beasiswa['status_review'] ?? 'disetujui')));
        $st_b  = strtolower($beasiswa['status'] ?? 'aktif');
        $exp_b = !empty($beasiswa['deadline']) && $beasiswa['deadline'] < date('Y-m-d');
        if ($has_status_review && $sr_b !== 'disetujui') {
            $page_error = "Program beasiswa ini belum disetujui atau belum ditayangkan oleh Admin SIMBA.";
        } elseif ($st_b !== 'aktif') {
            $page_error = "Maaf, program beasiswa ini sedang ditutup oleh penyelenggara.";
        } elseif ($exp_b) {
            $page_error = "Maaf, batas waktu pendaftaran untuk program beasiswa ini telah berakhir (" . date('d M Y', strtotime($beasiswa['deadline'])) . ").";
        } else {
            // Cek anti-double-apply
            $q_dup = mysqli_prepare($conn, "SELECT id_pendaftaran, status, tahap_verifikasi FROM pendaftaran WHERE id_user = ? AND id_beasiswa = ?");
            mysqli_stmt_bind_param($q_dup, "ii", $id_user, $id_beasiswa);
            mysqli_stmt_execute($q_dup);
            $already_app = mysqli_fetch_assoc(mysqli_stmt_get_result($q_dup));
        }
    }
}

// Hitung sisa hari deadline
$sisa_hari_text  = '';
$sisa_hari_class = 'deadline-open';
if ($beasiswa && !empty($beasiswa['deadline'])) {
    $today_ts    = strtotime(date('Y-m-d'));
    $deadline_ts = strtotime($beasiswa['deadline']);
    $diff_days   = (int) round(($deadline_ts - $today_ts) / 86400);
    if ($diff_days < 0) {
        $sisa_hari_text  = 'Pendaftaran Berakhir';
        $sisa_hari_class = 'deadline-soon';
    } elseif ($diff_days === 0) {
        $sisa_hari_text  = 'Hari Ini Terakhir!';
        $sisa_hari_class = 'deadline-soon';
    } elseif ($diff_days <= 5) {
        $sisa_hari_text  = $diff_days . ' Hari Lagi';
        $sisa_hari_class = 'deadline-soon';
    } else {
        $sisa_hari_text  = $diff_days . ' Hari Tersisa';
        $sisa_hari_class = 'deadline-open';
    }
}

// Nilai pre-fill form
$val_nama        = $profil_user['nama_lengkap'] ?? '';
$val_email       = $profil_user['email'] ?? '';
$val_nim         = $profil_user['nim'] ?? '';
$val_universitas = $is_revisi_mode ? ($revisi_data['universitas'] ?? $profil_user['universitas'] ?? '') : ($profil_user['universitas'] ?? '');
$val_jenjang     = $profil_user['jenjang'] ?? '';
$val_jurusan  = $profil_user['jurusan'] ?? '';
$val_semester = $is_revisi_mode ? ($revisi_data['semester'] ?? $profil_user['semester'] ?? '') : ($profil_user['semester'] ?? '');
$val_no_hp    = $is_revisi_mode ? ($revisi_data['no_hp'] ?? $profil_user['no_hp'] ?? '') : ($profil_user['no_hp'] ?? '');
$val_ipk      = $is_revisi_mode ? ($revisi_data['ipk'] ?? $profil_user['ipk'] ?? '') : ($profil_user['ipk'] ?? '');
$val_alasan   = $is_revisi_mode ? ($revisi_data['alasan_mendaftar'] ?? '') : '';

// Muat rangkaian tahapan custom dari Provider & profil singkat instansi (defensif)
$program_stages = [];
$provider_meta  = null;
if ($beasiswa && $id_beasiswa > 0) {
    $res_tt = @mysqli_query($conn, "SHOW TABLES LIKE 'beasiswa_tahap'");
    if ($res_tt && mysqli_num_rows($res_tt) > 0) {
        $qt = @mysqli_prepare($conn, "SELECT * FROM beasiswa_tahap WHERE id_beasiswa = ? ORDER BY urutan ASC, id_tahap ASC");
        if ($qt) {
            mysqli_stmt_bind_param($qt, "i", $id_beasiswa);
            if (@mysqli_stmt_execute($qt)) {
                $rt = mysqli_stmt_get_result($qt);
                while ($rt && ($tr = mysqli_fetch_assoc($rt))) {
                    $program_stages[] = $tr;
                }
            }
        }
    }

    if (!empty($beasiswa['id_provider'])) {
        $res_pt = @mysqli_query($conn, "SHOW TABLES LIKE 'provider_profiles'");
        if ($res_pt && mysqli_num_rows($res_pt) > 0) {
            $qp = @mysqli_prepare($conn, "SELECT nama_instansi, jenis_instansi, website FROM provider_profiles WHERE id_user = ? LIMIT 1");
            if ($qp) {
                $pid = (int) $beasiswa['id_provider'];
                mysqli_stmt_bind_param($qp, "i", $pid);
                if (@mysqli_stmt_execute($qp)) {
                    $provider_meta = mysqli_fetch_assoc(mysqli_stmt_get_result($qp)) ?: null;
                }
            }
        }
    }
}

$css_style_v = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v  = @filemtime('../assets/css/dashboard.css') ?: time();
$js_dash_v   = @filemtime('../assets/js/dashboard.js') ?: time();

// Hitung indikator sisa kuota real-time secara defensif
$b_kuota        = $beasiswa ? (int) ($beasiswa['kuota'] ?? 0) : 0;
$sisa_kuota     = ($beasiswa && $b_kuota > 0 && function_exists('simba_get_sisa_kuota'))
    ? (int) simba_get_sisa_kuota($conn, $id_beasiswa)
    : $b_kuota;
$is_kuota_penuh = ($beasiswa && $b_kuota > 0 && $sisa_kuota <= 0);
$is_kuota_low   = ($beasiswa && !$is_kuota_penuh && $b_kuota > 0 && ($sisa_kuota <= 5 || ($sisa_kuota / max(1, $b_kuota)) <= 0.2));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_revisi_mode ? 'Perbaiki Berkas Lamaran' : 'Formulir Pendaftaran Beasiswa' ?> — SIMBA</title>
    <link rel="icon" type="image/png" href="../assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= $css_style_v ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= $css_dash_v ?>">
</head>
<body class="apply-page-body">

    <!-- ================= TOPBAR DEDICATED PORTAL ================= -->
    <header class="apply-topbar">
        <div class="apply-topbar-inner">
            <a href="dashboard_pendaftar.php" class="apply-brand-wrap">
                <div class="brand-icon"><img src="../assets/img/logo.png" alt="Logo SIMBA"></div>
                <div>
                    <strong>SIMBA PORTAL</strong>
                    <span>Sistem Informasi Manajemen Beasiswa</span>
                </div>
            </a>

            <div class="apply-topbar-right">
                <span class="apply-user-greet">Halo, <strong><?= htmlspecialchars($val_nama) ?></strong></span>
                <a href="dashboard_pendaftar.php#katalog-beasiswa" class="btn-topbar-ghost">
                    <i class="ri-arrow-left-line"></i> Kembali ke Dashboard
                </a>
            </div>
        </div>
    </header>

    <!-- ================= CONTAINER HALAMAN PENUH FORMULIR ================= -->
    <main class="apply-container">
        <nav class="apply-breadcrumb" aria-label="Breadcrumb">
            <a href="dashboard_pendaftar.php"><i class="ri-home-5-line"></i> Dashboard Mahasiswa</a>
            <i class="ri-arrow-right-s-line"></i>
            <a href="dashboard_pendaftar.php#katalog-beasiswa">Katalog Beasiswa</a>
            <i class="ri-arrow-right-s-line"></i>
            <span><?= $is_revisi_mode ? 'Perbaiki Berkas Lamaran' : 'Formulir Pendaftaran' ?></span>
        </nav>

        <?php if (isset($_GET['error'])): ?>
            <div class="dash-alert alert-error">
                <i class="ri-error-warning-fill"></i>
                <span><?= htmlspecialchars($_GET['error']) ?></span>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['success'])): ?>
            <div class="dash-alert alert-success">
                <i class="ri-checkbox-circle-fill"></i>
                <span><?= htmlspecialchars($_GET['success']) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($page_error !== ''): ?>
            <div class="apply-card">
                <div class="empty-state" style="box-shadow:none; padding: 28px 16px;">
                    <i class="ri-error-warning-line" style="color:#dc2626;"></i>
                    <h4>Tidak Dapat Membuka Formulir</h4>
                    <p style="margin-bottom:20px;"><?= htmlspecialchars($page_error) ?></p>
                    <a href="dashboard_pendaftar.php#katalog-beasiswa" class="btn btn-orange">
                        <i class="ri-arrow-left-line"></i> Kembali ke Katalog Beasiswa
                    </a>
                </div>
            </div>

        <?php elseif ($already_app): ?>
            <div class="apply-card">
                <div class="empty-state" style="box-shadow:none; padding: 28px 16px;">
                    <i class="ri-checkbox-circle-fill" style="color:#16a34a;"></i>
                    <h4>Kamu Sudah Terdaftar di Program Ini</h4>
                    <p style="margin-bottom:20px;">
                        Pengajuanmu untuk <strong><?= htmlspecialchars($beasiswa['nama_beasiswa']) ?></strong> sudah tercatat dengan status
                        <strong><?= htmlspecialchars(ucfirst($already_app['status'] ?? 'Menunggu')) ?></strong>
                        (Tahap: <strong><?= htmlspecialchars(simba_get_tahap_label(simba_normalize_tahap($already_app['tahap_verifikasi'] ?? null, $already_app['status'] ?? 'menunggu'))) ?></strong>).
                    </p>
                    <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
                        <a href="monitoring_status.php?id=<?= (int)$already_app['id_pendaftaran'] ?>" class="btn btn-orange">
                            <i class="ri-radar-line"></i> Pantau Status Proses
                        </a>
                        <a href="dashboard_pendaftar.php#katalog-beasiswa" class="btn btn-outline-purple">
                            <i class="ri-compass-3-line"></i> Lihat Beasiswa Lain
                        </a>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="apply-card">
                <div class="apply-card-head">
                    <h1>
                        <i class="<?= $is_revisi_mode ? 'ri-edit-circle-fill' : 'ri-file-list-3-fill' ?>"></i>
                        <?= $is_revisi_mode ? 'Formulir Perbaikan Berkas Beasiswa' : 'Formulir Pendaftaran & Kelengkapan Berkas' ?>
                    </h1>
                    <p>
                        <?= $is_revisi_mode
                            ? 'Perbaiki dokumen atau data yang diminta admin verifikator di bawah ini, lalu kirim ulang untuk verifikasi.'
                            : 'Mohon lengkapi seluruh bagian formulir di bawah ini dengan data akademik dan dokumen persyaratan yang valid.' ?>
                    </p>
                </div>

                <?php if ($is_revisi_mode && (!empty($revisi_data['catatan_admin']) || !empty($revisi_data['catatan_ktm']) || !empty($revisi_data['catatan_transkrip']))): ?>
                    <div class="dash-alert alert-warning" data-persist="true" style="align-items:flex-start;">
                        <i class="ri-feedback-fill" style="margin-top:2px; font-size:1.2rem;"></i>
                        <div>
                            <strong>Catatan Revisi dari Admin Verifikator:</strong>
                            <?php if (!empty($revisi_data['catatan_admin'])): ?>
                                <p style="margin-top:4px;"><?= nl2br(htmlspecialchars($revisi_data['catatan_admin'])) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($revisi_data['catatan_ktm'])): ?>
                                <p style="margin-top:4px; font-size:0.86rem;"><strong>• KTM:</strong> <?= htmlspecialchars($revisi_data['catatan_ktm']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($revisi_data['catatan_transkrip'])): ?>
                                <p style="margin-top:2px; font-size:0.86rem;"><strong>• Transkrip:</strong> <?= htmlspecialchars($revisi_data['catatan_transkrip']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!$is_revisi_mode && $is_kuota_penuh): ?>
                    <div class="dash-alert alert-error" data-persist="true">
                        <i class="ri-forbid-fill"></i>
                        <span><strong>Kuota Penerima Penuh:</strong> Seluruh kuota (<?= $b_kuota ?> penerima) untuk program ini sudah terpenuhi. Silakan pilih program beasiswa lain yang masih tersedia.</span>
                    </div>
                <?php endif; ?>

                <form action="../pendaftar/proses_daftar.php" method="POST" enctype="multipart/form-data" id="fullApplyForm">
                    <?php if ($is_revisi_mode): ?>
                        <input type="hidden" name="revisi_id" value="<?= (int) $revisi_id ?>">
                    <?php else: ?>
                        <input type="hidden" name="id_beasiswa" value="<?= (int) $id_beasiswa ?>">
                    <?php endif; ?>

                    <!-- ================= SECTION 1: PROGRAM BEASISWA YANG DILAMAR ================= -->
                    <section class="apply-section">
                        <div class="apply-section-title">
                            <i class="ri-award-fill"></i>
                            <span>1. Program Beasiswa yang Dilamar</span>
                        </div>

                        <?php if (!$is_revisi_mode && count($all_beasiswa) > 1): ?>
                            <div class="dash-form-group">
                                <label for="switchProgramSelect">Program Beasiswa Terpilih</label>
                                <select id="switchProgramSelect" class="dash-select" aria-label="Ganti Program Beasiswa">
                                    <?php foreach ($all_beasiswa as $opt_b):
                                        $opt_open = (strtolower($opt_b['status'] ?? 'aktif') === 'aktif') && (empty($opt_b['deadline']) || $opt_b['deadline'] >= date('Y-m-d'));
                                        if (!$opt_open && (int)$opt_b['id_beasiswa'] !== $id_beasiswa) continue;
                                        $opt_kuota = (int) ($opt_b['kuota'] ?? 0);
                                        $opt_sisa  = ($opt_kuota > 0 && function_exists('simba_get_sisa_kuota'))
                                            ? (int) simba_get_sisa_kuota($conn, (int)$opt_b['id_beasiswa'])
                                            : $opt_kuota;
                                        $opt_quota_txt = ($opt_kuota > 0 && $opt_sisa <= 0)
                                            ? 'Kuota Penuh'
                                            : 'Sisa ' . $opt_sisa . '/' . $opt_kuota;
                                    ?>
                                        <option value="<?= (int)$opt_b['id_beasiswa'] ?>" <?= ((int)$opt_b['id_beasiswa'] === $id_beasiswa) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($opt_b['nama_beasiswa']) ?> — <?= htmlspecialchars($opt_b['penyelenggara'] ?? 'SIMBA Foundation') ?> (<?= $opt_quota_txt ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="selected-program-box">
                            <div class="selected-program-top">
                                <div>
                                    <h3><?= htmlspecialchars($beasiswa['nama_beasiswa']) ?></h3>
                                    <span style="font-size:0.84rem; color:var(--purple); font-weight:700;">
                                        <i class="ri-building-2-line"></i> <?= htmlspecialchars($beasiswa['penyelenggara'] ?? 'SIMBA Foundation') ?>
                                    </span>
                                </div>
                                <?php if ($sisa_hari_text !== ''): ?>
                                    <span class="deadline-pill <?= $sisa_hari_class ?>">
                                        <i class="ri-time-line"></i> <?= htmlspecialchars($sisa_hari_text) ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <p class="selected-program-desc"><?= htmlspecialchars($beasiswa['deskripsi']) ?></p>

                            <div class="selected-program-chips">
                                <?php if ($is_kuota_penuh): ?>
                                    <span class="kuota-pill kuota-full">
                                        <i class="ri-error-warning-fill"></i> Kuota Penuh (0 / <?= $b_kuota ?>)
                                    </span>
                                <?php else: ?>
                                    <span class="kuota-pill <?= $is_kuota_low ? 'kuota-low' : '' ?>">
                                        <i class="ri-group-line"></i> Sisa <?= $sisa_kuota ?> / <?= $b_kuota ?> Kuota
                                    </span>
                                <?php endif; ?>
                                <span class="meta-tag"><i class="ri-graduation-cap-line"></i> <?= htmlspecialchars($beasiswa['beasiswa_jenjang'] ?? $beasiswa['jenjang'] ?? 'S1 / D3') ?></span>
                                <span class="meta-tag"><i class="ri-book-open-line"></i> <?= htmlspecialchars($beasiswa['beasiswa_jurusan'] ?? $beasiswa['jurusan'] ?? 'Semua Jurusan') ?></span>
                                <?php if (!empty($beasiswa['deadline'])): ?>
                                    <span class="meta-tag"><i class="ri-calendar-event-line"></i> Batas Daftar: <?= date('d M Y', strtotime($beasiswa['deadline'])) ?></span>
                                <?php endif; ?>
                                <?php if ($provider_meta): ?>
                                    <span class="meta-tag" style="background:#dcfce7; color:#15803d;">
                                        <i class="ri-verified-badge-fill"></i> Instansi Terverifikasi SIMBA
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Rangkaian Tahapan Program dari Provider -->
                            <div class="program-roadmap-box">
                                <div class="program-roadmap-title">
                                    <i class="ri-flow-chart"></i>
                                    <span>Rangkaian Tahapan Program Beasiswa</span>
                                </div>
                                <ol class="program-roadmap-list">
                                    <?php if (count($program_stages) > 0): ?>
                                        <?php foreach ($program_stages as $idx_st => $st_row): ?>
                                            <li>
                                                <span class="roadmap-num"><?= ($idx_st + 1) ?></span>
                                                <div class="roadmap-body">
                                                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                                        <strong><?= htmlspecialchars($st_row['nama_tahap']) ?></strong>
                                                        <?php if (!empty($st_row['jadwal'])): ?>
                                                            <span class="stage-date-pill"><?= htmlspecialchars($st_row['jadwal']) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if (!empty($st_row['deskripsi_tahap'])): ?>
                                                        <p><?= htmlspecialchars($st_row['deskripsi_tahap']) ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <?php foreach (simba_get_tahap_list() as $def_st): ?>
                                            <li>
                                                <span class="roadmap-num"><?= (int) $def_st['order'] ?></span>
                                                <div class="roadmap-body">
                                                    <strong><?= htmlspecialchars($def_st['label']) ?></strong>
                                                    <p><?= htmlspecialchars($def_st['admin_desc']) ?></p>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </ol>
                            </div>
                        </div>
                    </section>

                    <!-- ================= SECTION 2: DATA DIRI & PROFIL AKADEMIK ================= -->
                    <section class="apply-section">
                        <div class="apply-section-title">
                            <i class="ri-user-3-fill"></i>
                            <span>2. Data Diri & Profil Akademik</span>
                        </div>
                        <p style="font-size:0.85rem; color:var(--text-muted); margin-bottom:16px;">
                            Data di bawah ini otomatis terisi dari profil akunmu. Kamu tetap dapat memperbaruinya sebelum mengirim pendaftaran.
                        </p>

                        <div class="form-grid-2">
                            <div class="dash-form-group">
                                <label for="applyNama">Nama Lengkap *</label>
                                <input type="text" id="applyNama" name="nama_lengkap" class="dash-input"
                                       value="<?= htmlspecialchars($val_nama) ?>" required>
                            </div>
                            <div class="dash-form-group">
                                <label for="applyEmail">Email Terdaftar</label>
                                <input type="email" id="applyEmail" class="dash-input"
                                       value="<?= htmlspecialchars($val_email) ?>" readonly
                                       style="background:#f5f2f9; color:var(--text-muted); cursor:not-allowed;">
                            </div>
                        </div>

                        <div class="form-grid-2">
                            <div class="dash-form-group">
                                <label for="applyNim">Nomor Induk Mahasiswa (NIM) *</label>
                                <input type="text" id="applyNim" name="nim" class="dash-input"
                                       value="<?= htmlspecialchars($val_nim) ?>" placeholder="Contoh: 24.N1.0023" required>
                            </div>
                            <div class="dash-form-group">
                                <label for="applyNoHp">No. HP / WhatsApp Aktif *</label>
                                <input type="tel" id="applyNoHp" name="no_hp" class="dash-input"
                                       value="<?= htmlspecialchars($val_no_hp) ?>" placeholder="Contoh: 081234567890" required>
                            </div>
                        </div>

                        <div class="dash-form-group">
                            <label for="applyUniversitas">Asal Universitas / Perguruan Tinggi *</label>
                            <input type="text" id="applyUniversitas" name="universitas" class="dash-input"
                                   value="<?= htmlspecialchars($val_universitas) ?>" placeholder="Contoh: Universitas Katolik Soegijapranata" required>
                        </div>

                        <div class="form-grid-2">
                            <div class="dash-form-group">
                                <label for="applyJenjang">Jenjang Pendidikan *</label>
                                <select id="applyJenjang" name="jenjang" class="dash-select" required>
                                    <option value="">-- Pilih Jenjang --</option>
                                    <?php foreach (['D3', 'D4', 'S1', 'S2'] as $opt_j): ?>
                                        <option value="<?= $opt_j ?>" <?= ($val_jenjang === $opt_j) ? 'selected' : '' ?>><?= $opt_j ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="dash-form-group">
                                <label for="applyJurusan">Fakultas / Program Studi *</label>
                                <input type="text" id="applyJurusan" name="jurusan" class="dash-input"
                                       value="<?= htmlspecialchars($val_jurusan) ?>" placeholder="Contoh: Sistem Informasi" required>
                            </div>
                        </div>

                        <div class="form-grid-2">
                            <div class="dash-form-group">
                                <label for="applySemester">Semester Saat Ini *</label>
                                <select id="applySemester" name="semester" class="dash-select" required>
                                    <option value="">-- Pilih Semester --</option>
                                    <?php for ($sem = 1; $sem <= 14; $sem++): ?>
                                        <option value="<?= $sem ?>" <?= ((string)$val_semester === (string)$sem) ? 'selected' : '' ?>>
                                            Semester <?= $sem ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="dash-form-group">
                                <label for="applyIpk">IPK Terakhir (Skala 0.00 - 4.00) *</label>
                                <input type="number" id="applyIpk" name="ipk" step="0.01" min="0" max="4" class="dash-input"
                                       value="<?= ($val_ipk !== null && $val_ipk !== '') ? htmlspecialchars($val_ipk) : '' ?>"
                                       placeholder="Contoh: 3.75" required>
                            </div>
                        </div>
                    </section>

                    <!-- ================= SECTION 3: MOTIVASI & KELAYAKAN ================= -->
                    <section class="apply-section">
                        <div class="apply-section-title">
                            <i class="ri-quill-pen-fill"></i>
                            <span>3. Motivasi & Esai Singkat Pendaftar</span>
                        </div>

                        <div class="dash-form-group" style="margin-bottom:0;">
                            <label for="applyAlasan">Alasan, Prestasi & Motivasi Mendaftar *</label>
                            <textarea id="applyAlasan" name="alasan_mendaftar" rows="4" class="dash-textarea"
                                      placeholder="Ceritakan rekam jejak akademik, prestasi/organisasi, kondisi ekonomi atau rencana kontribusimu sebagai penerima beasiswa ini..." required><?= htmlspecialchars($val_alasan) ?></textarea>
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:6px;">
                                <span class="file-hint" style="margin-top:0;">Minimal 20 karakter agar tim verifikator dapat menilai motivasimu dengan baik.</span>
                                <span class="file-hint" id="alasanCounter" style="margin-top:0; font-weight:700;">0 karakter</span>
                            </div>
                        </div>
                    </section>

                    <!-- ================= SECTION 4: DOKUMEN PERSYARATAN ================= -->
                    <section class="apply-section">
                        <div class="apply-section-title">
                            <i class="ri-folder-upload-fill"></i>
                            <span>4. Unggah Dokumen Persyaratan</span>
                        </div>
                        <p style="font-size:0.85rem; color:var(--text-muted); margin-bottom:16px;">
                            Unggah hasil pindai (scan) dokumen yang jelas dan terbaca. Format yang didukung: <strong>PDF, JPG, JPEG, atau PNG</strong> (maksimal <strong>2 MB</strong> per file).
                        </p>

                        <div class="upload-dropzone-grid">
                            <!-- Dropzone KTM -->
                            <div class="upload-dropzone" id="dropzoneKtm">
                                <div class="upload-dropzone-head">
                                    <div class="upload-dropzone-icon"><i class="ri-id-card-fill"></i></div>
                                    <div>
                                        <strong>Kartu Tanda Mahasiswa (KTM) <?= $is_revisi_mode ? '(Opsional)' : '*' ?></strong>
                                        <span><?= $is_revisi_mode ? 'Unggah file baru jika ingin mengganti KTM' : 'Wajib diunggah (PDF/JPG/PNG, maks 2 MB)' ?></span>
                                    </div>
                                </div>

                                <?php if ($is_revisi_mode && !empty($revisi_data['file_ktm'])): ?>
                                    <div style="font-size:0.8rem;">
                                        File saat ini:
                                        <a href="../<?= htmlspecialchars($revisi_data['file_ktm']) ?>" target="_blank" class="doc-link">
                                            <i class="ri-external-link-line"></i> <?= htmlspecialchars(basename($revisi_data['file_ktm'])) ?>
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <input type="file" id="applyKtm" name="file_ktm" accept=".pdf,.jpg,.jpeg,.png" <?= $is_revisi_mode ? '' : 'required' ?>>
                                <div class="file-preview-chip" id="previewApplyKtm"></div>
                            </div>

                            <!-- Dropzone Transkrip Nilai -->
                            <div class="upload-dropzone" id="dropzoneTranskrip">
                                <div class="upload-dropzone-head">
                                    <div class="upload-dropzone-icon" style="background:var(--purple-soft); color:var(--purple);"><i class="ri-file-text-fill"></i></div>
                                    <div>
                                        <strong>Transkrip Nilai Terakhir <?= $is_revisi_mode ? '(Opsional)' : '*' ?></strong>
                                        <span><?= $is_revisi_mode ? 'Unggah file baru jika ingin mengganti Transkrip' : 'Wajib diunggah (PDF/JPG/PNG, maks 2 MB)' ?></span>
                                    </div>
                                </div>

                                <?php if ($is_revisi_mode && !empty($revisi_data['file_transkrip'])): ?>
                                    <div style="font-size:0.8rem;">
                                        File saat ini:
                                        <a href="../<?= htmlspecialchars($revisi_data['file_transkrip']) ?>" target="_blank" class="doc-link">
                                            <i class="ri-external-link-line"></i> <?= htmlspecialchars(basename($revisi_data['file_transkrip'])) ?>
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <input type="file" id="applyTranskrip" name="file_transkrip" accept=".pdf,.jpg,.jpeg,.png" <?= $is_revisi_mode ? '' : 'required' ?>>
                                <div class="file-preview-chip" id="previewApplyTranskrip"></div>
                            </div>
                        </div>

                        <!-- Dropzone Opsional: CV / Sertifikat / Esai -->
                        <div class="upload-dropzone" id="dropzonePendukung" style="margin-top:16px;">
                            <div class="upload-dropzone-head">
                                <div class="upload-dropzone-icon" style="background:#dcfce7; color:#15803d;"><i class="ri-award-line"></i></div>
                                <div>
                                    <strong>Dokumen Pendukung — CV / Sertifikat Prestasi / SKTM (Opsional)</strong>
                                    <span>Lampirkan 1 file pendukung jika dipersyaratkan jalur beasiswa (PDF/JPG/PNG, maks 2 MB)</span>
                                </div>
                            </div>

                            <?php if ($is_revisi_mode && !empty($revisi_data['file_pendukung'])): ?>
                                <div style="font-size:0.8rem;">
                                    File pendukung saat ini:
                                    <a href="../<?= htmlspecialchars($revisi_data['file_pendukung']) ?>" target="_blank" class="doc-link">
                                        <i class="ri-external-link-line"></i> <?= htmlspecialchars(basename($revisi_data['file_pendukung'])) ?>
                                    </a>
                                </div>
                            <?php endif; ?>

                            <input type="file" id="applyPendukung" name="file_pendukung" accept=".pdf,.jpg,.jpeg,.png">
                            <div class="file-preview-chip" id="previewApplyPendukung"></div>
                        </div>
                    </section>

                    <!-- ================= SECTION 5: KONFIRMASI & SUBMIT ================= -->
                    <section class="apply-section">
                        <div class="apply-confirm-box">
                            <input type="checkbox" id="confirmTruth" required>
                            <label for="confirmTruth">
                                Saya menyatakan bahwa seluruh data diri, nilai IPK, dan dokumen persyaratan yang saya lampirkan adalah benar, sah, dan dapat dipertanggungjawabkan sesuai ketentuan program beasiswa <strong>SIMBA</strong>.
                            </label>
                        </div>

                        <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
                            <a href="dashboard_pendaftar.php#katalog-beasiswa" class="btn btn-outline-purple" style="padding: 14px 24px;">
                                <i class="ri-arrow-left-line"></i> Batal
                            </a>
                            <?php if (!$is_revisi_mode && $is_kuota_penuh): ?>
                                <button type="button" class="btn btn-quota-full apply-submit-btn" style="flex:1; min-width:240px;" disabled>
                                    <i class="ri-forbid-line"></i>
                                    <span>Kuota Penuh — Pendaftaran Ditutup</span>
                                </button>
                            <?php else: ?>
                                <button type="submit" class="btn btn-orange apply-submit-btn" id="submitApplyBtn" style="flex:1; min-width:240px;">
                                    <i class="ri-send-plane-fill"></i>
                                    <span><?= $is_revisi_mode ? 'Kirim Ulang Perbaikan Berkas' : 'Kirim Pendaftaran & Berkas Beasiswa' ?></span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </section>
                </form>
            </div>
        <?php endif; ?>
    </main>

    <script>
        // 1. Pindah program beasiswa langsung dari dropdown
        const switchProgramSelect = document.getElementById('switchProgramSelect');
        if (switchProgramSelect) {
            switchProgramSelect.addEventListener('change', () => {
                window.location.href = 'daftar_beasiswa.php?id=' + encodeURIComponent(switchProgramSelect.value);
            });
        }

        // 2. Hitung karakter alasan mendaftar
        const alasanEl = document.getElementById('applyAlasan');
        const counterEl = document.getElementById('alasanCounter');
        if (alasanEl && counterEl) {
            const updateCount = () => {
                const len = alasanEl.value.trim().length;
                counterEl.textContent = len + ' karakter';
                counterEl.style.color = len >= 20 ? '#15803d' : '#645873';
            };
            updateCount();
            alasanEl.addEventListener('input', updateCount);
        }

        // 3. Validasi & Preview Instan File Upload + Drag & Drop
        function setupDocDropzone(inputId, previewId, dropzoneId) {
            const input    = document.getElementById(inputId);
            const chip     = document.getElementById(previewId);
            const dropzone = document.getElementById(dropzoneId);
            if (!input || !chip || !dropzone) return;

            const renderPreview = () => {
                const file = input.files[0];
                if (!file) {
                    chip.classList.remove('show');
                    chip.innerHTML = '';
                    dropzone.classList.remove('has-file');
                    return;
                }

                const ext = file.name.split('.').pop().toLowerCase();
                const allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];
                const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
                const tooBig = file.size > 2 * 1024 * 1024;
                const badExt = !allowedExt.includes(ext);
                const safeName = file.name.replace(/</g, '&lt;').replace(/>/g, '&gt;');

                let statusHtml = '<span style="color:#15803d;">' + sizeMb + ' MB • Siap diunggah</span>';
                if (badExt) {
                    statusHtml = '<strong style="color:#dc2626;">Format .' + ext + ' tidak didukung (Gunakan PDF/JPG/PNG)</strong>';
                    dropzone.classList.remove('has-file');
                } else if (tooBig) {
                    statusHtml = '<strong style="color:#dc2626;">Ukuran melebihi 2 MB (' + sizeMb + ' MB)</strong>';
                    dropzone.classList.remove('has-file');
                } else {
                    dropzone.classList.add('has-file');
                }

                if (!badExt && file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = (ev) => {
                        chip.innerHTML = '<img src="' + ev.target.result + '" alt="Preview"><div><strong>' + safeName + '</strong><br>' + statusHtml + '</div>';
                        chip.classList.add('show');
                    };
                    reader.readAsDataURL(file);
                } else {
                    chip.innerHTML = '<i class="ri-file-pdf-2-fill"></i><div><strong>' + safeName + '</strong><br>' + statusHtml + '</div>';
                    chip.classList.add('show');
                }
            };

            input.addEventListener('change', renderPreview);

            ['dragenter', 'dragover'].forEach(evt => {
                dropzone.addEventListener(evt, (e) => {
                    e.preventDefault();
                    dropzone.classList.add('is-dragover');
                });
            });
            ['dragleave', 'drop'].forEach(evt => {
                dropzone.addEventListener(evt, (e) => {
                    e.preventDefault();
                    dropzone.classList.remove('is-dragover');
                });
            });
            dropzone.addEventListener('drop', (e) => {
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                    input.files = e.dataTransfer.files;
                    renderPreview();
                }
            });
        }

        setupDocDropzone('applyKtm', 'previewApplyKtm', 'dropzoneKtm');
        setupDocDropzone('applyTranskrip', 'previewApplyTranskrip', 'dropzoneTranskrip');
        setupDocDropzone('applyPendukung', 'previewApplyPendukung', 'dropzonePendukung');

        // 4. Validasi klien & Loading State saat Submit (Anti Double-Submit)
        const fullApplyForm = document.getElementById('fullApplyForm');
        const submitBtn     = document.getElementById('submitApplyBtn');
        if (fullApplyForm && submitBtn) {
            fullApplyForm.addEventListener('submit', (e) => {
                const alasanVal = alasanEl ? alasanEl.value.trim() : '';
                if (alasanVal.length < 20) {
                    e.preventDefault();
                    alert('Mohon tulis alasan & motivasi mendaftar minimal 20 karakter.');
                    alasanEl.focus();
                    return;
                }

                const fileInputs = ['applyKtm', 'applyTranskrip', 'applyPendukung'];
                for (const fid of fileInputs) {
                    const inp = document.getElementById(fid);
                    if (inp && inp.files && inp.files[0]) {
                        const f = inp.files[0];
                        const ext = f.name.split('.').pop().toLowerCase();
                        if (!['pdf', 'jpg', 'jpeg', 'png'].includes(ext)) {
                            e.preventDefault();
                            alert('Format file "' + f.name + '" tidak didukung. Gunakan PDF, JPG, atau PNG.');
                            return;
                        }
                        if (f.size > 2 * 1024 * 1024) {
                            e.preventDefault();
                            alert('Ukuran file "' + f.name + '" melebihi batas maksimal 2 MB.');
                            return;
                        }
                    }
                }

                submitBtn.classList.add('is-loading');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="ri-loader-4-line"></i> <span>Mengirim Berkas Pendaftaran...</span>';
            });
        }
    </script>
    <script src="../assets/js/dashboard.js?v=<?= $js_dash_v ?>"></script>
</body>
</html>
