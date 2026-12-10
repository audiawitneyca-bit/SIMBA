<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'provider') {
    header("Location: login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

$id_provider    = (int) $_SESSION['id_user'];
$pre_beasiswa   = isset($_GET['id_beasiswa']) ? (int) $_GET['id_beasiswa'] : 0;

// Guard Anti-Akses URL Langsung sebelum instansi di-ACC Admin SIMBA
$verif = function_exists('simba_get_provider_verifikasi_status')
    ? simba_get_provider_verifikasi_status($conn, $id_provider)
    : ['status' => 'terverifikasi', 'is_verified' => true, 'catatan' => null, 'message' => ''];
if (empty($verif['is_verified'])) {
    header("Location: dashboard_provider.php?error=" . urlencode($verif['message']));
    exit;
}

// Cek kolom id_provider secara defensif
$b_cols = [];
$res_bc = @mysqli_query($conn, "SHOW COLUMNS FROM beasiswa");
if ($res_bc) {
    while ($c = mysqli_fetch_assoc($res_bc)) {
        $b_cols[$c['Field']] = true;
    }
}
$has_id_provider = isset($b_cols['id_provider']);

$has_tahap_table = false;
$res_tt = @mysqli_query($conn, "SHOW TABLES LIKE 'beasiswa_tahap'");
if ($res_tt && mysqli_num_rows($res_tt) > 0) {
    $has_tahap_table = true;
}

// Ambil semua pelamar khusus program milik provider ini
$list_pendaftar = [];
$opsi_beasiswa  = [];
$stages_by_bid  = [];
$cnt_menunggu   = 0;
$cnt_revisi     = 0;
$cnt_diterima   = 0;
$cnt_ditolak    = 0;

if ($has_id_provider) {
    // Ambil opsi program milik provider
    $q_opt = @mysqli_prepare($conn, "SELECT id_beasiswa, nama_beasiswa FROM beasiswa WHERE id_provider = ? ORDER BY nama_beasiswa ASC");
    if ($q_opt) {
        mysqli_stmt_bind_param($q_opt, "i", $id_provider);
        if (@mysqli_stmt_execute($q_opt)) {
            $ro = mysqli_stmt_get_result($q_opt);
            while ($ro && ($bo = mysqli_fetch_assoc($ro))) {
                $opsi_beasiswa[] = $bo;
                if ($has_tahap_table) {
                    $bid = (int) $bo['id_beasiswa'];
                    $qt = @mysqli_prepare($conn, "SELECT * FROM beasiswa_tahap WHERE id_beasiswa = ? ORDER BY urutan ASC, id_tahap ASC");
                    if ($qt) {
                        mysqli_stmt_bind_param($qt, "i", $bid);
                        if (@mysqli_stmt_execute($qt)) {
                            $rt = mysqli_stmt_get_result($qt);
                            while ($rt && ($tr = mysqli_fetch_assoc($rt))) {
                                $stages_by_bid[$bid][] = $tr;
                            }
                        }
                    }
                }
            }
        }
    }

    // Ambil pendaftar milik provider
    $stmt_p = @mysqli_prepare($conn, "
        SELECT p.*, u.nama_lengkap, u.email, u.nim, u.universitas AS profil_universitas, u.jenjang, u.jurusan,
               b.nama_beasiswa
        FROM pendaftaran p
        JOIN users u ON p.id_user = u.id_user
        JOIN beasiswa b ON p.id_beasiswa = b.id_beasiswa
        WHERE b.id_provider = ?
        ORDER BY p.id_pendaftaran DESC
    ");
    if ($stmt_p) {
        mysqli_stmt_bind_param($stmt_p, "i", $id_provider);
        if (@mysqli_stmt_execute($stmt_p)) {
            $rp = mysqli_stmt_get_result($stmt_p);
            while ($rp && ($r = mysqli_fetch_assoc($rp))) {
                $list_pendaftar[] = $r;
                $st = strtolower(trim((string) ($r['status'] ?? 'menunggu')));
                if ($st === 'diterima') $cnt_diterima++;
                elseif ($st === 'ditolak') $cnt_ditolak++;
                elseif ($st === 'revisi') $cnt_revisi++;
                else $cnt_menunggu++;
            }
        }
    }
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
    <title>Seleksi Pendaftar — SIMBA Provider</title>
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
            </a>
            <?php if (!empty($verif['is_verified'])): ?>
                <a href="paket_provider.php" class="menu-item" title="Paket & Layanan Instansi">
                    <i class="ri-vip-crown-line"></i>
                    <span class="sidebar-text">Paket &amp; Layanan</span>
                </a>
                <a href="kelola_beasiswa_provider.php" class="menu-item" title="Ajukan & Kelola Beasiswa">
                    <i class="ri-award-line"></i>
                    <span class="sidebar-text">Program Beasiswa</span>
                </a>
                <a href="seleksi_pendaftar_provider.php" class="menu-item active" title="Seleksi Pendaftar">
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

    <!-- ================= KONTEN UTAMA ================= -->
    <main class="dash-main">
        <header class="dash-topbar">
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn"><i class="ri-menu-2-line"></i></button>
                <div>
                    <h1>Seleksi Pendaftar Beasiswa</h1>
                    <p>Tinjau berkas pelamar, atur perpindahan tahapan custom, dan tentukan penerima program beasiswa Anda secara mandiri.</p>
                </div>
            </div>
            <div class="topbar-right" style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="cetak_rekap.php" class="btn btn-outline-purple" style="padding: 9px 16px; font-size: 0.84rem;">
                    <i class="ri-printer-line"></i> Cetak Rekap Penerima
                </a>
                <a href="dashboard_provider.php" class="btn btn-outline-purple" style="padding: 9px 16px; font-size: 0.84rem;">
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

            <!-- Ringkasan Status Pelamar Provider -->
            <section class="summary-grid-four">
                <div class="summary-card-compact">
                    <div class="summary-icon icon-purple"><i class="ri-file-search-fill"></i></div>
                    <div>
                        <span class="summary-label">Dalam Seleksi</span>
                        <h3><?= $cnt_menunggu ?></h3>
                    </div>
                </div>
                <div class="summary-card-compact">
                    <div class="summary-icon icon-orange"><i class="ri-edit-circle-fill"></i></div>
                    <div>
                        <span class="summary-label">Perlu Revisi</span>
                        <h3><?= $cnt_revisi ?></h3>
                    </div>
                </div>
                <div class="summary-card-compact">
                    <div class="summary-icon icon-green"><i class="ri-checkbox-circle-fill"></i></div>
                    <div>
                        <span class="summary-label">Diterima (Lolos)</span>
                        <h3><?= $cnt_diterima ?></h3>
                    </div>
                </div>
                <div class="summary-card-compact">
                    <div class="summary-icon" style="background:#fee2e2; color:#dc2626;"><i class="ri-close-circle-fill"></i></div>
                    <div>
                        <span class="summary-label">Ditolak</span>
                        <h3><?= $cnt_ditolak ?></h3>
                    </div>
                </div>
            </section>

            <section class="dash-section">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-team-fill"></i> Daftar Pelamar Program Saya</h2>
                        <p>Hanya pelamar pada program milik instansi Anda yang muncul di sini. Admin SIMBA tidak ikut campur dalam keputusan seleksi.</p>
                    </div>
                    <div class="filter-controls">
                        <select id="filterProgramProvider" class="filter-select" aria-label="Filter Program">
                            <option value="">Semua Program Saya</option>
                            <?php foreach ($opsi_beasiswa as $ob): ?>
                                <option value="<?= (int) $ob['id_beasiswa'] ?>" <?= ($pre_beasiswa === (int) $ob['id_beasiswa']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ob['nama_beasiswa']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select id="filterStatusProvider" class="filter-select" aria-label="Filter Status">
                            <option value="">Semua Status</option>
                            <option value="menunggu">Menunggu / Proses</option>
                            <option value="revisi">Revisi</option>
                            <option value="diterima">Diterima</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                        <div class="search-box">
                            <i class="ri-search-line"></i>
                            <input type="text" id="searchPelamarProvider" placeholder="Cari mahasiswa / NIM / kampus...">
                        </div>
                        <button type="button" id="resetProviderFilter" class="btn-reset-filter" title="Atur ulang semua filter">
                            <i class="ri-refresh-line"></i> Reset Filter
                        </button>
                    </div>
                </div>

                <div class="table-card">
                    <?php if (count($list_pendaftar) > 0): ?>
                        <div class="table-responsive">
                            <table class="modern-table" id="pelamarProviderTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Mahasiswa</th>
                                        <th>Program &amp; Motivasi</th>
                                        <th>IPK &amp; Berkas</th>
                                        <th>Tahap &amp; Keputusan</th>
                                        <th>Tindakan Provider</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach ($list_pendaftar as $row):
                                        $bid = (int) $row['id_beasiswa'];
                                        $st  = strtolower(trim((string) ($row['status'] ?? 'menunggu')));
                                        $custom_stages = $stages_by_bid[$bid] ?? [];

                                        // Tentukan label tahap saat ini (mendukung custom tahap maupun default)
                                        $tahap_raw   = trim((string) ($row['tahap_verifikasi'] ?? 'screening'));
                                        $tahap_label = simba_get_tahap_label(simba_normalize_tahap($tahap_raw, $st));
                                        if (count($custom_stages) > 0) {
                                            foreach ($custom_stages as $cs) {
                                                if ((string) $cs['id_tahap'] === $tahap_raw || strtolower($cs['nama_tahap']) === strtolower($tahap_raw)) {
                                                    $tahap_label = $cs['nama_tahap'];
                                                    break;
                                                }
                                            }
                                            if ($st === 'diterima' || $st === 'ditolak') {
                                                $last_cs = end($custom_stages);
                                                if ($last_cs) $tahap_label = $last_cs['nama_tahap'];
                                            }
                                        }

                                        $badge_cls = 'badge-pending';
                                        $badge_ico = 'ri-time-line';
                                        if ($st === 'diterima') { $badge_cls = 'badge-approved'; $badge_ico = 'ri-checkbox-circle-line'; }
                                        elseif ($st === 'revisi') { $badge_cls = 'badge-revisi'; $badge_ico = 'ri-edit-circle-line'; }
                                        elseif ($st === 'ditolak') { $badge_cls = 'badge-rejected'; $badge_ico = 'ri-close-circle-line'; }

                                        $univ = $row['universitas'] ?: ($row['profil_universitas'] ?? '');
                                        $search_blob = strtolower(trim(
                                            ($row['nama_lengkap'] ?? '') . ' ' . ($row['email'] ?? '') . ' ' .
                                            ($row['nim'] ?? '') . ' ' . $univ . ' ' . ($row['nama_beasiswa'] ?? '')
                                        ));
                                    ?>
                                    <tr class="provider-app-row"
                                        data-bid="<?= $bid ?>"
                                        data-status="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>"
                                        data-search="<?= htmlspecialchars($search_blob, ENT_QUOTES, 'UTF-8') ?>">
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($row['nama_lengkap']) ?></strong>
                                            <div style="font-size:0.8rem; color:var(--text-muted);"><?= htmlspecialchars($row['email']) ?></div>
                                            <?php if ($univ !== '' || !empty($row['nim'])): ?>
                                                <div style="font-size:0.77rem; color:var(--purple); margin-top:3px;">
                                                    <?= !empty($row['nim']) ? 'NIM ' . htmlspecialchars($row['nim']) : '' ?>
                                                    <?= (!empty($row['nim']) && $univ !== '') ? ' &bull; ' : '' ?>
                                                    <?= htmlspecialchars($univ) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="max-width:240px;">
                                            <strong><?= htmlspecialchars($row['nama_beasiswa']) ?></strong>
                                            <?php if (!empty($row['alasan_mendaftar'])): ?>
                                                <p style="font-size:0.8rem; color:var(--text-muted); margin-top:4px; line-height:1.45;">
                                                    <?= htmlspecialchars(mb_strimwidth($row['alasan_mendaftar'], 0, 120, '...')) ?>
                                                </p>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div style="margin-bottom:6px;">
                                                <span class="ipk-tag">IPK <?= number_format((float) ($row['ipk'] ?? 0), 2) ?></span>
                                            </div>
                                            <div class="doc-links">
                                                <?php if (!empty($row['file_ktm'])): ?>
                                                    <a href="../<?= htmlspecialchars($row['file_ktm']) ?>" target="_blank" class="doc-link"><i class="ri-id-card-line"></i> KTM</a>
                                                <?php endif; ?>
                                                <?php if (!empty($row['file_transkrip'])): ?>
                                                    <a href="../<?= htmlspecialchars($row['file_transkrip']) ?>" target="_blank" class="doc-link"><i class="ri-file-text-line"></i> Transkrip</a>
                                                <?php endif; ?>
                                                <?php if (!empty($row['file_pendukung'])): ?>
                                                    <a href="../<?= htmlspecialchars($row['file_pendukung']) ?>" target="_blank" class="doc-link"><i class="ri-attachment-2"></i> Pendukung</a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="mini-stage-pill">
                                                <i class="ri-flag-2-line"></i> <?= htmlspecialchars($tahap_label) ?>
                                            </div>
                                            <div style="margin-top:4px;">
                                                <span class="status-badge <?= $badge_cls ?>">
                                                    <i class="<?= $badge_ico ?>"></i> <?= htmlspecialchars(ucfirst($st)) ?>
                                                </span>
                                            </div>
                                            <?php if (!empty($row['catatan_admin'])): ?>
                                                <div class="catatan-box">
                                                    <strong>Catatan:</strong> <?= htmlspecialchars($row['catatan_admin']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div style="display:flex; flex-direction:column; gap:6px; align-items:flex-start;">
                                                <a href="screening_berkas.php?id=<?= (int) $row['id_pendaftaran'] ?>"
                                                   class="btn btn-orange" style="padding:7px 14px; font-size:0.8rem; border-radius:50px;">
                                                    <i class="ri-file-search-line"></i> Screening &amp; Tahapan
                                                </a>
                                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                                    <button type="button"
                                                            class="status-badge badge-revisi open-quick-modal"
                                                            style="border:none; cursor:pointer;"
                                                            data-id="<?= (int) $row['id_pendaftaran'] ?>"
                                                            data-nama="<?= htmlspecialchars($row['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>"
                                                            data-beasiswa="<?= htmlspecialchars($row['nama_beasiswa'], ENT_QUOTES, 'UTF-8') ?>"
                                                            data-status="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>"
                                                            data-catatan="<?= htmlspecialchars($row['catatan_admin'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                        <i class="ri-edit-2-line"></i> Putuskan Cepat
                                                    </button>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="empty-state hidden" id="providerFilterEmpty" style="box-shadow:none; padding:36px 20px;">
                            <i class="ri-filter-off-line"></i>
                            <h4>Pelamar Tidak Ditemukan</h4>
                            <p>Tidak ada pelamar yang cocok dengan filter atau kata kunci pencarian saat ini.</p>
                            <button type="button" class="btn btn-outline-purple" id="resetProviderFilterEmpty" style="margin-top:14px; padding:9px 20px; font-size:0.86rem;">
                                <i class="ri-refresh-line"></i> Reset Filter
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="ri-inbox-archive-line"></i>
                            <h4>Belum Ada Pelamar Masuk</h4>
                            <p>Mahasiswa yang mendaftar ke program beasiswa Anda yang sudah tayang akan muncul otomatis di sini.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <!-- ================= MODAL KEPUTUSAN CEPAT PROVIDER ================= -->
    <div class="modal-backdrop" id="quickSelectModal">
        <div class="modal-box modal-lg">
            <div class="modal-header">
                <h3>Keputusan Seleksi Provider</h3>
                <button type="button" class="modal-close" id="closeQuickModal"><i class="ri-close-line"></i></button>
            </div>
            <p class="modal-desc" id="quickModalSub">Tetapkan keputusan seleksi dan catatan untuk pelamar.</p>

            <form action="../provider/proses_seleksi_provider.php" method="POST">
                <input type="hidden" name="id_pendaftaran" id="quickIdPendaftaran">

                <div class="dash-form-group">
                    <label for="quickStatus">Keputusan Seleksi *</label>
                    <select name="status" id="quickStatus" class="dash-select" required>
                        <option value="menunggu">Menunggu / Lanjut Proses</option>
                        <option value="revisi">Revisi (Minta Mahasiswa Perbaiki Berkas)</option>
                        <option value="diterima">Diterima (Lolos Program Beasiswa)</option>
                        <option value="ditolak">Ditolak (Tidak Lolos)</option>
                    </select>
                </div>

                <div class="dash-form-group">
                    <label for="quickCatatan">Catatan / Instruksi dari Provider untuk Mahasiswa</label>
                    <textarea name="catatan_admin" id="quickCatatan" rows="3" class="dash-textarea"
                              placeholder="Contoh: Selamat! Anda lolos seleksi tahap wawancara. Silakan cek email untuk jadwal pencairan."></textarea>
                </div>

                <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:18px;">
                    <button type="button" class="btn btn-outline-purple" id="cancelQuickModal">Batal</button>
                    <button type="submit" class="btn btn-orange">
                        <i class="ri-save-3-line"></i> Simpan Keputusan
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

        // Filter & Reset Filter Pelamar Provider
        const filterProg   = document.getElementById('filterProgramProvider');
        const filterStat   = document.getElementById('filterStatusProvider');
        const searchEl     = document.getElementById('searchPelamarProvider');
        const resetBtn     = document.getElementById('resetProviderFilter');
        const resetEmptyEl = document.getElementById('resetProviderFilterEmpty');
        const emptyBox     = document.getElementById('providerFilterEmpty');
        const tableEl      = document.getElementById('pelamarProviderTable');
        const appRows      = document.querySelectorAll('.provider-app-row');

        function applyProviderFilters() {
            const bid = filterProg ? filterProg.value : '';
            const st  = filterStat ? filterStat.value : '';
            const kw  = searchEl ? searchEl.value.toLowerCase().trim() : '';
            let visible = 0;

            appRows.forEach(row => {
                const matchBid = !bid || row.getAttribute('data-bid') === bid;
                const matchSt  = !st || row.getAttribute('data-status') === st;
                const matchKw  = !kw || (row.getAttribute('data-search') || '').includes(kw);
                const show     = matchBid && matchSt && matchKw;
                row.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            if (emptyBox) {
                const showEmpty = (visible === 0 && appRows.length > 0);
                emptyBox.classList.toggle('hidden', !showEmpty);
                if (tableEl) tableEl.style.display = showEmpty ? 'none' : '';
            }

            if (resetBtn) {
                resetBtn.classList.toggle('has-active-filter', Boolean(bid || st || kw));
            }
        }

        function resetProviderFilters() {
            if (filterProg) filterProg.value = '';
            if (filterStat) filterStat.value = '';
            if (searchEl) searchEl.value = '';
            applyProviderFilters();
        }

        if (filterProg) filterProg.addEventListener('change', applyProviderFilters);
        if (filterStat) filterStat.addEventListener('change', applyProviderFilters);
        if (searchEl) searchEl.addEventListener('input', applyProviderFilters);
        if (resetBtn) resetBtn.addEventListener('click', resetProviderFilters);
        if (resetEmptyEl) resetEmptyEl.addEventListener('click', resetProviderFilters);
        applyProviderFilters();

        // Modal Putuskan Cepat
        const quickModal      = document.getElementById('quickSelectModal');
        const closeQuickModal = document.getElementById('closeQuickModal');
        const cancelQuickBtn  = document.getElementById('cancelQuickModal');

        document.querySelectorAll('.open-quick-modal').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('quickIdPendaftaran').value = btn.dataset.id;
                document.getElementById('quickModalSub').innerHTML =
                    'Pelamar: <strong>' + btn.dataset.nama + '</strong> — ' + btn.dataset.beasiswa;
                const sel = document.getElementById('quickStatus');
                sel.value = ['menunggu', 'revisi', 'diterima', 'ditolak'].includes(btn.dataset.status)
                    ? btn.dataset.status
                    : 'menunggu';
                document.getElementById('quickCatatan').value = btn.dataset.catatan || '';
                quickModal.classList.add('show');
            });
        });

        [closeQuickModal, cancelQuickBtn].forEach(el => {
            if (el) el.addEventListener('click', () => quickModal.classList.remove('show'));
        });
        if (quickModal) {
            quickModal.addEventListener('click', (e) => {
                if (e.target === quickModal) quickModal.classList.remove('show');
            });
        }
    </script>
    <script src="../assets/js/dashboard.js?v=<?= $js_dash_v ?>"></script>
</body>
</html>
