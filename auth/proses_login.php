<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

simba_ensure_verifikasi_schema($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn, "SELECT id_user, nama_lengkap, password, role FROM users WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user   = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['id_user'] = (int) $user['id_user'];
        $_SESSION['nama']    = $user['nama_lengkap'];
        $_SESSION['role']    = $user['role'];

        if ($user['role'] === 'admin') {
            header("Location: ../pages/dashboard_admin.php");
        } elseif ($user['role'] === 'provider') {
            header("Location: ../pages/dashboard_provider.php");
        } else {
            header("Location: ../pages/dashboard_pendaftar.php");
        }
        exit;
    } else {
        header("Location: ../pages/login.php?error=" . urlencode("Email atau password salah"));
        exit;
    }
}

header("Location: ../pages/login.php");
exit;
?>
