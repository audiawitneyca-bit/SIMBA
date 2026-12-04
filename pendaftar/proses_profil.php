<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'pendaftar') {
    header("Location: ../pages/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_user      = (int) $_SESSION['id_user'];
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $nim          = trim($_POST['nim'] ?? '');
    $jenjang      = trim($_POST['jenjang'] ?? '');
    $jurusan      = trim($_POST['jurusan'] ?? '');
    $ipk_raw      = trim($_POST['ipk'] ?? '');

    if ($nama_lengkap === '') {
        header("Location: ../pages/dashboard_pendaftar.php?error=" . urlencode("Nama lengkap tidak boleh kosong."));
        exit;
    }

    $ipk_val = null;
    if ($ipk_raw !== '') {
        $ipk_float = (float) $ipk_raw;
        if ($ipk_float < 0 || $ipk_float > 4.0) {
            header("Location: ../pages/dashboard_pendaftar.php?error=" . urlencode("Nilai IPK harus berada di antara 0.00 sampai 4.00."));
            exit;
        }
        $ipk_val = $ipk_float;
    }

    $nim_val     = $nim !== '' ? $nim : null;
    $jenjang_val = $jenjang !== '' ? $jenjang : null;
    $jurusan_val = $jurusan !== '' ? $jurusan : null;

    $stmt = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, nim = ?, jenjang = ?, jurusan = ?, ipk = ? WHERE id_user = ?");
    mysqli_stmt_bind_param($stmt, "ssssdi", $nama_lengkap, $nim_val, $jenjang_val, $jurusan_val, $ipk_val, $id_user);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['nama'] = $nama_lengkap;
        header("Location: ../pages/dashboard_pendaftar.php?success=" . urlencode("Profil akademik berhasil diperbarui!"));
    } else {
        header("Location: ../pages/dashboard_pendaftar.php?error=" . urlencode("Gagal memperbarui profil akademik."));
    }
    exit;
}

header("Location: ../pages/dashboard_pendaftar.php");
exit;
?>
