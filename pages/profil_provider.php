<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'provider') {
    header("Location: login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

$id_provider = (int) $_SESSION['id_user'];

// Ambil email & nama user dasar
$stmt_u = mysqli_prepare($conn, "SELECT nama_lengkap, email, no_hp FROM users WHERE id_user = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_u, "i", $id_provider);
mysqli_stmt_execute($stmt_u);
$user_base = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_u)) ?: [
    'nama_lengkap' => $_SESSION['nama'] ?? '',
    'email'        => '',
    'no_hp'        => '',
];

// Ambil profil instansi dari tabel provider_profiles secara defensif
$profil = [
    'nama_instansi'      => '',
    'jenis_instansi'     => '',
    'no_legalitas'       => '',
    'website'            => '',
    'media_sosial'       => '',
    'email_resmi'        => $user_base['email'] ?? '',
    'no_telp_instansi'   => '',
    'alamat_instansi'    => '',
    'nama_pic'           => $user_base['nama_lengkap'] ?? '',
    'jabatan_pic'        => '',
    'no_hp_pic'          => $user_base['no_hp'] ?? '',
    'deskripsi_instansi' => '',
    'file_legalitas'     => '',
];

$res_tbl = @mysqli_query($conn, "SHOW TABLES LIKE 'provider_profiles'");
if ($res_tbl && mysqli_num_rows($res_tbl) > 0) {
    $stmt_p = @mysqli_prepare($conn, "SELECT * FROM provider_profiles WHERE id_user = ? LIMIT 1");
    if ($stmt_p) {
        mysqli_stmt_bind_param($stmt_p, "i", $id_provider);
        if (@mysqli_stmt_execute($stmt_p)) {
            $row_p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_p));
            if ($row_p) {
                $profil = array_merge($profil, $row_p);
            }
        }
    }
}

$checklist = [
    'nama_instansi'      => 'Nama Resmi Instansi / Yayasan / Perusahaan',
    'jenis_instansi'     => 'Jenis / Kategori Instansi',
    'no_legalitas'       => 'Nomor Legalitas (SK Kemenkumham / NIB / NPWP)',
    'website'            => 'Website Resmi Instansi',
    'email_resmi'        => 'Email Resmi Instansi',
    'no_telp_instansi'   => 'No. Telepon / Kontak Kantor Resmi',
    'alamat_instansi'    => 'Alamat Kantor Lengkap',
    'nama_pic'           => 'Nama Penanggung Jawab (PIC)',
    'jabatan_pic'        => 'Jabatan PIC',
    'deskripsi_instansi' => 'Profil & Deskripsi Instansi',
    'file_legalitas'     => 'Dokumen Legalitas Resmi (PDF/JPG/PNG)',
];
$filled_count = 0;
foreach ($checklist as $k => $lbl) {
    if (trim((string) ($profil[$k] ?? '')) !== '') {
        $filled_count++;
    }
}
$profil_pct     = (int) round(($filled_count / count($checklist)) * 100);
$profil_lengkap = ($filled_count === count($checklist));

