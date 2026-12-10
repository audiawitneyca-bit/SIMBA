<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

$cur_role = $_SESSION['role'] ?? '';
if (!isset($_SESSION['id_user']) || !in_array($cur_role, ['admin', 'provider'], true)) {
    header("Location: login.php");
    exit;
}

$id_actor        = (int) $_SESSION['id_user'];
$is_provider     = ($cur_role === 'provider');

// Guard Anti-Akses URL Langsung khusus Provider sebelum di-ACC Admin SIMBA
if ($is_provider && function_exists('simba_get_provider_verifikasi_status')) {
    $verif = simba_get_provider_verifikasi_status($conn, $id_actor);
    if (empty($verif['is_verified'])) {
        header("Location: dashboard_provider.php?error=" . urlencode($verif['message']));
        exit;
    }
}

$filter_beasiswa = isset($_GET['id_beasiswa']) ? (int) $_GET['id_beasiswa'] : 0;

// Cek kolom id_provider secara defensif
$has_id_provider = false;
$res_bc = @mysqli_query($conn, "SHOW COLUMNS FROM beasiswa LIKE 'id_provider'");
if ($res_bc && mysqli_num_rows($res_bc) > 0) {
    $has_id_provider = true;
}

if ($is_provider && $has_id_provider) {
    $opsi_beasiswa = [];
    $q_opt = @mysqli_prepare($conn, "SELECT id_beasiswa, nama_beasiswa, penyelenggara FROM beasiswa WHERE id_provider = ? ORDER BY nama_beasiswa ASC");
    if ($q_opt) {
        mysqli_stmt_bind_param($q_opt, "i", $id_actor);
        if (@mysqli_stmt_execute($q_opt)) {
            $ro = mysqli_stmt_get_result($q_opt);
            while ($ro && ($bo = mysqli_fetch_assoc($ro))) {
                $opsi_beasiswa[] = $bo;
            }
        }
    }
    $owned_ids = array_map(fn($x) => (int) $x['id_beasiswa'], $opsi_beasiswa);
    $all_rekap = simba_get_rekap_penerima($conn, $filter_beasiswa);
    $rekap_rows = array_values(array_filter($all_rekap, fn($r) => in_array((int) ($r['id_beasiswa'] ?? 0), $owned_ids, true)));
} else {
    $opsi_beasiswa = simba_get_all_beasiswa_options($conn);
    $rekap_rows    = simba_get_rekap_penerima($conn, $filter_beasiswa);
}

$nama_program_filter = 'Semua Program Beasiswa';
$nama_penyelenggara  = 'Berbagai Instansi Mitra Penyelenggara';
if ($filter_beasiswa > 0) {
    foreach ($opsi_beasiswa as $ob) {
        if ((int)$ob['id_beasiswa'] === $filter_beasiswa) {
            $nama_program_filter = $ob['nama_beasiswa'];
            $nama_penyelenggara  = $ob['penyelenggara'] ?: 'SIMBA Foundation';
            break;
        }
    }
}

$css_style_v = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v  = @filemtime('../assets/css/dashboard.css') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Penerima Beasiswa — SIMBA Admin</title>
    <link rel="icon" type="image/png" href="../assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= $css_style_v ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= $css_dash_v ?>">
