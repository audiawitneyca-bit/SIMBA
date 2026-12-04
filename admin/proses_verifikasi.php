<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit;
}

$allowed_status = ['menunggu', 'revisi', 'diterima', 'ditolak'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id            = (int) ($_POST['id_pendaftaran'] ?? 0);
    $status        = strtolower(trim($_POST['status'] ?? ''));
    $catatan_admin = trim($_POST['catatan_admin'] ?? '');

    if ($id > 0 && in_array($status, $allowed_status, true)) {
        $catatan_val = $catatan_admin !== '' ? $catatan_admin : null;
        $stmt = mysqli_prepare($conn, "UPDATE pendaftaran SET status = ?, catatan_admin = ? WHERE id_pendaftaran = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $status, $catatan_val, $id);
        mysqli_stmt_execute($stmt);

        header("Location: ../pages/verifikasi_pendaftar.php?success=" . urlencode("Status pendaftaran berhasil diperbarui menjadi " . ucfirst($status)));
        exit;
    }

    header("Location: ../pages/verifikasi_pendaftar.php?error=" . urlencode("Data verifikasi tidak valid"));
    exit;
}

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id     = (int) $_GET['id'];
    $status = strtolower(trim($_GET['status']));

    if ($id > 0 && in_array($status, $allowed_status, true)) {
        if (isset($_GET['catatan'])) {
            $catatan = trim($_GET['catatan']);
            $catatan_val = $catatan !== '' ? $catatan : null;
            $stmt = mysqli_prepare($conn, "UPDATE pendaftaran SET status = ?, catatan_admin = ? WHERE id_pendaftaran = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $status, $catatan_val, $id);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE pendaftaran SET status = ? WHERE id_pendaftaran = ?");
            mysqli_stmt_bind_param($stmt, "si", $status, $id);
        }
        mysqli_stmt_execute($stmt);
    }
}

header("Location: ../pages/verifikasi_pendaftar.php?success=" . urlencode("Status berhasil diperbarui"));
exit;
?>