$css_style_v = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v  = @filemtime('../assets/css/dashboard.css') ?: time();
$js_dash_v   = @filemtime('../assets/js/dashboard.js') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil &amp; Legalitas Instansi — SIMBA Provider</title>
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
            <a href="profil_provider.php" class="menu-item active" title="Profil & Legalitas Instansi">
                <i class="ri-shield-check-line"></i>
                <span class="sidebar-text">Profil &amp; Legalitas</span>
                <?php if (!$profil_lengkap): ?>
                    <span class="notif-badge">!</span>
                <?php endif; ?>
            </a>
            <a href="paket_provider.php" class="menu-item" title="Paket & Layanan Instansi">
                <i class="ri-vip-crown-line"></i>
                <span class="sidebar-text">Paket &amp; Layanan</span>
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
                    <h1>Profil &amp; Legalitas Instansi (Anti-SCAM)</h1>
                    <p>Lengkapi identitas resmi instansi penyelenggara sebagai syarat wajib sebelum mengajukan program beasiswa ke Admin SIMBA.</p>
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

            <div class="screening-workspace">
                <!-- KOLOM KIRI: FORM PROFIL & LEGALITAS INSTANSI -->
                <div>
                    <form action="../provider/proses_profil_provider.php" method="POST" enctype="multipart/form-data">
                        <!-- Bagian 1: Identitas Instansi -->
                        <div class="screening-panel">
                            <div class="screening-panel-title">
                                <h3><i class="ri-building-4-fill"></i> 1. Identitas Resmi Instansi</h3>
                                <span class="audit-count-pill">Wajib Anti-SCAM</span>
                            </div>

                            <div class="form-grid-2">
                                <div class="dash-form-group">
                                    <label for="namaInstansi">Nama Resmi Instansi / Yayasan / Perusahaan *</label>
                                    <input type="text" id="namaInstansi" name="nama_instansi" class="dash-input"
                                           value="<?= htmlspecialchars($profil['nama_instansi'] ?? '') ?>"
                                           placeholder="Contoh: Yayasan Beasiswa Nusantara Mandiri" required>
                                </div>
                                <div class="dash-form-group">
                                    <label for="jenisInstansi">Jenis / Kategori Instansi *</label>
                                    <select id="jenisInstansi" name="jenis_instansi" class="dash-select" required>
                                        <option value="">-- Pilih Jenis Instansi --</option>
                                        <?php
                                        $opsi_jenis = ['Yayasan Pendidikan', 'Perusahaan / CSR', 'Pemerintah / Kementerian', 'Perguruan Tinggi', 'Lembaga Sosial / NGO', 'Lainnya'];
                                        foreach ($opsi_jenis as $oj):
                                        ?>
                                            <option value="<?= $oj ?>" <?= (($profil['jenis_instansi'] ?? '') === $oj) ? 'selected' : '' ?>><?= $oj ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="dash-form-group">
                                <label for="noLegalitas">Nomor Legalitas Resmi (SK Kemenkumham / NIB / NPWP Badan) *</label>
                                <input type="text" id="noLegalitas" name="no_legalitas" class="dash-input"
                                       value="<?= htmlspecialchars($profil['no_legalitas'] ?? '') ?>"
                                       placeholder="Contoh: AHU-0012345.AH.01.04.Tahun 2022 atau NPWP 01.234.567.8-901.000" required>
                                <span class="file-hint">Digunakan Admin SIMBA untuk memverifikasi keabsahan instansi penyelenggara.</span>
                            </div>

                            <div class="dash-form-group" style="margin-bottom:0;">
                                <label for="deskripsiInstansi">Profil &amp; Rekam Jejak Singkat Instansi *</label>
                                <textarea id="deskripsiInstansi" name="deskripsi_instansi" rows="3" class="dash-textarea"
                                          placeholder="Jelaskan profil instansi, bidang kegiatan, dan komitmen penyaluran beasiswa..." required><?= htmlspecialchars($profil['deskripsi_instansi'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <!-- Bagian 2: Kontak, Website & Alamat -->
                        <div class="screening-panel">
                            <div class="screening-panel-title">
                                <h3><i class="ri-global-line"></i> 2. Alamat, Website &amp; Kontak Resmi</h3>
                            </div>

                            <div class="form-grid-2">
                                <div class="dash-form-group">
                                    <label for="websiteInstansi">Website Resmi Instansi *</label>
                                    <input type="url" id="websiteInstansi" name="website" class="dash-input"
                                           value="<?= htmlspecialchars($profil['website'] ?? '') ?>"
                                           placeholder="https://www.instansi-resmi.or.id" required>
                                </div>
                                <div class="dash-form-group">
                                    <label for="mediaSosial">Media Sosial Resmi (Opsional)</label>
                                    <input type="text" id="mediaSosial" name="media_sosial" class="dash-input"
                                           value="<?= htmlspecialchars($profil['media_sosial'] ?? '') ?>"
                                           placeholder="Contoh: @yayasan.nusantara (Instagram / LinkedIn)">
                                </div>
                            </div>

                            <div class="form-grid-2">
                                <div class="dash-form-group">
                                    <label for="emailResmi">Email Resmi Instansi *</label>
                                    <input type="email" id="emailResmi" name="email_resmi" class="dash-input"
                                           value="<?= htmlspecialchars($profil['email_resmi'] ?? '') ?>"
                                           placeholder="beasiswa@instansi-resmi.or.id" required>
                                </div>
                                <div class="dash-form-group">
                                    <label for="noTelpInstansi">No. Telepon Kantor / Hotline Resmi *</label>
                                    <input type="tel" id="noTelpInstansi" name="no_telp_instansi" class="dash-input"
                                           value="<?= htmlspecialchars($profil['no_telp_instansi'] ?? '') ?>"
                                           placeholder="Contoh: (021) 555-8899 / 0812-xxxx-xxxx" required>
                                </div>
                            </div>

                            <div class="dash-form-group" style="margin-bottom:0;">
                                <label for="alamatInstansi">Alamat Kantor Lengkap *</label>
                                <textarea id="alamatInstansi" name="alamat_instansi" rows="2" class="dash-textarea"
                                          placeholder="Jl. Sudirman No. 10, Kec. ..., Kota ..., Provinsi ..., Kode Pos" required><?= htmlspecialchars($profil['alamat_instansi'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <!-- Bagian 3: Penanggung Jawab (PIC) & Dokumen Legalitas -->
                        <div class="screening-panel">
                            <div class="screening-panel-title">
                                <h3><i class="ri-user-star-fill"></i> 3. Penanggung Jawab (PIC) &amp; Dokumen Legalitas</h3>
                            </div>

                            <div class="form-grid-2">
                                <div class="dash-form-group">
                                    <label for="namaPic">Nama Lengkap Penanggung Jawab (PIC) *</label>
                                    <input type="text" id="namaPic" name="nama_pic" class="dash-input"
                                           value="<?= htmlspecialchars($profil['nama_pic'] ?? '') ?>" required>
                                </div>
                                <div class="dash-form-group">
                                    <label for="jabatanPic">Jabatan PIC di Instansi *</label>
                                    <input type="text" id="jabatanPic" name="jabatan_pic" class="dash-input"
                                           value="<?= htmlspecialchars($profil['jabatan_pic'] ?? '') ?>"
                                           placeholder="Contoh: Manajer Program Beasiswa / Head of CSR" required>
                                </div>
                            </div>

                            <div class="dash-form-group">
                                <label for="noHpPic">No. HP / WhatsApp PIC (Aktif untuk Konfirmasi Admin)</label>
                                <input type="tel" id="noHpPic" name="no_hp_pic" class="dash-input"
                                       value="<?= htmlspecialchars($profil['no_hp_pic'] ?? '') ?>"
                                       placeholder="Contoh: 081234567890">
                            </div>

                            <div class="upload-dropzone" style="margin-top: 12px;">
                                <div class="upload-dropzone-head">
                                    <div class="upload-dropzone-icon"><i class="ri-file-shield-2-fill"></i></div>
                                    <div>
                                        <strong>Dokumen Legalitas Instansi (SK Pendirian / NPWP / Surat Resmi) <?= !empty($profil['file_legalitas']) ? '(Opsional Ganti)' : '*' ?></strong>
                                        <span>Format PDF / JPG / PNG, maksimal 2 MB. Ditinjau khusus oleh Admin SIMBA.</span>
                                    </div>
                                </div>

                                <?php if (!empty($profil['file_legalitas'])): ?>
                                    <div style="font-size:0.82rem;">
                                        Dokumen tersimpan:
                                        <a href="../<?= htmlspecialchars($profil['file_legalitas']) ?>" target="_blank" class="doc-link">
                                            <i class="ri-external-link-line"></i> <?= htmlspecialchars(basename($profil['file_legalitas'])) ?>
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <input type="file" name="file_legalitas" accept=".pdf,.jpg,.jpeg,.png" <?= empty($profil['file_legalitas']) ? 'required' : '' ?>>
                            </div>

                            <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:20px; flex-wrap:wrap;">
                                <a href="dashboard_provider.php" class="btn btn-outline-purple">Batal</a>
                                <button type="submit" class="btn btn-orange btn-lg">
                                    <i class="ri-save-3-line"></i> Simpan Profil &amp; Legalitas Instansi
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- KOLOM KANAN: CHECKLIST ANTI-SCAM -->
                <div class="screening-sticky-col">
                    <div class="screening-panel">
                        <div class="screening-panel-title">
                            <h3><i class="ri-shield-check-fill"></i> Checklist Kelayakan Anti-SCAM</h3>
                            <span class="status-badge <?= $profil_lengkap ? 'badge-approved' : 'badge-pending' ?>" style="font-size:0.75rem; padding:4px 10px;">
                                <?= $profil_pct ?>%
                            </span>
                        </div>

                        <p style="font-size:0.84rem; color:var(--text-muted); margin-bottom:14px;">
                            Seluruh item di bawah wajib terisi agar formulir pengajuan program beasiswa terbuka dan siap di-review oleh Admin SIMBA.
                        </p>

                        <ul class="anti-scam-checklist">
                            <?php foreach ($checklist as $k => $lbl):
                                $ok = trim((string) ($profil[$k] ?? '')) !== '';
                            ?>
                                <li class="<?= $ok ? 'is-ok' : 'is-missing' ?>">
                                    <i class="<?= $ok ? 'ri-checkbox-circle-fill' : 'ri-checkbox-blank-circle-line' ?>"></i>
                                    <span><?= htmlspecialchars($lbl) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <?php if ($profil_lengkap): ?>
                            <a href="kelola_beasiswa_provider.php" class="btn btn-orange w-100" style="margin-top:16px;">
                                <i class="ri-arrow-right-circle-line"></i> Lanjut Ajukan Program Beasiswa
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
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
