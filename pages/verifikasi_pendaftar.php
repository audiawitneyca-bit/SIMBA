<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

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
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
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
            <div class="topbar-right">
                <a href="dashboard_admin.php" class="btn btn-outline-purple" style="padding: 9px 18px; font-size: 0.85rem;">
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

            <section class="dash-section">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-user-search-fill"></i> Daftar Pengajuan Masuk</h2>
                        <p>Periksa kelengkapan berkas mahasiswa lalu klik <strong>Verifikasi</strong> atau tombol keputusan cepat.</p>
                    </div>
                    <div class="filter-controls">
                        <select id="filterStatus" class="filter-select" aria-label="Filter Status">
                            <option value="">Semua Status</option>
                            <option value="menunggu">Menunggu</option>
                            <option value="revisi">Revisi</option>
                            <option value="diterima">Diterima</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                        <div class="search-box">
                            <i class="ri-search-line"></i>
                            <input type="text" id="searchPendaftar" placeholder="Cari mahasiswa / NIM / beasiswa...">
                        </div>
                    </div>
                </div>

                <div class="table-card">
                    <?php if ($pendaftar && mysqli_num_rows($pendaftar) > 0): ?>
                        <div class="table-responsive">
                            <table class="modern-table" id="pendaftarTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Mahasiswa</th>
                                        <th>Program & Alasan</th>
                                        <th>IPK & Berkas</th>
                                        <th>Status & Catatan</th>
                                        <th>Keputusan Verifikasi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; while ($row = mysqli_fetch_assoc($pendaftar)):
                                        $st = strtolower($row['status'] ?? 'menunggu');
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
                                        data-status="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>">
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
                                        <td style="max-width: 260px;">
                                            <strong><?= htmlspecialchars($row['nama_beasiswa']) ?></strong>
                                            <?php if (!empty($row['alasan_mendaftar'])): ?>
                                                <p style="font-size: 0.82rem; color: var(--text-muted); margin-top:4px; line-height:1.45;">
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
                                            <div class="doc-links">
                                                <?php if (!empty($row['file_ktm'])): ?>
                                                    <a href="../<?= htmlspecialchars($row['file_ktm']) ?>" target="_blank" class="doc-link">
                                                        <i class="ri-id-card-line"></i> KTM
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (!empty($row['file_transkrip'])): ?>
                                                    <a href="../<?= htmlspecialchars($row['file_transkrip']) ?>" target="_blank" class="doc-link">
                                                        <i class="ri-file-text-line"></i> Transkrip
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (empty($row['file_ktm']) && empty($row['file_transkrip'])): ?>
                                                    <span style="font-size:0.78rem; color:#9f92b0;">Belum ada lampiran</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-badge <?= $badge_class ?>">
                                                <i class="<?= $badge_icon ?>"></i>
                                                <?= htmlspecialchars(ucfirst($row['status'] ?? 'Menunggu')) ?>
                                            </span>
                                            <?php if (!empty($row['catatan_admin'])): ?>
                                                <div class="catatan-box">
                                                    <strong>Catatan:</strong> <?= htmlspecialchars($row['catatan_admin']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                                <button type="button"
                                                        class="status-badge badge-revisi open-verif-modal"
                                                        style="border:none; cursor:pointer;"
                                                        data-id="<?= (int)$row['id_pendaftaran'] ?>"
                                                        data-nama="<?= htmlspecialchars($row['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-beasiswa="<?= htmlspecialchars($row['nama_beasiswa'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-status="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-catatan="<?= htmlspecialchars($row['catatan_admin'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                    <i class="ri-shield-check-line"></i> Verifikasi & Catatan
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
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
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
                    <label for="verifStatus">Status Keputusan Seleksi</label>
                    <select name="status" id="verifStatus" class="dash-select" required>
                        <option value="diterima">Diterima (Lolos Seleksi)</option>
                        <option value="revisi">Revisi (Perlu Perbaikan Berkas)</option>
                        <option value="ditolak">Ditolak (Tidak Lolos)</option>
                        <option value="menunggu">Menunggu Verifikasi</option>
                    </select>
                </div>

                <div class="dash-form-group">
                    <label for="verifCatatan">Catatan Admin / Alasan Keputusan</label>
                    <textarea name="catatan_admin" id="verifCatatan" rows="3" class="dash-textarea"
                              placeholder="Contoh: Scan KTM buram, silakan unggah ulang dalam format PDF yang jelas."></textarea>
                    <span class="file-hint">Catatan ini akan tampil sebagai notifikasi di dasbor pendaftar.</span>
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

        // Filter Search & Status Pendaftar
        const searchInput = document.getElementById('searchPendaftar');
        const filterStatus = document.getElementById('filterStatus');
        const rows = document.querySelectorAll('.pendaftar-row');

        function applyPendaftarFilters() {
            const kw = searchInput ? searchInput.value.toLowerCase().trim() : '';
            const st = filterStatus ? filterStatus.value.toLowerCase().trim() : '';
            rows.forEach(row => {
                const matchText = row.getAttribute('data-search').includes(kw);
                const rowStatus = row.getAttribute('data-status');
                const matchStatus = !st || rowStatus === st;
                row.style.display = (matchText && matchStatus) ? '' : 'none';
            });
        }

        if (searchInput) searchInput.addEventListener('input', applyPendaftarFilters);
        if (filterStatus) filterStatus.addEventListener('change', applyPendaftarFilters);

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
                    selectEl.value = 'diterima';
                }
                document.getElementById('verifCatatan').value = btn.dataset.catatan || '';
                verifModal.classList.add('show');
            });
        });

        [closeVerifModal, cancelVerifModal].forEach(el => {
            if (el) el.addEventListener('click', () => verifModal.classList.remove('show'));
        });
        verifModal.addEventListener('click', (e) => {
            if (e.target === verifModal) verifModal.classList.remove('show');
        });
    </script>
</body>
</html>
