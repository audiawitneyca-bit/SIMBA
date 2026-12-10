<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

// Guard khusus Admin SIMBA
if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../pages/login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

$redirect_target = '../pages/review_beasiswa_admin.php?tab=instansi';
if (isset($_POST['redirect_to']) && $_POST['redirect_to'] === 'dashboard_admin') {
    $redirect_target = '../pages/dashboard_admin.php';
}
$sep = str_contains($redirect_target, '?') ? '&' : '?';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . $redirect_target);
    exit;
}

$id_provider        = (int) ($_POST['id_provider'] ?? 0);
$raw_keputusan      = strtolower(trim($_POST['keputusan'] ?? ''));
$catatan_verifikasi = trim($_POST['catatan_verifikasi'] ?? '');

if (in_array($raw_keputusan, ['terverifikasi', 'disetujui', 'acc', 'setujui'], true)) {
    $keputusan = 'terverifikasi';
} elseif ($raw_keputusan === 'ditolak') {
    $keputusan = 'ditolak';
} else {
    $keputusan = '';
}

if ($id_provider <= 0 || $keputusan === '') {
    header("Location: " . $redirect_target . $sep . "error=" . urlencode("Data verifikasi instansi provider tidak valid."));
    exit;
}

// Pastikan akun provider benar-benar ada
$stmt_u = mysqli_prepare($conn, "SELECT id_user, nama_lengkap FROM users WHERE id_user = ? AND role = 'provider' LIMIT 1");
mysqli_stmt_bind_param($stmt_u, "i", $id_provider);
mysqli_stmt_execute($stmt_u);
$user_p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_u));

if (!$user_p) {
    header("Location: " . $redirect_target . $sep . "error=" . urlencode("Akun Provider tidak ditemukan."));
    exit;
}

$profil = simba_get_provider_profile($conn, $id_provider);
if ($keputusan === 'terverifikasi') {
    $check = simba_validate_provider_anti_scam($profil);
    if (!$check['complete']) {
        header("Location: " . $redirect_target . $sep . "error=" . urlencode("Tidak dapat menyetujui: Profil & dokumen legalitas instansi ini belum lengkap."));
        exit;
    }
}

$catatan_val = $catatan_verifikasi !== '' ? $catatan_verifikasi : null;
$nama_inst   = trim((string) ($profil['nama_instansi'] ?? $user_p['nama_lengkap']));

if ($keputusan === 'terverifikasi') {
    $stmt_upd = mysqli_prepare($conn, "
        UPDATE provider_profiles
        SET status_verifikasi = 'terverifikasi',
            catatan_verifikasi = ?,
            verified_at = NOW()
        WHERE id_user = ?
    ");
    mysqli_stmt_bind_param($stmt_upd, "si", $catatan_val, $id_provider);
} else {
    $stmt_upd = mysqli_prepare($conn, "
        INSERT INTO provider_profiles (id_user, status_verifikasi, catatan_verifikasi, verified_at)
        VALUES (?, 'ditolak', ?, NULL)
        ON DUPLICATE KEY UPDATE
            status_verifikasi = 'ditolak',
            catatan_verifikasi = VALUES(catatan_verifikasi),
            verified_at = NULL
    ");
    mysqli_stmt_bind_param($stmt_upd, "is", $id_provider, $catatan_val);
}

if (mysqli_stmt_execute($stmt_upd)) {
    if ($keputusan === 'terverifikasi') {
        $msg = "Instansi \"" . $nama_inst . "\" berhasil di-ACC! Menu Paket & Program Beasiswa kini otomatis terbuka di akun Provider tersebut.";
    } else {
        $msg = "Verifikasi instansi \"" . $nama_inst . "\" ditolak. Provider diminta melengkapi/memperbaiki profil & dokumen legalitasnya.";
    }
    header("Location: " . $redirect_target . $sep . "success=" . urlencode($msg));
} else {
    header("Location: " . $redirect_target . $sep . "error=" . urlencode("Gagal menyimpan keputusan verifikasi instansi provider."));
}
exit;
?>
