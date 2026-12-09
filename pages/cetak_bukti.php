<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'pendaftar') {
    header("Location: login.php");
    exit;
}

$id_user        = (int) $_SESSION['id_user'];
$id_pendaftaran = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$data           = simba_get_bukti_lolos_data($conn, $id_pendaftaran, $id_user);

$css_style_v = @filemtime('../assets/css/style.css') ?: time();
$css_dash_v  = @filemtime('../assets/css/dashboard.css') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Lolos Seleksi — SIMBA</title>
    <link rel="icon" type="image/png" href="../assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= $css_style_v ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= $css_dash_v ?>">
</head>
<body class="print-page-body">

    <div class="print-toolbar no-print">
        <a href="dashboard_pendaftar.php#status-pendaftaran" class="btn btn-outline-purple">
            <i class="ri-arrow-left-line"></i> Kembali ke Dashboard
        </a>
        <?php if ($data): ?>
            <button type="button" onclick="window.print()" class="btn btn-orange">
                <i class="ri-printer-fill"></i> Cetak / Simpan PDF
            </button>
        <?php endif; ?>
    </div>

    <main class="print-wrapper">
        <?php if (!$data): ?>
            <div class="print-sheet" style="text-align:center; padding:48px 32px;">
                <i class="ri-shield-keyhole-line" style="font-size:3rem; color:#dc2626; display:block; margin-bottom:12px;"></i>
                <h2 style="color:var(--purple-dark); margin-bottom:8px;">Bukti Lolos Tidak Tersedia</h2>
                <p style="color:var(--text-muted); max-width:520px; margin:0 auto 22px;">
                    Halaman ini hanya dapat diakses oleh pemilik pendaftaran apabila status seleksi sudah dinyatakan <strong>Diterima</strong> oleh Admin SIMBA.
                </p>
                <a href="dashboard_pendaftar.php" class="btn btn-orange">
                    <i class="ri-home-4-line"></i> Kembali ke Dashboard Pendaftar
                </a>
            </div>
        <?php else:
            $no_reg      = simba_format_no_registrasi((int)$data['id_pendaftaran'], $data['tanggal_daftar'] ?? null);
            $universitas = trim((string)($data['universitas'] ?: ($data['profil_universitas'] ?? '')));
            $semester    = $data['semester'] ?: ($data['profil_semester'] ?? '');
            $no_hp       = trim((string)($data['no_hp'] ?: ($data['profil_no_hp'] ?? '')));
            $tgl_daftar  = !empty($data['tanggal_daftar']) ? date('d F Y', strtotime($data['tanggal_daftar'])) : '-';
            $tgl_verif   = !empty($data['updated_at']) ? date('d F Y', strtotime($data['updated_at'])) : $tgl_daftar;
            $tgl_cetak   = date('d F Y, H:i') . ' WIB';
            $catatan     = trim((string)($data['catatan_admin'] ?? ''));
            if ($catatan === '') {
                $catatan = 'Selamat! Berkas administrasi Anda telah diverifikasi dan dinyatakan lolos oleh Tim SIMBA. Harap membawa Bukti Lolos Seleksi ini untuk proses daftar ulang dan pencairan dana di ' . ($data['penyelenggara'] ?? 'Instansi Penyelenggara') . '.';
            }
        ?>
            <article class="print-sheet">
                <!-- Kop Resmi SIMBA -->
                <header class="print-letterhead">
                    <div class="print-brand">
                        <img src="../assets/img/logo.png" alt="Logo SIMBA">
                        <div>
                            <span class="print-eyebrow">PENYALUR &amp; PENGELOLA BEASISWA TERPUSAT</span>
                            <h1>SIMBA — Sistem Informasi Manajemen Beasiswa</h1>
                            <p>Surat Keterangan Resmi Bukti Lolos Verifikasi &amp; Seleksi Administrasi</p>
                        </div>
                    </div>
                    <div class="print-doc-meta">
                        <span class="print-reg-label">Nomor Registrasi</span>
                        <strong class="print-reg-code"><?= htmlspecialchars($no_reg) ?></strong>
                        <span class="print-status-stamp">
                            <i class="ri-checkbox-circle-fill"></i> LOLOS VERIFIKASI ADMINISTRASI
                        </span>
                    </div>
                </header>

                <!-- Ringkasan Program Beasiswa -->
                <section class="print-highlight-box">
                    <div>
                        <span class="print-box-label">Program Beasiswa yang Diterima</span>
                        <h2><?= htmlspecialchars($data['nama_beasiswa']) ?></h2>
                    </div>
                    <div style="text-align:right;">
                        <span class="print-box-label">Instansi Penyelenggara / Mitra</span>
                        <strong style="font-size:1.05rem; color:var(--purple-dark);">
                            <?= htmlspecialchars($data['penyelenggara'] ?? 'SIMBA Foundation') ?>
                        </strong>
                    </div>
                </section>

                <!-- Data Penerima -->
                <section class="print-section">
                    <h3><i class="ri-user-3-fill"></i> Data Penerima Beasiswa</h3>
                    <table class="print-detail-table">
                        <tbody>
                            <tr>
                                <th>Nama Lengkap</th>
                                <td><strong><?= htmlspecialchars($data['nama_lengkap']) ?></strong></td>
                                <th>NIM</th>
                                <td><?= htmlspecialchars($data['nim'] ?: '-') ?></td>
                            </tr>
                            <tr>
                                <th>Asal Universitas</th>
                                <td><?= htmlspecialchars($universitas !== '' ? $universitas : '-') ?></td>
                                <th>Jenjang &amp; Jurusan</th>
                                <td><?= htmlspecialchars(trim(($data['jenjang'] ?? '') . ' — ' . ($data['jurusan'] ?? ''), ' —') ?: '-') ?></td>
                            </tr>
                            <tr>
                                <th>IPK Terverifikasi</th>
                                <td><strong><?= isset($data['ipk']) && $data['ipk'] !== null ? number_format((float)$data['ipk'], 2) : '-' ?></strong></td>
                                <th>Semester</th>
                                <td><?= ($semester !== '' && $semester !== null) ? 'Semester ' . htmlspecialchars((string)$semester) : '-' ?></td>
                            </tr>
                            <tr>
                                <th>Email Terdaftar</th>
                                <td><?= htmlspecialchars($data['email'] ?? '-') ?></td>
                                <th>No. HP / WhatsApp</th>
                                <td><?= htmlspecialchars($no_hp !== '' ? $no_hp : '-') ?></td>
                            </tr>
                            <tr>
                                <th>Tanggal Pendaftaran</th>
                                <td><?= htmlspecialchars($tgl_daftar) ?></td>
                                <th>Tanggal Ditetapkan</th>
                                <td><?= htmlspecialchars($tgl_verif) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <!-- Catatan & Instruksi Lanjutan -->
                <section class="print-section">
                    <h3><i class="ri-feedback-fill"></i> Catatan &amp; Instruksi Lanjutan dari Admin SIMBA</h3>
                    <div class="print-note-box">
                        <?= nl2br(htmlspecialchars($catatan)) ?>
                    </div>
                </section>

                <!-- Footer Tanda Tangan / Handover -->
                <footer class="print-footer-sign">
                    <div class="print-handover-note">
                        <strong>Catatan Penyerahan (Handover):</strong>
                        <p>
                            Dokumen ini diterbitkan secara elektronik oleh sistem SIMBA sebagai bukti sah kelulusan seleksi administrasi.
                            Harap dibawa saat menghubungi <strong><?= htmlspecialchars($data['penyelenggara'] ?? 'Instansi Penyelenggara') ?></strong> untuk tahap daftar ulang/pencairan.
                        </p>
                        <span class="print-timestamp">Dicetak pada: <?= htmlspecialchars($tgl_cetak) ?></span>
                    </div>

                    <div class="print-sign-box">
                        <span>Disahkan oleh,</span>
                        <strong>Tim Admin Verifikator SIMBA</strong>
                        <div class="print-stamp-seal">TERVERIFIKASI SISTEM</div>
                        <small>No. Reg: <?= htmlspecialchars($no_reg) ?></small>
                    </div>
                </footer>
            </article>
        <?php endif; ?>
    </main>

</body>
</html>
