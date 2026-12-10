<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

// Tandai semua pendaftar saat ini sudah dilihat oleh admin sehingga badge merah hilang
$q_max = mysqli_query($conn, "SELECT MAX(id_pendaftaran) AS max_id FROM pendaftaran");
$max_row = mysqli_fetch_assoc($q_max);
$_SESSION['last_seen_pendaftar_id'] = (int)($max_row['max_id'] ?? 0);

$pendaftar = mysqli_query($conn, "
    SELECT p.*, u.nama_lengkap, u.email, u.nim, u.jenjang, u.jurusan, b.nama_beasiswa
    FROM pendaftaran p
    JOIN users u ON p.id_user = u.id_user
    JOIN beasiswa b ON p.id_beasiswa = b.id_beasiswa
    ORDER BY p.id_pendaftaran DESC
");

$list_pendaftar  = [];
$opsi_beasiswa   = [];
$cnt_screening   = 0;
$cnt_lanjutan    = 0;
$cnt_revisi      = 0;
$cnt_selesai     = 0;

if ($pendaftar) {
    while ($r = mysqli_fetch_assoc($pendaftar)) {
        $list_pendaftar[] = $r;
        $nama_b = trim($r['nama_beasiswa'] ?? '');
        if ($nama_b !== '' && !in_array($nama_b, $opsi_beasiswa, true)) {
            $opsi_beasiswa[] = $nama_b;
        }
        $st_r = strtolower($r['status'] ?? 'menunggu');
        $th_r = simba_normalize_tahap($r['tahap_verifikasi'] ?? null, $st_r);
        if ($st_r === 'revisi') {
            $cnt_revisi++;
        } elseif ($st_r === 'diterima' || $st_r === 'ditolak') {
            $cnt_selesai++;
        } elseif ($th_r === 'screening' || $th_r === 'pendaftaran') {
            $cnt_screening++;
        } else {
            $cnt_lanjutan++;
        }
    }
}

$tahap_list  = simba_get_tahap_list();
$css_style_v = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v  = @filemtime('../assets/css/dashboard.css') ?: time();
$js_dash_v   = @filemtime('../assets/js/dashboard.js') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Pendaftar — SIMBA</title>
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
            <a href="dashboard_admin.php" class="menu-item" title="Ringkasan Admin">
                <i class="ri-pie-chart-2-line"></i>
                <span class="sidebar-text">Ringkasan</span>
            </a>
            <a href="kelola_beasiswa.php" class="menu-item" title="Kelola Beasiswa">
                <i class="ri-award-line"></i>
                <span class="sidebar-text">Kelola Beasiswa</span>
            </a>
            <a href="verifikasi_pendaftar.php" class="menu-item active" title="Verifikasi Pendaftar">
                <i class="ri-user-follow-line"></i>
                <span class="sidebar-text">Verifikasi Pendaftar</span>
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

    <!-- ================= KONTEN UTAMA ================= -->
    <main class="dash-main">
        <header class="dash-topbar">
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn"><i class="ri-menu-2-line"></i></button>
                <div>
                    <h1>Verifikasi Pendaftaran Mahasiswa</h1>
                    <p>Tinjau berkas KTM, transkrip nilai, IPK, dan tetapkan hasil seleksi (Terima, Revisi, atau Tolak).</p>
                </div>
            </div>
            <div class="topbar-right" style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="cetak_rekap.php" class="btn btn-outline-purple" style="padding: 9px 16px; font-size: 0.84rem;">
                    <i class="ri-printer-line"></i> Cetak Rekap Penerima
                </a>
                <a href="../admin/export_rekap.php" class="btn btn-orange" style="padding: 9px 16px; font-size: 0.84rem;">
                    <i class="ri-file-excel-2-line"></i> Export CSV Penerima
                </a>
                <a href="dashboard_admin.php" class="btn btn-outline-purple" style="padding: 9px 16px; font-size: 0.84rem;">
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

            <!-- Ringkasan Tahapan Verifikasi -->
            <section class="summary-grid-four">
                <div class="summary-card-compact">
                    <div class="summary-icon icon-purple"><i class="ri-file-search-fill"></i></div>
                    <div>
                        <span class="summary-label">Screening Berkas</span>
                        <h3><?= $cnt_screening ?></h3>
                    </div>
                </div>
                <div class="summary-card-compact">
                    <div class="summary-icon" style="background:#e0f2fe; color:#0284c7;"><i class="ri-scales-3-fill"></i></div>
                    <div>
                        <span class="summary-label">Verifikasi / Seleksi</span>
                        <h3><?= $cnt_lanjutan ?></h3>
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
                    <div class="summary-icon icon-green"><i class="ri-megaphone-fill"></i></div>
                    <div>
                        <span class="summary-label">Pengumuman Akhir</span>
                        <h3><?= $cnt_selesai ?></h3>
                    </div>
                </div>
            </section>

            <section class="dash-section">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-user-search-fill"></i> Daftar Pengajuan & Screening Berkas</h2>
                        <p>Klik <strong>Screening Berkas</strong> untuk meninjau dokumen KTM & Transkrip secara langsung serta mengatur tahapan verifikasi.</p>
                    </div>
                    <div class="filter-controls">
                        <select id="filterBeasiswa" class="filter-select" aria-label="Filter Program Beasiswa">
                            <option value="">Semua Beasiswa</option>
                            <?php foreach ($opsi_beasiswa as $ob): ?>
                                <option value="<?= htmlspecialchars(strtolower($ob), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($ob) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="filterTahap" class="filter-select" aria-label="Filter Tahap Verifikasi">
                            <option value="">Semua Tahap</option>
                            <option value="screening">Tahap 2: Screening Berkas</option>
                            <option value="verifikasi_akademik">Tahap 3: Verifikasi Akademik</option>
                            <option value="seleksi_akhir">Tahap 4: Seleksi Akhir</option>
                            <option value="pengumuman">Tahap 5: Pengumuman</option>
                        </select>
                        <select id="filterStatus" class="filter-select" aria-label="Filter Status">
                            <option value="">Semua Status</option>
                            <option value="menunggu">Menunggu / Proses</option>
                            <option value="revisi">Revisi</option>
                            <option value="diterima">Diterima</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                        <div class="search-box">
                            <i class="ri-search-line"></i>
                            <input type="text" id="searchPendaftar" placeholder="Cari mahasiswa / NIM / beasiswa...">
                        </div>
                        <button type="button" id="resetPendaftarFilter" class="btn-reset-filter" title="Atur ulang semua filter dan pencarian">
                            <i class="ri-refresh-line"></i> Reset Filter
                        </button>
                    </div>
                </div>

                <div class="table-card">
                    <?php if (count($list_pendaftar) > 0): ?>
                        <div class="table-responsive">
                            <table class="modern-table" id="pendaftarTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Mahasiswa</th>
                                        <th>Program & Alasan</th>
                                        <th>IPK & Screening Berkas</th>
                                        <th>Tahap Verifikasi & Status</th>
                                        <th>Tindakan Screening</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach ($list_pendaftar as $row):
                                        $st = strtolower($row['status'] ?? 'menunggu');
                                        $tahap_key   = simba_normalize_tahap($row['tahap_verifikasi'] ?? null, $st);
                                        $tahap_order = simba_get_tahap_order($tahap_key);
                                        $tahap_label = simba_get_tahap_label($tahap_key);
                                        $ktm_meta    = simba_doc_status_meta($row['status_ktm'] ?? 'menunggu');
                                        $trans_meta  = simba_doc_status_meta($row['status_transkrip'] ?? 'menunggu');

                                        $badge_class = 'badge-pending';
                                        $badge_icon  = 'ri-time-line';
                                        $dot_mod     = '';
                                        if (str_contains($st, 'terima') || str_contains($st, 'lolos')) {
                                            $badge_class = 'badge-approved';
                                            $badge_icon  = 'ri-checkbox-circle-line';
                                            $dot_mod     = 'dot-approved';
                                        } elseif (str_contains($st, 'revisi')) {
                                            $badge_class = 'badge-revisi';
                                            $badge_icon  = 'ri-edit-circle-line';
                                            $dot_mod     = 'dot-revisi';
                                        } elseif (str_contains($st, 'tolak') || str_contains($st, 'gagal')) {
                                            $badge_class = 'badge-rejected';
                                            $badge_icon  = 'ri-close-circle-line';
                                            $dot_mod     = 'dot-rejected';
                                        }
                                        $search_blob = strtolower(trim(
                                            ($row['nama_lengkap'] ?? '') . ' ' .
                                            ($row['email'] ?? '') . ' ' .
                                            ($row['nim'] ?? '') . ' ' .
                                            ($row['jurusan'] ?? '') . ' ' .
                                            ($row['nama_beasiswa'] ?? '')
                                        ));
                                    ?>
                                    <tr class="pendaftar-row"
                                        data-search="<?= htmlspecialchars($search_blob, ENT_QUOTES, 'UTF-8') ?>"
                                        data-status="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>"
                                        data-tahap="<?= htmlspecialchars($tahap_key, ENT_QUOTES, 'UTF-8') ?>"
                                        data-beasiswa="<?= htmlspecialchars(strtolower(trim($row['nama_beasiswa'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($row['nama_lengkap']) ?></strong><br>
                                            <span style="font-size: 0.82rem; color: var(--text-muted);"><?= htmlspecialchars($row['email']) ?></span>
                                            <?php if (!empty($row['nim']) || !empty($row['jurusan'])): ?>
                                                <div style="margin-top:4px; font-size:0.78rem; color:var(--purple);">
                                                    <?= !empty($row['nim']) ? 'NIM: ' . htmlspecialchars($row['nim']) : '' ?>
                                                    <?= (!empty($row['nim']) && !empty($row['jurusan'])) ? ' • ' : '' ?>
                                                    <?= htmlspecialchars(trim(($row['jenjang'] ?? '') . ' ' . ($row['jurusan'] ?? ''))) ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($row['tanggal_daftar'])): ?>
                                                <div style="font-size:0.74rem; color:#9f92b0; margin-top:2px;">
                                                    Daftar: <?= date('d M Y, H:i', strtotime($row['tanggal_daftar'])) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="max-width: 240px;">
                                            <strong><?= htmlspecialchars($row['nama_beasiswa']) ?></strong>
                                            <?php if (!empty($row['alasan_mendaftar'])): ?>
                                                <p style="font-size: 0.81rem; color: var(--text-muted); margin-top:4px; line-height:1.45;">
                                                    <?= nl2br(htmlspecialchars($row['alasan_mendaftar'])) ?>
                                                </p>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div style="margin-bottom:8px;">
                                                <?php if (isset($row['ipk']) && $row['ipk'] !== null && $row['ipk'] !== ''): ?>
                                                    <span class="ipk-tag">IPK <?= number_format((float)$row['ipk'], 2) ?></span>
                                                <?php else: ?>
                                                    <span class="ipk-tag">-</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="doc-links" style="flex-direction:column; align-items:flex-start; gap:5px;">
                                                <?php if (!empty($row['file_ktm'])): ?>
                                                    <a href="../<?= htmlspecialchars($row['file_ktm']) ?>" target="_blank" class="doc-link">
                                                        <i class="ri-id-card-line"></i> KTM • <span style="opacity:0.85;"><?= htmlspecialchars($ktm_meta['short']) ?></span>
                                                    </a>
                                                <?php else: ?>
                                                    <span style="font-size:0.75rem; color:#9f92b0;">KTM: Belum ada</span>
                                                <?php endif; ?>
                                                <?php if (!empty($row['file_transkrip'])): ?>
                                                    <a href="../<?= htmlspecialchars($row['file_transkrip']) ?>" target="_blank" class="doc-link">
                                                        <i class="ri-file-text-line"></i> Transkrip • <span style="opacity:0.85;"><?= htmlspecialchars($trans_meta['short']) ?></span>
                                                    </a>
                                                <?php else: ?>
                                                    <span style="font-size:0.75rem; color:#9f92b0;">Transkrip: Belum ada</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="mini-stage-pill">
                                                <i class="ri-flag-2-line"></i> Tahap <?= $tahap_order ?>/5 • <?= htmlspecialchars($tahap_label) ?>
                                            </div>
                                            <div style="margin-bottom:5px;">
                                                <span class="status-badge <?= $badge_class ?>">
                                                    <i class="<?= $badge_icon ?>"></i>
                                                    <?= htmlspecialchars(ucfirst($row['status'] ?? 'Menunggu')) ?>
                                                </span>
                                            </div>
                                            <div class="mini-stage-dots" title="Tahap <?= $tahap_order ?> dari 5">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <span class="<?= $i <= $tahap_order ? 'filled ' . $dot_mod : '' ?>"></span>
                                                <?php endfor; ?>
                                            </div>
                                            <?php if (!empty($row['catatan_admin'])): ?>
                                                <div class="catatan-box">
                                                    <strong>Catatan:</strong> <?= htmlspecialchars($row['catatan_admin']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div style="display: flex; flex-direction: column; gap: 6px; align-items: flex-start;">
                                                <a href="screening_berkas.php?id=<?= (int)$row['id_pendaftaran'] ?>"
                                                   class="btn btn-orange" style="padding: 7px 14px; font-size: 0.8rem; border-radius: 50px;">
                                                    <i class="ri-file-search-line"></i> Screening Berkas
                                                </a>
                                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                                    <button type="button"
                                                            class="status-badge badge-revisi open-verif-modal"
                                                            style="border:none; cursor:pointer;"
                                                            data-id="<?= (int)$row['id_pendaftaran'] ?>"
                                                            data-nama="<?= htmlspecialchars($row['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>"
                                                            data-beasiswa="<?= htmlspecialchars($row['nama_beasiswa'], ENT_QUOTES, 'UTF-8') ?>"
                                                            data-status="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>"
                                                            data-tahap="<?= htmlspecialchars($tahap_key, ENT_QUOTES, 'UTF-8') ?>"
                                                            data-catatan="<?= htmlspecialchars($row['catatan_admin'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                        <i class="ri-edit-2-line"></i> Ubah Cepat
                                                    </button>
                                                    <a href="../admin/proses_verifikasi.php?id=<?= $row['id_pendaftaran'] ?>&status=diterima"
                                                       class="status-badge badge-approved" style="text-decoration: none;" title="Terima langsung">
                                                        <i class="ri-check-line"></i> Terima
                                                    </a>
                                                    <a href="../admin/proses_verifikasi.php?id=<?= $row['id_pendaftaran'] ?>&status=ditolak"
                                                       class="status-badge badge-rejected" style="text-decoration: none;" title="Tolak langsung">
                                                        <i class="ri-close-line"></i> Tolak
                                                    </a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="empty-state hidden" id="pendaftarFilterEmpty" style="box-shadow:none; padding: 36px 20px;">
                            <i class="ri-filter-off-line"></i>
                            <h4>Data Pendaftar Tidak Ditemukan</h4>
                            <p>Tidak ada pengajuan yang cocok dengan kombinasi filter atau kata kunci pencarian saat ini.</p>
                            <button type="button" class="btn btn-outline-purple" id="resetPendaftarFilterEmpty" style="margin-top: 14px; padding: 9px 20px; font-size: 0.86rem;">
                                <i class="ri-refresh-line"></i> Reset Filter
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="ri-inbox-archive-line"></i>
                            <h4>Belum Ada Pengajuan Mahasiswa</h4>
                            <p>Belum ada mahasiswa yang mengajukan pendaftaran beasiswa saat ini.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <!-- ================= MODAL VERIFIKASI + CATATAN ADMIN ================= -->
    <div class="modal-backdrop" id="verifModal">
        <div class="modal-box modal-lg">
            <div class="modal-header">
                <h3>Keputusan Verifikasi Berkas</h3>
                <button type="button" class="modal-close" id="closeVerifModal"><i class="ri-close-line"></i></button>
            </div>
            <p class="modal-desc" id="verifModalSub">Tetapkan status seleksi dan beri catatan untuk mahasiswa pendaftar.</p>

            <form action="../admin/proses_verifikasi.php" method="POST">
                <input type="hidden" name="id_pendaftaran" id="verifIdPendaftaran">

                <div class="dash-form-group">
                    <label for="verifTahap">Tahap Verifikasi</label>
                    <select name="tahap_verifikasi" id="verifTahap" class="dash-select" required>
                        <option value="screening">Tahap 2: Screening Berkas</option>
                        <option value="verifikasi_akademik">Tahap 3: Verifikasi Akademik</option>
                        <option value="seleksi_akhir">Tahap 4: Seleksi Akhir</option>
                        <option value="pengumuman">Tahap 5: Pengumuman</option>
                    </select>
                </div>

                <div class="dash-form-group">
                    <label for="verifStatus">Status Keputusan Seleksi</label>
                    <select name="status" id="verifStatus" class="dash-select" required>
                        <option value="menunggu">Menunggu / Dalam Proses</option>
                        <option value="revisi">Revisi (Perlu Perbaikan Berkas)</option>
                        <option value="diterima">Diterima (Lolos Seleksi)</option>
                        <option value="ditolak">Ditolak (Tidak Lolos)</option>
                    </select>
                </div>

                <div class="dash-form-group">
                    <label for="verifCatatan">Catatan / Instruksi Admin untuk Pendaftar</label>
                    <textarea name="catatan_admin" id="verifCatatan" rows="3" class="dash-textarea"
                              placeholder="Contoh (Diterima): Selamat! Silakan hubungi Instansi Penyelenggara maks 7 hari kerja dengan membawa Bukti Lolos SIMBA.&#10;Contoh (Revisi/Ditolak): Scan KTM buram atau IPK belum memenuhi syarat minimal."></textarea>
                    <span class="file-hint">Catatan ini tampil langsung di dasbor &amp; Bukti Lolos Seleksi mahasiswa.</span>
                </div>

                <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:18px;">
                    <button type="button" class="btn btn-outline-purple" id="cancelVerifModal">Batal</button>
                    <button type="submit" class="btn btn-orange">
                        <i class="ri-save-3-line"></i> Simpan Keputusan
                    </button>
                </div>
            </form>
        </div>
    </div>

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

        // Filter Search, Program Beasiswa, Tahap & Status Pendaftar
        const searchInput          = document.getElementById('searchPendaftar');
        const filterBeasiswa       = document.getElementById('filterBeasiswa');
        const filterStatus         = document.getElementById('filterStatus');
        const filterTahap          = document.getElementById('filterTahap');
        const resetPendaftarBtn    = document.getElementById('resetPendaftarFilter');
        const resetPendaftarEmpty  = document.getElementById('resetPendaftarFilterEmpty');
        const emptyPendaftarFilter = document.getElementById('pendaftarFilterEmpty');
        const pendaftarTableEl     = document.getElementById('pendaftarTable');
        const rows = document.querySelectorAll('.pendaftar-row');

        function applyPendaftarFilters() {
            const kw = searchInput ? searchInput.value.toLowerCase().trim() : '';
            const fb = filterBeasiswa ? filterBeasiswa.value.toLowerCase().trim() : '';
            const st = filterStatus ? filterStatus.value.toLowerCase().trim() : '';
            const th = filterTahap ? filterTahap.value.toLowerCase().trim() : '';
            let visibleCount = 0;

            rows.forEach(row => {
                const matchText     = (row.getAttribute('data-search') || '').includes(kw);
                const rowBeasiswa   = row.getAttribute('data-beasiswa') || '';
                const rowStatus     = row.getAttribute('data-status') || '';
                const rowTahap      = row.getAttribute('data-tahap') || '';
                const matchBeasiswa = !fb || rowBeasiswa === fb;
                const matchStatus   = !st || rowStatus === st;
                const matchTahap    = !th || rowTahap === th;
                const show          = (matchText && matchBeasiswa && matchStatus && matchTahap);
                row.style.display   = show ? '' : 'none';
                if (show) visibleCount++;
            });

            if (emptyPendaftarFilter) {
                const showEmpty = (visibleCount === 0 && rows.length > 0);
                emptyPendaftarFilter.classList.toggle('hidden', !showEmpty);
                if (pendaftarTableEl) {
                    pendaftarTableEl.style.display = showEmpty ? 'none' : '';
                }
            }

            if (resetPendaftarBtn) {
                const hasFilter = Boolean(kw || fb || st || th);
                resetPendaftarBtn.classList.toggle('has-active-filter', hasFilter);
            }
        }

        function resetPendaftarFilters() {
            if (searchInput) searchInput.value = '';
            if (filterBeasiswa) filterBeasiswa.value = '';
            if (filterStatus) filterStatus.value = '';
            if (filterTahap) filterTahap.value = '';
            applyPendaftarFilters();
        }

        if (searchInput) searchInput.addEventListener('input', applyPendaftarFilters);
        if (filterBeasiswa) filterBeasiswa.addEventListener('change', applyPendaftarFilters);
        if (filterStatus) filterStatus.addEventListener('change', applyPendaftarFilters);
        if (filterTahap) filterTahap.addEventListener('change', applyPendaftarFilters);
        if (resetPendaftarBtn) resetPendaftarBtn.addEventListener('click', resetPendaftarFilters);
        if (resetPendaftarEmpty) resetPendaftarEmpty.addEventListener('click', resetPendaftarFilters);

        // Modal Verifikasi Admin
        const verifModal = document.getElementById('verifModal');
        const closeVerifModal = document.getElementById('closeVerifModal');
        const cancelVerifModal = document.getElementById('cancelVerifModal');

        document.querySelectorAll('.open-verif-modal').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('verifIdPendaftaran').value = btn.dataset.id;
                document.getElementById('verifModalSub').innerHTML =
                    'Pendaftar: <strong>' + btn.dataset.nama + '</strong> — ' + btn.dataset.beasiswa;
                const selectEl = document.getElementById('verifStatus');
                if (['diterima', 'revisi', 'ditolak', 'menunggu'].includes(btn.dataset.status)) {
                    selectEl.value = btn.dataset.status;
                } else {
                    selectEl.value = 'menunggu';
                }
                const tahapEl = document.getElementById('verifTahap');
                if (tahapEl && ['screening', 'verifikasi_akademik', 'seleksi_akhir', 'pengumuman'].includes(btn.dataset.tahap)) {
                    tahapEl.value = btn.dataset.tahap;
                }
                document.getElementById('verifCatatan').value = btn.dataset.catatan || '';
                verifModal.classList.add('show');
            });
        });

        const verifStatusEl = document.getElementById('verifStatus');
        const verifTahapEl  = document.getElementById('verifTahap');
        if (verifStatusEl && verifTahapEl) {
            verifStatusEl.addEventListener('change', () => {
                if (verifStatusEl.value === 'diterima' || verifStatusEl.value === 'ditolak') {
                    verifTahapEl.value = 'pengumuman';
                }
            });
        }

        [closeVerifModal, cancelVerifModal].forEach(el => {
            if (el) el.addEventListener('click', () => verifModal.classList.remove('show'));
        });
        verifModal.addEventListener('click', (e) => {
            if (e.target === verifModal) verifModal.classList.remove('show');
        });
    </script>
    <script src="../assets/js/dashboard.js?v=<?= $js_dash_v ?>"></script>
</body>
</html>
