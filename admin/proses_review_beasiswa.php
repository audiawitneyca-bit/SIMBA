<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

// Proteksi hanya untuk Admin SIMBA
if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../pages/login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/review_beasiswa_admin.php");
    exit;
}

$id_beasiswa    = (int) ($_POST['id_beasiswa'] ?? 0);
$keputusan      = strtolower(trim($_POST['keputusan'] ?? ''));
$catatan_review = trim($_POST['catatan_review'] ?? '');

if ($id_beasiswa <= 0 || !in_array($keputusan, ['disetujui', 'ditolak'], true)) {
    header("Location: ../pages/review_beasiswa_admin.php?error=" . urlencode("Data keputusan review program beasiswa tidak valid."));
    exit;
}

// Pastikan program beasiswa ada
$stmt_cek = mysqli_prepare($conn, "SELECT nama_beasiswa, id_provider FROM beasiswa WHERE id_beasiswa = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_cek, "i", $id_beasiswa);
mysqli_stmt_execute($stmt_cek);
$row_b = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek));

if (!$row_b) {
    header("Location: ../pages/review_beasiswa_admin.php?error=" . urlencode("Program beasiswa tidak ditemukan."));
    exit;
}

$catatan_val    = $catatan_review !== '' ? $catatan_review : null;
$status_program = ($keputusan === 'disetujui') ? 'Aktif' : 'Ditutup';

// Jika disetujui dan provider sudah mengaktifkan Paket Unggulan Batch, otomatis aktifkan is_unggulan = 1
$auto_unggulan = false;
if ($keputusan === 'disetujui' && !empty($row_b['id_provider'])) {
    $prof_p = simba_get_provider_profile($conn, (int) $row_b['id_provider']);
    if ($prof_p && strtolower(trim((string) ($prof_p['paket_aktif'] ?? ''))) === 'unggulan') {
        $auto_unggulan = true;
    }
}

if ($auto_unggulan) {
    $stmt = mysqli_prepare($conn, "UPDATE beasiswa SET status_review = ?, catatan_review = ?, status = ?, is_unggulan = 1 WHERE id_beasiswa = ?");
} else {
    $stmt = mysqli_prepare($conn, "UPDATE beasiswa SET status_review = ?, catatan_review = ?, status = ? WHERE id_beasiswa = ?");
}
mysqli_stmt_bind_param($stmt, "sssi", $keputusan, $catatan_val, $status_program, $id_beasiswa);

if (mysqli_stmt_execute($stmt)) {
    $nama_prog = $row_b['nama_beasiswa'];
    if ($keputusan === 'disetujui') {
        $msg = "Program \"" . $nama_prog . "\" berhasil disetujui dan kini tayang di portal utama SIMBA.";
    } else {
        $msg = "Pengajuan program \"" . $nama_prog . "\" ditolak dan dinonaktifkan dari portal utama.";
    }
    header("Location: ../pages/review_beasiswa_admin.php?tab=" . urlencode($keputusan) . "&success=" . urlencode($msg));
} else {
    header("Location: ../pages/review_beasiswa_admin.php?error=" . urlencode("Gagal menyimpan keputusan review program beasiswa."));
}
exit;
?>
