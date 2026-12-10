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

// Guard Anti-Akses URL Langsung sebelum instansi di-ACC Admin SIMBA
$verif = function_exists('simba_get_provider_verifikasi_status')
    ? simba_get_provider_verifikasi_status($conn, $id_provider)
    : ['status' => 'terverifikasi', 'is_verified' => true, 'catatan' => null, 'message' => ''];
if (empty($verif['is_verified'])) {
    header("Location: dashboard_provider.php?error=" . urlencode($verif['message']));
    exit;
}

// Cek kelengkapan profil anti-SCAM secara defensif
$profil = [];
$has_provider_table = false;
$res_tbl = @mysqli_query($conn, "SHOW TABLES LIKE 'provider_profiles'");
if ($res_tbl && mysqli_num_rows($res_tbl) > 0) {
    $has_provider_table = true;
    $stmt_p = @mysqli_prepare($conn, "SELECT * FROM provider_profiles WHERE id_user = ? LIMIT 1");
    if ($stmt_p) {
        mysqli_stmt_bind_param($stmt_p, "i", $id_provider);
        if (@mysqli_stmt_execute($stmt_p)) {
            $profil = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_p)) ?: [];
        }
    }
}

$required_keys = [
    'nama_instansi', 'jenis_instansi', 'no_legalitas', 'website',
    'email_resmi', 'no_telp_instansi', 'alamat_instansi',
    'nama_pic', 'jabatan_pic', 'deskripsi_instansi', 'file_legalitas'
];
$profil_lengkap = $has_provider_table && count($profil) > 0;
if ($profil_lengkap) {
    foreach ($required_keys as $rk) {
        if (trim((string) ($profil[$rk] ?? '')) === '') {
            $profil_lengkap = false;
            break;
        }
    }
}

// Cek kolom beasiswa & tabel beasiswa_tahap secara defensif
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