</head>
<body class="print-page-body">

    <div class="print-toolbar print-toolbar-wide no-print">
        <a href="<?= $is_provider ? 'seleksi_pendaftar_provider.php' : 'verifikasi_pendaftar.php' ?>" class="btn btn-outline-purple">
            <i class="ri-arrow-left-line"></i> <?= $is_provider ? 'Kembali ke Seleksi Pelamar' : 'Kembali ke Pantau Pendaftar' ?>
        </a>

        <form method="GET" action="cetak_rekap.php" class="print-filter-form">
            <select name="id_beasiswa" class="filter-select" onchange="this.form.submit()" aria-label="Filter Program Beasiswa">
                <option value="0">Semua Program Beasiswa</option>
                <?php foreach ($opsi_beasiswa as $ob): ?>
                    <option value="<?= (int)$ob['id_beasiswa'] ?>" <?= ($filter_beasiswa === (int)$ob['id_beasiswa']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ob['nama_beasiswa']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="../admin/export_rekap.php?id_beasiswa=<?= $filter_beasiswa ?>" class="btn btn-outline-purple">
                <i class="ri-file-excel-2-line"></i> Export CSV
            </a>
            <button type="button" onclick="window.print()" class="btn btn-orange">
                <i class="ri-printer-fill"></i> Cetak Rekap / PDF
            </button>
        </div>
    </div>

    <main class="print-wrapper print-wrapper-wide">
        <article class="print-sheet">
            <header class="print-letterhead">
                <div class="print-brand">
                    <img src="../assets/img/logo.png" alt="Logo SIMBA">
                    <div>
                        <span class="print-eyebrow">BERITA ACARA &amp; REKAPITULASI PENERIMA BEASISWA</span>
                        <h1>SIMBA — Penyalur &amp; Pengelola Beasiswa Terpusat</h1>
                        <p>Daftar Resmi Mahasiswa Lolos Verifikasi (Status: Diterima) untuk Handover ke Instansi Penyelenggara</p>
                    </div>
                </div>
                <div class="print-doc-meta">
                    <span class="print-reg-label">Total Penerima Lolos</span>
                    <strong class="print-reg-code"><?= count($rekap_rows) ?> Mahasiswa</strong>
                    <span class="print-status-stamp"><i class="ri-shield-check-fill"></i> SIAP HANDOVER</span>
                </div>
            </header>

            <section class="print-highlight-box">
                <div>
                    <span class="print-box-label">Cakupan Program</span>
                    <h2><?= htmlspecialchars($nama_program_filter) ?></h2>
                </div>
                <div style="text-align:right;">
                    <span class="print-box-label">Instansi Penyelenggara Tujuan</span>
                    <strong style="font-size:1rem; color:var(--purple-dark);"><?= htmlspecialchars($nama_penyelenggara) ?></strong>
                </div>
            </section>

            <section class="print-section">
                <?php if (count($rekap_rows) > 0): ?>
                    <div class="table-responsive">
                        <table class="print-rekap-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>No. Reg &amp; Mahasiswa</th>
                                    <th>NIM &amp; Universitas</th>
                                    <th>Jurusan &amp; IPK</th>
                                    <th>Program &amp; Penyelenggara</th>
                                    <th>Tgl Verifikasi</th>
                                    <th>Catatan / Instruksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($rekap_rows as $r):
                                    $no_reg      = simba_format_no_registrasi((int)$r['id_pendaftaran'], $r['tanggal_daftar'] ?? null);
                                    $universitas = trim((string)($r['daftar_universitas'] ?: ($r['profil_universitas'] ?? '')));
                                    $tgl_verif   = !empty($r['updated_at']) ? date('d M Y', strtotime($r['updated_at'])) : (!empty($r['tanggal_daftar']) ? date('d M Y', strtotime($r['tanggal_daftar'])) : '-');
                                ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <span style="font-size:0.74rem; font-weight:800; color:var(--purple);"><?= htmlspecialchars($no_reg) ?></span><br>
                                        <strong><?= htmlspecialchars($r['nama_lengkap']) ?></strong><br>
                                        <span style="font-size:0.76rem; color:var(--text-muted);"><?= htmlspecialchars($r['email']) ?></span>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($r['nim'] ?: '-') ?></strong><br>
                                        <span style="font-size:0.78rem; color:var(--text-muted);"><?= htmlspecialchars($universitas !== '' ? $universitas : '-') ?></span>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars(trim(($r['jenjang'] ?? '') . ' ' . ($r['jurusan'] ?? '')) ?: '-') ?><br>
                                        <span class="ipk-tag" style="display:inline-block; margin-top:4px; font-size:0.76rem;">
                                            IPK <?= isset($r['ipk']) && $r['ipk'] !== null ? number_format((float)$r['ipk'], 2) : '-' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($r['nama_beasiswa']) ?></strong><br>
                                        <span style="font-size:0.77rem; color:var(--orange); font-weight:700;"><?= htmlspecialchars($r['penyelenggara'] ?? 'SIMBA Foundation') ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($tgl_verif) ?></td>
                                    <td style="max-width:220px; font-size:0.8rem;"><?= htmlspecialchars($r['catatan_admin'] ?: '-') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state" style="box-shadow:none; padding:32px 16px;">
                        <i class="ri-user-star-line"></i>
                        <h4>Belum Ada Pendaftar Berstatus Diterima</h4>
                        <p>Belum ada mahasiswa yang ditetapkan berstatus <strong>Diterima</strong> pada filter program ini.</p>
                    </div>
                <?php endif; ?>
            </section>

            <footer class="print-footer-sign">
                <div class="print-handover-note">
                    <strong>Keterangan Handover:</strong>
                    <p>
                        Rekapitulasi ini memuat daftar mahasiswa yang telah lolos verifikasi administrasi di portal SIMBA untuk diserahkan kepada Instansi Penyelenggara guna proses tindak lanjut/pencairan beasiswa.
                    </p>
                    <span class="print-timestamp">Dicetak oleh Admin (<?= htmlspecialchars($_SESSION['nama'] ?? 'Admin SIMBA') ?>) pada <?= date('d F Y, H:i') ?> WIB</span>
                </div>
                <div class="print-sign-box">
                    <span>Mengetahui,</span>
                    <strong>Administrator Penyalur SIMBA</strong>
                    <div class="print-stamp-seal">DISAHKAN</div>
                    <small><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin SIMBA') ?></small>
                </div>
            </footer>
        </article>
    </main>

</body>
</html>
