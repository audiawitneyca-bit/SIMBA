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

$verif = function_exists('simba_get_provider_verifikasi_status')
    ? simba_get_provider_verifikasi_status($conn, $id_provider)
    : ['status' => 'terverifikasi', 'is_verified' => true, 'catatan' => null, 'verified_at' => null, 'message' => ''];
$verif_status = $verif['status'] ?? 'belum_lengkap';
$is_verified  = !empty($verif['is_verified']);

$verif_badge_cls = 'badge-pending';
$verif_badge_txt = 'Belum Lengkap';
if ($verif_status === 'terverifikasi') {
    $verif_badge_cls = 'badge-approved';
    $verif_badge_txt = 'Terverifikasi Admin SIMBA';
} elseif ($verif_status === 'menunggu_verifikasi') {
    $verif_badge_cls = 'badge-revisi';
    $verif_badge_txt = 'Menunggu ACC Admin';
} elseif ($verif_status === 'ditolak') {
    $verif_badge_cls = 'badge-rejected';
    $verif_badge_txt = 'Ditolak Admin';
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
                <?php if (!$is_verified): ?>
                    <span class="notif-badge">!</span>
                <?php endif; ?>
            </a>
            <?php if ($is_verified): ?>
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

            <!-- Status Verifikasi Instansi dari Admin SIMBA -->
            <?php if ($verif_status === 'terverifikasi'): ?>
                <div class="dash-alert alert-success" data-persist="true">
                    <i class="ri-verified-badge-fill"></i>
                    <span>
                        <strong>Instansi Terverifikasi Admin SIMBA</strong>
                        <?= !empty($verif['verified_at']) ? ' (sejak ' . date('d M Y, H:i', strtotime($verif['verified_at'])) . ' WIB)' : '' ?>.
                        Seluruh menu Paket &amp; Layanan serta Program Beasiswa telah aktif.
                    </span>
                </div>
            <?php elseif ($verif_status === 'menunggu_verifikasi'): ?>
                <div class="dash-alert alert-info" data-persist="true">
                    <i class="ri-hourglass-2-fill"></i>
                    <span><strong>Menunggu ACC Admin SIMBA:</strong> Profil &amp; dokumen legalitas Anda sudah lengkap dan sedang ditinjau Admin SIMBA. Menu Paket &amp; Program Beasiswa akan otomatis terbuka setelah disetujui.</span>
                </div>
            <?php elseif ($verif_status === 'ditolak'): ?>
                <div class="dash-alert alert-error" data-persist="true" style="align-items:flex-start;">
                    <i class="ri-close-circle-fill" style="margin-top:2px;"></i>
                    <div>
                        <strong>Verifikasi Instansi Ditolak Admin SIMBA:</strong>
                        <?= !empty($verif['catatan']) ? htmlspecialchars($verif['catatan']) : 'Data atau dokumen legalitas belum memenuhi syarat.' ?>
                        Silakan perbaiki data di bawah dan simpan ulang untuk mengajukan verifikasi kembali.
                    </div>
                </div>
            <?php else: ?>
                <div class="dash-alert alert-warning" data-persist="true">
                    <i class="ri-shield-keyhole-fill"></i>
                    <span><strong>Status: Belum Lengkap (<?= $profil_pct ?>%).</strong> Lengkapi seluruh kolom wajib &amp; unggah dokumen legalitas resmi lalu simpan agar otomatis masuk antrean verifikasi Admin SIMBA.</span>
                </div>
            <?php endif; ?>

            <!-- PANEL ATAS LEBAR PENUH: CHECKLIST KELAYAKAN ANTI-SCAM (4 KOLOM PADAT) -->
            <div class="screening-panel" style="margin-bottom: 20px;">
                <div class="screening-panel-title" style="flex-wrap:wrap; gap:10px;">
                    <h3><i class="ri-shield-check-fill"></i> Checklist Kelayakan Anti-SCAM (<?= $profil_pct ?>%)</h3>
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <span class="status-badge <?= $verif_badge_cls ?>" style="font-size:0.75rem; padding:5px 12px; white-space:nowrap;">
                            <?= htmlspecialchars($verif_badge_txt) ?>
                        </span>
                        <?php if ($is_verified): ?>
                            <a href="paket_provider.php" class="btn btn-outline-purple" style="padding:6px 14px; font-size:0.78rem;">
                                <i class="ri-vip-crown-line"></i> Pilih Paket
                            </a>
                            <a href="kelola_beasiswa_provider.php" class="btn btn-orange" style="padding:6px 14px; font-size:0.78rem;">
                                <i class="ri-arrow-right-circle-line"></i> Ajukan Program
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <ul class="anti-scam-checklist is-compact">
                    <?php foreach ($checklist as $k => $lbl):
                        $ok = trim((string) ($profil[$k] ?? '')) !== '';
                    ?>
                        <li class="<?= $ok ? 'is-ok' : 'is-missing' ?>">
                            <i class="<?= $ok ? 'ri-checkbox-circle-fill' : 'ri-checkbox-blank-circle-line' ?>"></i>
                            <span><?= htmlspecialchars($lbl) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <form action="../provider/proses_profil_provider.php" method="POST" enctype="multipart/form-data">
                <div class="screening-workspace" style="grid-template-columns: 1.05fr 0.95fr;">
                    <!-- KOLOM KIRI: BAGIAN 1 & 2 IDENTITAS & KONTAK INSTANSI -->
                    <div>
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
                        <div class="screening-panel" style="margin-bottom:0;">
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
                    </div>

                    <!-- KOLOM KANAN: BAGIAN 3 PIC & LEGALITAS + PANDUAN KURASI ANTI-SCAM -->
                    <div>
                        <!-- Bagian 3: Penanggung Jawab (PIC) & Dokumen Legalitas -->
                        <div class="screening-panel">
                            <div class="screening-panel-title">
                                <h3><i class="ri-user-star-fill"></i> 3. Penanggung Jawab (PIC) &amp; Legalitas</h3>
                            </div>

                            <div class="form-grid-2">
                                <div class="dash-form-group">
                                    <label for="namaPic">Nama Lengkap PIC *</label>
                                    <input type="text" id="namaPic" name="nama_pic" class="dash-input"
                                           value="<?= htmlspecialchars($profil['nama_pic'] ?? '') ?>" required>
                                </div>
                                <div class="dash-form-group">
                                    <label for="jabatanPic">Jabatan PIC di Instansi *</label>
                                    <input type="text" id="jabatanPic" name="jabatan_pic" class="dash-input"
                                           value="<?= htmlspecialchars($profil['jabatan_pic'] ?? '') ?>"
                                           placeholder="Contoh: Manajer Program Beasiswa" required>
                                </div>
                            </div>

                            <div class="dash-form-group">
                                <label for="noHpPic">No. HP / WhatsApp PIC (Aktif untuk Konfirmasi Admin)</label>
                                <input type="tel" id="noHpPic" name="no_hp_pic" class="dash-input"
                                       value="<?= htmlspecialchars($profil['no_hp_pic'] ?? '') ?>"
                                       placeholder="Contoh: 081234567890">
                            </div>

                            <div class="upload-dropzone" style="margin-top: 10px;">
                                <div class="upload-dropzone-head">
                                    <div class="upload-dropzone-icon"><i class="ri-file-shield-2-fill"></i></div>
                                    <div>
                                        <strong>Dokumen Legalitas Instansi (SK / NPWP / Surat Resmi) <?= !empty($profil['file_legalitas']) ? '(Opsional Ganti)' : '*' ?></strong>
                                        <span>Format PDF / JPG / PNG, maksimal 2 MB. Ditinjau khusus Admin SIMBA.</span>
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

                            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:16px; flex-wrap:wrap;">
                                <a href="dashboard_provider.php" class="btn btn-outline-purple">Batal</a>
                                <button type="submit" class="btn btn-orange">
                                    <i class="ri-save-3-line"></i> Simpan Profil &amp; Legalitas
                                </button>
                            </div>
                        </div>

                        <!-- Panduan Alur Aktivasi Instansi (Menyeimbangkan Kolom Kanan) -->
                        <div class="screening-panel" style="margin-bottom:0;">
                            <div class="screening-panel-title">
                                <h3><i class="ri-route-fill"></i> Alur Aktivasi Instansi Provider</h3>
                                <span class="audit-count-pill">3 Langkah</span>
                            </div>
                            <div style="display:flex; flex-direction:column; gap:10px; font-size:0.83rem; color:var(--text-dark);">
                                <div style="display:flex; gap:10px; align-items:flex-start; padding:10px 12px; border-radius:12px; background:#faf8fc; border:1px solid #ede5f6;">
                                    <span style="width:24px; height:24px; border-radius:50%; background:var(--purple); color:#fff; font-weight:800; font-size:0.75rem; display:grid; place-items:center; flex-shrink:0;">1</span>
                                    <div><strong>Lengkapi 11 Field &amp; Upload Legalitas</strong><br><span style="color:var(--text-muted); font-size:0.78rem;">SK Kemenkumham / NIB / NPWP Badan diverifikasi Admin SIMBA untuk mencegah beasiswa fiktif.</span></div>
                                </div>
                                <div style="display:flex; gap:10px; align-items:flex-start; padding:10px 12px; border-radius:12px; background:#faf8fc; border:1px solid #ede5f6;">
                                    <span style="width:24px; height:24px; border-radius:50%; background:var(--orange); color:#fff; font-weight:800; font-size:0.75rem; display:grid; place-items:center; flex-shrink:0;">2</span>
                                    <div><strong>Tunggu ACC Admin &amp; Pilih Paket Layanan</strong><br><span style="color:var(--text-muted); font-size:0.78rem;">Setelah di-ACC, pilih Paket Reguler (Rp 100rb) atau Paket Unggulan All-In (Rp 200rb) per batch.</span></div>
                                </div>
                                <div style="display:flex; gap:10px; align-items:flex-start; padding:10px 12px; border-radius:12px; background:#faf8fc; border:1px solid #ede5f6;">
                                    <span style="width:24px; height:24px; border-radius:50%; background:#16a34a; color:#fff; font-weight:800; font-size:0.75rem; display:grid; place-items:center; flex-shrink:0;">3</span>
                                    <div><strong>Ajukan 1 Program + Seleksi Mandiri</strong><br><span style="color:var(--text-muted); font-size:0.78rem;">Susun custom tahapan seleksi sendiri, screening berkas pelamar, dan unduh rekap awardee.</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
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