// Ambil daftar program milik provider ini
$list_program = [];
$tahap_by_beasiswa = [];
if ($has_id_provider) {
    $stmt_b = @mysqli_prepare($conn, "
        SELECT b.*, COUNT(p.id_pendaftaran) AS total_pelamar
        FROM beasiswa b
        LEFT JOIN pendaftaran p ON b.id_beasiswa = p.id_beasiswa
        WHERE b.id_provider = ?
        GROUP BY b.id_beasiswa
        ORDER BY b.id_beasiswa DESC
    ");
    if ($stmt_b) {
        mysqli_stmt_bind_param($stmt_b, "i", $id_provider);
        if (@mysqli_stmt_execute($stmt_b)) {
            $res_b = mysqli_stmt_get_result($stmt_b);
            while ($res_b && ($r = mysqli_fetch_assoc($res_b))) {
                $list_program[] = $r;
                if ($has_tahap_table) {
                    $bid = (int) $r['id_beasiswa'];
                    $q_t = @mysqli_prepare($conn, "SELECT * FROM beasiswa_tahap WHERE id_beasiswa = ? ORDER BY urutan ASC, id_tahap ASC");
                    if ($q_t) {
                        mysqli_stmt_bind_param($q_t, "i", $bid);
                        if (@mysqli_stmt_execute($q_t)) {
                            $rt = mysqli_stmt_get_result($q_t);
                            while ($rt && ($tr = mysqli_fetch_assoc($rt))) {
                                $tahap_by_beasiswa[$bid][] = $tr;
                            }
                        }
                    }
                }
            }
        }
    }
}

$css_style_v = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v  = @filemtime('../assets/css/dashboard.css') ?: time();
$js_dash_v   = @filemtime('../assets/js/dashboard.js') ?: time();

// Aturan bisnis SIMBA: 1 Instansi = 1 Program Beasiswa aktif/menunggu review
$active_beasiswa_count = function_exists('simba_count_provider_active_beasiswa')
    ? (int) simba_count_provider_active_beasiswa($conn, $id_provider)
    : 0;
$quota_program_penuh = ($active_beasiswa_count >= 1);
$paket_status        = function_exists('simba_get_provider_paket_status')
    ? simba_get_provider_paket_status($conn, $id_provider)
    : ['paket_aktif' => 'belum_aktif'];
$paket_aktif         = $paket_status['paket_aktif'] ?? 'belum_aktif';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan &amp; Kelola Program Beasiswa — SIMBA Provider</title>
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
                <?php if (!$profil_lengkap): ?>
                    <span class="notif-badge">!</span>
                <?php endif; ?>
            </a>
            <?php if (!empty($verif['is_verified'])): ?>
                <a href="paket_provider.php" class="menu-item" title="Paket & Layanan Instansi">
                    <i class="ri-vip-crown-line"></i>
                    <span class="sidebar-text">Paket &amp; Layanan</span>
                </a>
                <a href="kelola_beasiswa_provider.php" class="menu-item active" title="Ajukan & Kelola Beasiswa">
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
                    <h1>Ajukan &amp; Custom Program Beasiswa</h1>
                    <p>Susun program beasiswa beserta rangkaian tahapan seleksi custom, lalu kirim ke Admin SIMBA untuk ditinjau sebelum tayang.</p>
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

            <!-- Peringatan Anti-SCAM jika Profil Instansi Belum Lengkap -->
            <?php if (!$profil_lengkap): ?>
                <div class="dash-alert alert-warning" data-persist="true" style="align-items:flex-start;">
                    <i class="ri-shield-keyhole-fill" style="margin-top:2px;"></i>
                    <div>
                        <strong>Pengajuan Program Terkunci (Verifikasi Anti-SCAM):</strong>
                        Anda wajib melengkapi seluruh identitas resmi instansi &amp; mengunggah dokumen legalitas terlebih dahulu di halaman
                        <a href="profil_provider.php" style="font-weight:800; text-decoration:underline;">Profil &amp; Legalitas Instansi &rarr;</a>
                        sebelum dapat mengirimkan program beasiswa untuk di-review Admin SIMBA.
                    </div>
                </div>
            <?php endif; ?>

            <!-- Info Aturan 1 Instansi = 1 Program Beasiswa -->
            <?php if ($quota_program_penuh): ?>
                <div class="dash-alert alert-warning" data-persist="true" style="align-items:flex-start;">
                    <i class="ri-information-fill" style="margin-top:2px;"></i>
                    <div>
                        <strong>Kuota 1 Program Beasiswa per Instansi Sudah Terpakai (<?= $active_beasiswa_count ?> / 1):</strong>
                        Setiap instansi hanya dapat memiliki <strong>1 program beasiswa</strong> aktif atau sedang menunggu review Admin dalam satu batch.
                        Jika ingin mengajukan program baru, silakan hapus program lama pada tabel di bawah terlebih dahulu (atau tunggu hasil review jika ditolak).
                        Ingin menaikkan eksposur program Anda di beranda? <a href="paket_provider.php" style="font-weight:800; text-decoration:underline;">Cek Paket &amp; Slot Unggulan &rarr;</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="dash-alert alert-info" data-persist="true" style="align-items:flex-start;">
                    <i class="ri-award-fill" style="margin-top:2px;"></i>
                    <div>
                        <strong>Ketentuan 1 Instansi = 1 Program Beasiswa:</strong>
                        Instansi Anda memiliki kuota <strong>1 program beasiswa per batch</strong> (saat ini terpakai: <strong>0 / 1</strong>).
                        Status paket layanan Anda: <strong><?= $paket_aktif === 'unggulan' ? 'Paket Unggulan Batch (All-In)' : ($paket_aktif === 'reguler' ? 'Paket Reguler Batch' : 'Belum Aktif') ?></strong>
                        &mdash; <a href="paket_provider.php" style="font-weight:800; text-decoration:underline;">Kelola Paket &amp; Layanan &rarr;</a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- ================= FORM AJUKAN PROGRAM BEASISWA + CUSTOM TAHAPAN ================= -->
            <section class="dash-section">
                <div class="beasiswa-card" style="width: 100%;">
                    <div class="section-bar" style="margin-bottom: 18px;">
                        <div>
                            <h2><i class="ri-add-circle-fill"></i> Buat &amp; Ajukan Program Beasiswa Baru</h2>
                            <p>Program yang dikirim akan berstatus <strong>Menunggu Review Admin SIMBA</strong> bersama profil legalitas instansi Anda.</p>
                        </div>
                        <span class="audit-count-pill"><i class="ri-building-2-line"></i> <?= htmlspecialchars($profil['nama_instansi'] ?? ($_SESSION['nama'] ?? 'Instansi Provider')) ?></span>
                    </div>

                    <form action="../provider/proses_beasiswa_provider.php" method="POST" id="providerProgramForm">
                        <div class="form-grid-2">
                            <div class="dash-form-group">
                                <label for="progNama">Nama Program Beasiswa *</label>
                                <input type="text" id="progNama" name="nama_beasiswa" class="dash-input"
                                       placeholder="Contoh: Beasiswa Inovasi Muda Nusantara 2026" required>
                            </div>
                            <div class="dash-form-group">
                                <label for="progBenefit">Benefit / Cakupan Dana *</label>
                                <input type="text" id="progBenefit" name="benefit" class="dash-input"
                                       placeholder="Contoh: UKT 100% + Uang Saku Rp1.500.000/bulan + Mentoring" required>
                            </div>
                        </div>

                        <div class="dash-form-group">
                            <label for="progDeskripsi">Deskripsi Program Beasiswa *</label>
                            <textarea id="progDeskripsi" name="deskripsi" rows="3" class="dash-textarea"
                                      placeholder="Jelaskan tujuan program, kriteria utama penerima, serta informasi penting bagi calon pelamar..." required></textarea>
                        </div>

                        <div class="dash-form-group">
                            <label for="progPersyaratan">Persyaratan Khusus / Dokumen Tambahan (Opsional)</label>
                            <textarea id="progPersyaratan" name="persyaratan" rows="2" class="dash-textarea"
                                      placeholder="Contoh: Minimal IPK 3.25, aktif organisasi, melampirkan sertifikat prestasi atau CV pada kolom Dokumen Pendukung."></textarea>
                        </div>

                        <div class="form-grid-2">
                            <div class="dash-form-group">
                                <label for="progJenjang">Jenjang Sasaran *</label>
                                <select id="progJenjang" name="jenjang" class="dash-select" required>
                                    <option value="S1 / D3">S1 / D3</option>
                                    <option value="S1">S1</option>
                                    <option value="D3">D3</option>
                                    <option value="D4 / S1">D4 / S1</option>
                                    <option value="S2">S2</option>
                                    <option value="Semua Jenjang">Semua Jenjang</option>
                                </select>
                            </div>
                            <div class="dash-form-group">
                                <label for="progJurusan">Target Jurusan / Program Studi *</label>
                                <input type="text" id="progJurusan" name="jurusan" class="dash-input"
                                       placeholder="Contoh: Semua Jurusan / Teknik Informatika & Sistem Informasi" value="Semua Jurusan" required>
                            </div>
                        </div>

                        <div class="form-grid-2" style="margin-bottom: 18px;">
                            <div class="dash-form-group">
                                <label for="progKuota">Kuota Penerima (Orang) *</label>
                                <input type="number" id="progKuota" name="kuota" min="1" class="dash-input" placeholder="Contoh: 30" required>
                            </div>
                            <div class="dash-form-group">
                                <label for="progDeadline">Batas Akhir Pendaftaran (Deadline) *</label>
                                <input type="date" id="progDeadline" name="deadline" class="dash-input" required>
                            </div>
                        </div>

                        <!-- ================= BUILDER CUSTOM TAHAPAN PROGRAM ================= -->
                        <div class="custom-stage-builder">
                            <div class="stage-builder-head">
                                <div>
                                    <h3><i class="ri-flow-chart"></i> Custom Rangkaian Tahapan Seleksi Program</h3>
                                    <p>Atur sendiri alur tahapan seleksi beasiswamu (misal: Administrasi, Tes Tulis, Wawancara, Pengumuman). Mahasiswa akan melihat rangkaian ini saat memilih programmu.</p>
                                </div>
                                <button type="button" class="btn btn-outline-purple" id="addStageBtn" style="padding:8px 16px; font-size:0.84rem;">
                                    <i class="ri-add-line"></i> Tambah Tahap
                                </button>
                            </div>

                            <!-- Live Visual Preview Tahapan untuk Mahasiswa -->
                            <div class="stage-preview-strip" id="stagePreviewStrip" aria-label="Pratinjau Tahapan Mahasiswa"></div>

                            <!-- Daftar Input Tahapan Dinamis -->
                            <div class="stage-builder-list" id="stageBuilderList">
                                <div class="stage-row-card" data-stage-row>
                                    <div class="stage-row-badge">1</div>
                                    <div class="stage-row-fields">
                                        <input type="text" name="tahap_nama[]" class="dash-input stage-name-input"
                                               value="Pendaftaran & Seleksi Administrasi" placeholder="Nama tahap (misal: Seleksi Berkas)" required>
                                        <input type="text" name="tahap_jadwal[]" class="dash-input"
                                               placeholder="Estimasi jadwal (opsional, misal: 1–15 Jan 2027)">
                                        <input type="text" name="tahap_deskripsi[]" class="dash-input stage-desc-input"
                                               value="Pemeriksaan kelengkapan berkas KTM, Transkrip Nilai, dan profil akademik."
                                               placeholder="Deskripsi singkat tahap untuk mahasiswa">
                                    </div>
                                    <div class="stage-row-actions">
                                        <button type="button" class="stage-icon-btn move-up" title="Geser ke atas"><i class="ri-arrow-up-s-line"></i></button>
                                        <button type="button" class="stage-icon-btn move-down" title="Geser ke bawah"><i class="ri-arrow-down-s-line"></i></button>
                                        <button type="button" class="stage-icon-btn remove-stage" title="Hapus tahap"><i class="ri-delete-bin-line"></i></button>
                                    </div>
                                </div>

                                <div class="stage-row-card" data-stage-row>
                                    <div class="stage-row-badge">2</div>
                                    <div class="stage-row-fields">
                                        <input type="text" name="tahap_nama[]" class="dash-input stage-name-input"
                                               value="Tes Potensi / Substansi" placeholder="Nama tahap" required>
                                        <input type="text" name="tahap_jadwal[]" class="dash-input"
                                               placeholder="Estimasi jadwal (opsional, misal: 20 Jan 2027)">
                                        <input type="text" name="tahap_deskripsi[]" class="dash-input stage-desc-input"
                                               value="Evaluasi esai motivasi, kompetensi bidang, atau tes daring."
                                               placeholder="Deskripsi singkat tahap untuk mahasiswa">
                                    </div>
                                    <div class="stage-row-actions">
                                        <button type="button" class="stage-icon-btn move-up" title="Geser ke atas"><i class="ri-arrow-up-s-line"></i></button>
                                        <button type="button" class="stage-icon-btn move-down" title="Geser ke bawah"><i class="ri-arrow-down-s-line"></i></button>
                                        <button type="button" class="stage-icon-btn remove-stage" title="Hapus tahap"><i class="ri-delete-bin-line"></i></button>
                                    </div>
                                </div>

                                <div class="stage-row-card" data-stage-row>
                                    <div class="stage-row-badge">3</div>
                                    <div class="stage-row-fields">
                                        <input type="text" name="tahap_nama[]" class="dash-input stage-name-input"
                                               value="Wawancara Panel Provider" placeholder="Nama tahap" required>
                                        <input type="text" name="tahap_jadwal[]" class="dash-input"
                                               placeholder="Estimasi jadwal (opsional, misal: 1–5 Feb 2027)">
                                        <input type="text" name="tahap_deskripsi[]" class="dash-input stage-desc-input"
                                               value="Wawancara langsung bersama tim panitia seleksi instansi penyelenggara."
                                               placeholder="Deskripsi singkat tahap untuk mahasiswa">
                                    </div>
                                    <div class="stage-row-actions">
                                        <button type="button" class="stage-icon-btn move-up" title="Geser ke atas"><i class="ri-arrow-up-s-line"></i></button>
                                        <button type="button" class="stage-icon-btn move-down" title="Geser ke bawah"><i class="ri-arrow-down-s-line"></i></button>
                                        <button type="button" class="stage-icon-btn remove-stage" title="Hapus tahap"><i class="ri-delete-bin-line"></i></button>
                                    </div>
                                </div>

                                <div class="stage-row-card" data-stage-row>
                                    <div class="stage-row-badge">4</div>
                                    <div class="stage-row-fields">
                                        <input type="text" name="tahap_nama[]" class="dash-input stage-name-input"
                                               value="Pengumuman Penerima" placeholder="Nama tahap" required>
                                        <input type="text" name="tahap_jadwal[]" class="dash-input"
                                               placeholder="Estimasi jadwal (opsional, misal: 12 Feb 2027)">
                                        <input type="text" name="tahap_deskripsi[]" class="dash-input stage-desc-input"
                                               value="Penetapan resmi penerima beasiswa oleh instansi penyelenggara."
                                               placeholder="Deskripsi singkat tahap untuk mahasiswa">
                                    </div>
                                    <div class="stage-row-actions">
                                        <button type="button" class="stage-icon-btn move-up" title="Geser ke atas"><i class="ri-arrow-up-s-line"></i></button>
                                        <button type="button" class="stage-icon-btn move-down" title="Geser ke bawah"><i class="ri-arrow-down-s-line"></i></button>
                                        <button type="button" class="stage-icon-btn remove-stage" title="Hapus tahap"><i class="ri-delete-bin-line"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-top:22px;">
                            <span style="font-size:0.82rem; color:var(--text-muted);">
                                <i class="ri-information-line" style="color:var(--orange);"></i>
                                Program akan tayang di halaman utama SIMBA segera setelah disetujui oleh Admin SIMBA.
                            </span>

                            <?php if ($quota_program_penuh): ?>
                                <button type="button" class="btn btn-quota-full btn-lg" disabled title="Kuota 1 instansi = 1 program beasiswa sudah terpakai">
                                    <i class="ri-forbid-line"></i> Kuota 1 Program Instansi Terpakai
                                </button>
                            <?php elseif ($profil_lengkap): ?>
                                <button type="submit" name="ajukan" class="btn btn-orange btn-lg">
                                    <i class="ri-send-plane-fill"></i> Ajukan Program ke Admin SIMBA
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn btn-quota-full btn-lg" disabled title="Lengkapi profil & legalitas instansi terlebih dahulu">
                                    <i class="ri-lock-2-fill"></i> Lengkapi Profil Instansi Dulu
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </section>

            <!-- ================= DAFTAR PROGRAM BEASISWA MILIK PROVIDER ================= -->
            <section class="dash-section">
                <div class="section-bar">
                    <div>
                        <h2><i class="ri-list-check-2"></i> Daftar Program Beasiswa Saya</h2>
                        <p>Pantau hasil review Admin SIMBA, rangkaian tahapan, serta jumlah pelamar pada setiap program Anda.</p>
                    </div>
                </div>

                <div class="table-card">
                    <?php if (count($list_program) > 0): ?>
                        <div class="table-responsive">
                            <table class="modern-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Program Beasiswa &amp; Tahapan</th>
                                        <th>Kuota &amp; Deadline</th>
                                        <th>Status Review Admin</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach ($list_program as $row):
                                        $bid     = (int) $row['id_beasiswa'];
                                        $sr      = strtolower(trim((string) ($row['status_review'] ?? 'disetujui')));
                                        $b_kuota = (int) ($row['kuota'] ?? 0);
                                        $sisa_k  = ($b_kuota > 0 && function_exists('simba_get_sisa_kuota')) ? (int) simba_get_sisa_kuota($conn, $bid) : $b_kuota;
                                        $stages  = $tahap_by_beasiswa[$bid] ?? [];

                                        $sr_cls   = 'badge-pending';
                                        $sr_icon  = 'ri-time-line';
                                        $sr_label = 'Menunggu Review Admin';
                                        if ($sr === 'disetujui') {
                                            $sr_cls   = 'badge-approved';
                                            $sr_icon  = 'ri-checkbox-circle-line';
                                            $sr_label = 'Disetujui & Tayang';
                                        } elseif ($sr === 'ditolak') {
                                            $sr_cls   = 'badge-rejected';
                                            $sr_icon  = 'ri-close-circle-line';
                                            $sr_label = 'Ditolak Admin';
                                        }
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td style="max-width:340px;">
                                            <strong><?= htmlspecialchars($row['nama_beasiswa']) ?></strong>
                                            <div style="font-size:0.78rem; color:var(--text-muted); margin-top:3px;">
                                                <?= htmlspecialchars($row['jenjang'] ?? 'S1 / D3') ?> &bull; <?= htmlspecialchars($row['jurusan'] ?? 'Semua Jurusan') ?>
                                            </div>
                                            <?php if (count($stages) > 0): ?>
                                                <div class="custom-stage-chips">
                                                    <?php foreach ($stages as $st_idx => $st_item): ?>
                                                        <span class="mini-stage-chip"><?= ($st_idx + 1) ?>. <?= htmlspecialchars($st_item['nama_tahap']) ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="kuota-pill <?= $sisa_k <= 0 ? 'kuota-full' : '' ?>">
                                                Sisa <?= $sisa_k ?> / <?= $b_kuota ?> Kuota
                                            </span>
                                            <div style="font-size:0.78rem; color:var(--text-muted); margin-top:5px;">
                                                <?= (int) $row['total_pelamar'] ?> pelamar &bull; Deadline: <?= !empty($row['deadline']) ? date('d M Y', strtotime($row['deadline'])) : '-' ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-badge <?= $sr_cls ?>">
                                                <i class="<?= $sr_icon ?>"></i> <?= $sr_label ?>
                                            </span>
                                            <?php if (!empty($row['catatan_review'])): ?>
                                                <div class="catatan-box">
                                                    <strong>Catatan Admin:</strong> <?= htmlspecialchars($row['catatan_review']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div style="display:flex; flex-direction:column; gap:6px; align-items:flex-start;">
                                                <?php if ($sr === 'disetujui'): ?>
                                                    <a href="seleksi_pendaftar_provider.php?id_beasiswa=<?= $bid ?>" class="btn btn-orange" style="padding:6px 14px; font-size:0.79rem;">
                                                        <i class="ri-user-search-line"></i> Seleksi Pelamar
                                                    </a>
                                                <?php endif; ?>
                                                <a href="../provider/proses_beasiswa_provider.php?hapus=<?= $bid ?>"
                                                   onclick="return confirm('Yakin ingin menghapus pengajuan program beasiswa ini?')"
                                                   class="status-badge badge-rejected" style="text-decoration:none;">
                                                    <i class="ri-delete-bin-6-line"></i> Hapus
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="ri-award-line"></i>
                            <h4>Belum Ada Program Beasiswa</h4>
                            <p>Gunakan formulir di atas untuk menyusun dan mengajukan program beasiswa pertamamu ke Admin SIMBA.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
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

        // Interactive Custom Tahapan Builder + Live Student Preview
        const builderList  = document.getElementById('stageBuilderList');
        const previewStrip = document.getElementById('stagePreviewStrip');
        const addStageBtn  = document.getElementById('addStageBtn');

        function syncStageBuilder() {
            const rows = builderList.querySelectorAll('[data-stage-row]');
            let previewHtml = '';

            rows.forEach((row, index) => {
                const badge = row.querySelector('.stage-row-badge');
                if (badge) badge.textContent = index + 1;

                const nameInput = row.querySelector('.stage-name-input');
                const labelText = (nameInput && nameInput.value.trim()) ? nameInput.value.trim() : ('Tahap ' + (index + 1));
                const safeLabel = labelText.replace(/</g, '&lt;').replace(/>/g, '&gt;');

                previewHtml += '<div class="stage-preview-pill"><span>' + (index + 1) + '</span>' + safeLabel + '</div>';
                if (index < rows.length - 1) {
                    previewHtml += '<i class="ri-arrow-right-s-line stage-preview-arrow"></i>';
                }

                const removeBtn = row.querySelector('.remove-stage');
                if (removeBtn) {
                    removeBtn.disabled = rows.length <= 2;
                    removeBtn.style.opacity = rows.length <= 2 ? '0.35' : '1';
                }
            });

            if (previewStrip) {
                previewStrip.innerHTML = previewHtml;
            }
        }

        function createStageRow() {
            const div = document.createElement('div');
            div.className = 'stage-row-card';
            div.setAttribute('data-stage-row', '');
            div.innerHTML =
                '<div class="stage-row-badge">1</div>' +
                '<div class="stage-row-fields">' +
                    '<input type="text" name="tahap_nama[]" class="dash-input stage-name-input" placeholder="Nama tahap baru (misal: Focus Group Discussion)" required>' +
                    '<input type="text" name="tahap_jadwal[]" class="dash-input" placeholder="Estimasi jadwal (opsional)">' +
                    '<input type="text" name="tahap_deskripsi[]" class="dash-input stage-desc-input" placeholder="Deskripsi singkat tahap untuk mahasiswa">' +
                '</div>' +
                '<div class="stage-row-actions">' +
                    '<button type="button" class="stage-icon-btn move-up" title="Geser ke atas"><i class="ri-arrow-up-s-line"></i></button>' +
                    '<button type="button" class="stage-icon-btn move-down" title="Geser ke bawah"><i class="ri-arrow-down-s-line"></i></button>' +
                    '<button type="button" class="stage-icon-btn remove-stage" title="Hapus tahap"><i class="ri-delete-bin-line"></i></button>' +
                '</div>';
            return div;
        }

        if (addStageBtn && builderList) {
            addStageBtn.addEventListener('click', () => {
                const newRow = createStageRow();
                builderList.appendChild(newRow);
                syncStageBuilder();
                const input = newRow.querySelector('.stage-name-input');
                if (input) input.focus();
            });

            builderList.addEventListener('input', (e) => {
                if (e.target.classList.contains('stage-name-input')) {
                    syncStageBuilder();
                }
            });

            builderList.addEventListener('click', (e) => {
                const btn = e.target.closest('button');
                if (!btn) return;
                const row = btn.closest('[data-stage-row]');
                if (!row) return;

                if (btn.classList.contains('remove-stage')) {
                    if (builderList.querySelectorAll('[data-stage-row]').length > 2) {
                        row.remove();
                        syncStageBuilder();
                    }
                } else if (btn.classList.contains('move-up') && row.previousElementSibling) {
                    builderList.insertBefore(row, row.previousElementSibling);
                    syncStageBuilder();
                } else if (btn.classList.contains('move-down') && row.nextElementSibling) {
                    builderList.insertBefore(row.nextElementSibling, row);
                    syncStageBuilder();
                }
            });

            syncStageBuilder();
        }
    </script>
    <script src="../assets/js/dashboard.js?v=<?= $js_dash_v ?>"></script>
</body>
</html>
