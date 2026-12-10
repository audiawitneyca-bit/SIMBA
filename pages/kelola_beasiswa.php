<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

// Query daftar beasiswa beserta jumlah pendaftarnya
$data_beasiswa = mysqli_query($conn, "
    SELECT b.*, COUNT(p.id_pendaftaran) AS total_pelamar
    FROM beasiswa b
    LEFT JOIN pendaftaran p ON b.id_beasiswa = p.id_beasiswa
    GROUP BY b.id_beasiswa
    ORDER BY b.id_beasiswa DESC
");

// Hitung pendaftar baru yang belum dilihat admin untuk badge notifikasi sidebar
$last_seen_id   = $_SESSION['last_seen_pendaftar_id'] ?? 0;
$q_notif        = mysqli_query($conn, "SELECT COUNT(*) AS baru FROM pendaftaran WHERE (LOWER(status) LIKE '%menunggu%' OR LOWER(status) LIKE '%proses%' OR LOWER(status) LIKE '%pending%') AND id_pendaftaran > $last_seen_id");
$jml_notif_baru = (int)(mysqli_fetch_assoc($q_notif)['baru'] ?? 0);
$css_style_v    = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v     = @filemtime('../assets/css/dashboard.css') ?: time();
$js_dash_v      = @filemtime('../assets/js/dashboard.js') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Beasiswa — SIMBA</title>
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
            <a href="dashboard_admin.php" class="menu-item" title="Ringkasan Admin">
                <i class="ri-pie-chart-2-line"></i>
                <span class="sidebar-text">Ringkasan</span>
            </a>
            <a href="review_beasiswa_admin.php" class="menu-item" title="Review Beasiswa Provider">
                <i class="ri-shield-check-line"></i>
                <span class="sidebar-text">Review Beasiswa</span>
            </a>
            <a href="kelola_beasiswa.php" class="menu-item active" title="Direktori Beasiswa">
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

    <!-- ================= KONTEN UTAMA ================= -->
    <main class="dash-main">
        <header class="dash-topbar">
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn"><i class="ri-menu-2-line"></i></button>
                <div>
                    <h1>Direktori &amp; Kurasi Program Beasiswa</h1>
                    <p>Pantau seluruh program beasiswa yang diajukan Provider, tetapkan program unggulan, atau review pengajuan baru di antrean Admin.</p>
                </div>
            </div>
            <div class="topbar-right">
                <a href="review_beasiswa_admin.php" class="btn btn-orange" style="padding: 8px 15px; font-size: 0.83rem;">
                    <i class="ri-shield-check-line"></i> Review Pengajuan Provider
                </a>
                <a href="dashboard_admin.php" class="btn btn-outline-purple" style="padding: 8px 15px; font-size: 0.83rem;">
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

            <div class="dash-alert alert-info" data-persist="true">
                <i class="ri-information-fill"></i>
                <span><strong>Info Alur 3 Aktor:</strong> Program beasiswa utama diajukan langsung oleh <strong>Provider Instansi</strong> dan masuk ke halaman <a href="review_beasiswa_admin.php" style="font-weight:800; text-decoration:underline;">Review Beasiswa Provider</a> untuk disetujui atau ditolak Admin SIMBA.</span>
            </div>

            <!-- Form Tambah Program Beasiswa Baru (Full Width) -->
            <section class="dash-section">
                <div class="beasiswa-card" style="width: 100%;">
                    <div class="section-bar" style="margin-bottom: 18px;">
                        <div>
                            <h2><i class="ri-add-circle-fill"></i> Tambah Program Beasiswa Baru</h2>
                            <p>Lengkapi detail program beasiswa yang akan dibuka untuk mahasiswa.</p>
                        </div>
                    </div>

                    <form action="../admin/proses_beasiswa.php" method="POST">
                        <div class="form-grid-2">
                            <div class="dash-form-group">
                                <label>Nama Program Beasiswa</label>
                                <input type="text" name="nama_beasiswa" class="dash-input" placeholder="Contoh: Beasiswa Prestasi Akademik 2026" required>
                            </div>
                            <div class="dash-form-group">
                                <label>Penyelenggara / Mitra</label>
                                <input type="text" name="penyelenggara" class="dash-input" placeholder="Contoh: SIMBA Foundation / Kemendikbud" value="SIMBA Foundation">
                            </div>
                        </div>

                        <div class="dash-form-group">
                            <label>Deskripsi & Persyaratan Singkat</label>
                            <textarea name="deskripsi" rows="3" class="dash-textarea" placeholder="Jelaskan kriteria penerima, cakupan dana, dan dokumen syarat..." required></textarea>
                        </div>

                        <div class="form-grid-2">
                            <div class="dash-form-group">
                                <label>Jenjang Sasaran</label>
                                <select name="jenjang" class="dash-select">
                                    <option value="S1 / D3">S1 / D3</option>
                                    <option value="S1">S1</option>
                                    <option value="D3">D3</option>
                                    <option value="S2">S2</option>
                                    <option value="Semua Jenjang">Semua Jenjang</option>
                                </select>
                            </div>
                            <div class="dash-form-group">
                                <label>Target Jurusan / Prodi</label>
                                <input type="text" name="jurusan" class="dash-input" placeholder="Contoh: Semua Jurusan / Teknik Informatika" value="Semua Jurusan">
                            </div>
                        </div>

                        <div class="form-grid-2" style="margin-bottom: 8px;">
                            <div class="dash-form-group">
                                <label>Kuota Penerima (Orang)</label>
                                <input type="number" name="kuota" min="1" class="dash-input" placeholder="Contoh: 50" required>
                            </div>
                            <div class="dash-form-group">
                                <label>Batas Pendaftaran (Deadline)</label>
                                <input type="date" name="deadline" class="dash-input" required>
                            </div>
                        </div>

                        <div class="form-grid-2" style="margin-bottom: 4px;">
                            <div class="dash-form-group" style="margin-bottom: 0;">
                                <label>Status Program</label>
                                <select name="status" class="dash-select">
                                    <option value="Aktif">Aktif (Dibuka)</option>
                                    <option value="Ditutup">Ditutup</option>
                                </select>
                            </div>
                            <div class="dash-form-group" style="margin-bottom: 0; display:flex; justify-content:flex-end;">
                                <button type="submit" name="tambah" class="btn btn-orange btn-lg" style="width: 100%; justify-content: center;">
                                    <i class="ri-save-3-line"></i> Simpan Program Beasiswa
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </section>

            <!-- Daftar Beasiswa Aktif -->
            <section class="dash-section">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-list-check-2"></i> Daftar Program Beasiswa</h2>
                        <p>Seluruh program beasiswa yang tersimpan dan ditampilkan kepada calon pendaftar.</p>
                    </div>
                </div>

                <div class="table-card">
                    <?php if ($data_beasiswa && mysqli_num_rows($data_beasiswa) > 0): ?>
                        <div class="table-responsive">
                            <table class="modern-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Program Beasiswa</th>
                                        <th>Jenjang & Jurusan</th>
                                        <th>Kuota & Pelamar</th>
                                        <th>Deadline & Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; while ($row = mysqli_fetch_assoc($data_beasiswa)):
                                        $is_top = !empty($row['is_unggulan']) && $row['is_unggulan'] == 1;
                                        $status_prog = $row['status'] ?? 'Aktif';
                                        $is_aktif = strtolower($status_prog) === 'aktif';
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td style="max-width: 300px;">
                                            <strong><?= htmlspecialchars($row['nama_beasiswa']) ?></strong>
                                            <div style="font-size:0.78rem; color:var(--orange); font-weight:700; margin-top:2px;">
                                                <?= htmlspecialchars($row['penyelenggara'] ?? 'SIMBA Foundation') ?>
                                            </div>
                                            <p style="font-size: 0.82rem; color: var(--text-muted); margin-top:4px; line-height:1.4;">
                                                <?= htmlspecialchars($row['deskripsi']) ?>
                                            </p>
                                            <?php if ($is_top): ?>
                                                <span class="deadline-pill" style="margin-top:6px;"><i class="ri-fire-fill"></i> Paling Banyak Diminati</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="meta-tag"><?= htmlspecialchars($row['jenjang'] ?? 'S1 / D3') ?></span><br>
                                            <span style="font-size:0.82rem; color:var(--text-muted); display:inline-block; margin-top:4px;">
                                                <?= htmlspecialchars($row['jurusan'] ?? 'Semua Jurusan') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="kuota-pill"><?= (int)$row['kuota'] ?> Kuota</span>
                                            <div style="font-size:0.78rem; color:var(--text-muted); margin-top:4px;">
                                                <?= (int)$row['total_pelamar'] ?> pelamar masuk
                                            </div>
                                        </td>
                                        <td>
                                            <span class="deadline-pill"><?= htmlspecialchars($row['deadline']) ?></span><br>
                                            <span class="status-badge <?= $is_aktif ? 'badge-approved' : 'badge-rejected' ?>" style="margin-top:6px; font-size:0.75rem; padding:4px 10px;">
                                                <?= htmlspecialchars($status_prog) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                                <button type="button"
                                                        class="status-badge badge-revisi open-edit-modal"
                                                        style="border:none; cursor:pointer;"
                                                        data-id="<?= (int)$row['id_beasiswa'] ?>"
                                                        data-nama="<?= htmlspecialchars($row['nama_beasiswa'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-penyelenggara="<?= htmlspecialchars($row['penyelenggara'] ?? 'SIMBA Foundation', ENT_QUOTES, 'UTF-8') ?>"
                                                        data-deskripsi="<?= htmlspecialchars($row['deskripsi'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-jenjang="<?= htmlspecialchars($row['jenjang'] ?? 'S1 / D3', ENT_QUOTES, 'UTF-8') ?>"
                                                        data-jurusan="<?= htmlspecialchars($row['jurusan'] ?? 'Semua Jurusan', ENT_QUOTES, 'UTF-8') ?>"
                                                        data-kuota="<?= (int)$row['kuota'] ?>"
                                                        data-deadline="<?= htmlspecialchars($row['deadline'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                        data-status="<?= htmlspecialchars($status_prog, ENT_QUOTES, 'UTF-8') ?>">
                                                    <i class="ri-edit-line"></i> Edit
                                                </button>
                                                <?php if (!$is_top): ?>
                                                    <a href="../admin/proses_beasiswa.php?unggulan=<?= $row['id_beasiswa'] ?>"
                                                       class="status-badge badge-pending" style="text-decoration: none;" title="Tampilkan sebagai Paling Banyak Diminati di Landing Page">
                                                        <i class="ri-star-line"></i> Set Unggulan
                                                    </a>
                                                <?php endif; ?>
                                                <a href="../admin/proses_beasiswa.php?hapus=<?= $row['id_beasiswa'] ?>"
                                                   onclick="return confirm('Yakin ingin menghapus program beasiswa ini?')"
                                                   class="status-badge badge-rejected" style="text-decoration: none;">
                                                    <i class="ri-delete-bin-6-line"></i> Hapus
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
                            <i class="ri-award-line"></i>
                            <h4>Belum Ada Program Beasiswa</h4>
                            <p>Gunakan formulir di atas untuk menambahkan program beasiswa pertama.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <!-- ================= MODAL EDIT PROGRAM BEASISWA ================= -->
    <div class="modal-backdrop" id="editBeasiswaModal">
        <div class="modal-box modal-lg">
            <div class="modal-header">
                <h3>Edit Program Beasiswa</h3>
                <button type="button" class="modal-close" id="closeEditModal"><i class="ri-close-line"></i></button>
            </div>
            <p class="modal-desc">Perbarui rincian program beasiswa di bawah ini lalu simpan perubahan.</p>

            <form action="../admin/proses_beasiswa.php" method="POST">
                <input type="hidden" name="id_beasiswa" id="editId">

                <div class="form-grid-2">
                    <div class="dash-form-group">
                        <label>Nama Program Beasiswa</label>
                        <input type="text" name="nama_beasiswa" id="editNama" class="dash-input" required>
                    </div>
                    <div class="dash-form-group">
                        <label>Penyelenggara</label>
                        <input type="text" name="penyelenggara" id="editPenyelenggara" class="dash-input" required>
                    </div>
                </div>

                <div class="dash-form-group">
                    <label>Deskripsi & Persyaratan</label>
                    <textarea name="deskripsi" id="editDeskripsi" rows="3" class="dash-textarea" required></textarea>
                </div>

                <div class="form-grid-2">
                    <div class="dash-form-group">
                        <label>Jenjang Sasaran</label>
                        <select name="jenjang" id="editJenjang" class="dash-select">
                            <option value="S1 / D3">S1 / D3</option>
                            <option value="S1">S1</option>
                            <option value="D3">D3</option>
                            <option value="S2">S2</option>
                            <option value="Semua Jenjang">Semua Jenjang</option>
                        </select>
                    </div>
                    <div class="dash-form-group">
                        <label>Target Jurusan</label>
                        <input type="text" name="jurusan" id="editJurusan" class="dash-input" required>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="dash-form-group">
                        <label>Kuota Penerima</label>
                        <input type="number" name="kuota" id="editKuota" min="1" class="dash-input" required>
                    </div>
                    <div class="dash-form-group">
                        <label>Batas Pendaftaran</label>
                        <input type="date" name="deadline" id="editDeadline" class="dash-input" required>
                    </div>
                </div>

                <div class="dash-form-group">
                    <label>Status Program</label>
                    <select name="status" id="editStatus" class="dash-select">
                        <option value="Aktif">Aktif (Dibuka)</option>
                        <option value="Ditutup">Ditutup</option>
                    </select>
                </div>

                <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:18px;">
                    <button type="button" class="btn btn-outline-purple" id="cancelEditModal">Batal</button>
                    <button type="submit" name="edit" class="btn btn-orange">
                        <i class="ri-save-3-line"></i> Simpan Perubahan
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

        // Modal Edit Beasiswa
        const editModal = document.getElementById('editBeasiswaModal');
        const closeEditModal = document.getElementById('closeEditModal');
        const cancelEditModal = document.getElementById('cancelEditModal');

        document.querySelectorAll('.open-edit-modal').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('editId').value = btn.dataset.id;
                document.getElementById('editNama').value = btn.dataset.nama;
                document.getElementById('editPenyelenggara').value = btn.dataset.penyelenggara;
                document.getElementById('editDeskripsi').value = btn.dataset.deskripsi;
                document.getElementById('editJurusan').value = btn.dataset.jurusan;
                document.getElementById('editKuota').value = btn.dataset.kuota;
                document.getElementById('editDeadline').value = btn.dataset.deadline;
                document.getElementById('editStatus').value = btn.dataset.status || 'Aktif';

                const jenjangSel = document.getElementById('editJenjang');
                const jenjangVal = btn.dataset.jenjang || 'S1 / D3';
                if ([...jenjangSel.options].some(o => o.value === jenjangVal)) {
                    jenjangSel.value = jenjangVal;
                } else {
                    const opt = new Option(jenjangVal, jenjangVal, true, true);
                    jenjangSel.add(opt);
                }

                editModal.classList.add('show');
            });
        });

        [closeEditModal, cancelEditModal].forEach(el => {
            if (el) el.addEventListener('click', () => editModal.classList.remove('show'));
        });
        editModal.addEventListener('click', (e) => {
            if (e.target === editModal) editModal.classList.remove('show');
        });
    </script>
    <script src="../assets/js/dashboard.js?v=<?= $js_dash_v ?>"></script>
</body>
</html>
