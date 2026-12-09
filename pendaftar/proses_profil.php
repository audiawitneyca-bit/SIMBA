<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'pendaftar') {
    header("Location: ../pages/login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_user      = (int) $_SESSION['id_user'];
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $nim          = trim($_POST['nim'] ?? '');
    $universitas  = trim($_POST['universitas'] ?? '');
    $jenjang      = trim($_POST['jenjang'] ?? '');
    $jurusan      = trim($_POST['jurusan'] ?? '');
    $ipk_raw      = trim($_POST['ipk'] ?? '');
    $semester_raw = trim($_POST['semester'] ?? '');
    $no_hp        = trim($_POST['no_hp'] ?? '');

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

    $semester_val = null;
    if ($semester_raw !== '') {
        $sem_int = (int) $semester_raw;
        if ($sem_int < 1 || $sem_int > 14) {
            header("Location: ../pages/dashboard_pendaftar.php?error=" . urlencode("Semester harus berada di antara 1 sampai 14."));
            exit;
        }
        $semester_val = $sem_int;
    }

    $nim_val     = $nim !== '' ? $nim : null;
    $univ_val    = $universitas !== '' ? $universitas : null;
    $jenjang_val = $jenjang !== '' ? $jenjang : null;
    $jurusan_val = $jurusan !== '' ? $jurusan : null;
    $no_hp_val   = $no_hp !== '' ? $no_hp : null;

    $stmt = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, nim = ?, universitas = ?, jenjang = ?, jurusan = ?, ipk = ?, semester = ?, no_hp = ? WHERE id_user = ?");
    mysqli_stmt_bind_param($stmt, "sssssdisi", $nama_lengkap, $nim_val, $univ_val, $jenjang_val, $jurusan_val, $ipk_val, $semester_val, $no_hp_val, $id_user);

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
