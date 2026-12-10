<?php
session_start();

// Dalam ekosistem 3 aktor SIMBA, seleksi & verifikasi berkas pendaftar
// ditangani langsung oleh Provider Beasiswa terkait melalui provider/proses_seleksi_provider.php.
// Admin SIMBA hanya berwenang me-review keabsahan program beasiswa & memantau data (read-only).

if (!isset($_SESSION['id_user'])) {
    header("Location: ../pages/login.php");
    exit;
}

$role = $_SESSION['role'] ?? '';
if ($role === 'provider') {
    header("Location: ../pages/seleksi_pendaftar_provider.php?error=" . urlencode("Gunakan halaman Seleksi Pendaftar Provider untuk memproses verifikasi pelamar."));
    exit;
}

if ($role === 'admin') {
    header("Location: ../pages/verifikasi_pendaftar.php?error=" . urlencode("Akses dibatasi: Seleksi dan verifikasi berkas pendaftar kini ditangani langsung oleh Provider Beasiswa terkait (provider/proses_seleksi_provider.php)."));
    exit;
}

header("Location: ../pages/dashboard_pendaftar.php");
exit;
?>
