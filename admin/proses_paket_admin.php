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

$redirect_target = '../pages/review_beasiswa_admin.php?tab=paket';
if (isset($_POST['redirect_to']) && $_POST['redirect_to'] === 'dashboard_admin') {
    $redirect_target = '../pages/dashboard_admin.php';
}
$sep = str_contains($redirect_target, '?') ? '&' : '?';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . $redirect_target);
    exit;
}

$id_admin      = (int) $_SESSION['id_user'];
$id_order      = (int) ($_POST['id_order'] ?? 0);
$raw_keputusan = strtolower(trim($_POST['keputusan'] ?? ''));
$catatan_admin = trim($_POST['catatan_admin'] ?? '');

if ($raw_keputusan === 'disetujui' || $raw_keputusan === 'aktif' || $raw_keputusan === 'aktifkan') {
    $keputusan = 'aktif';
} elseif ($raw_keputusan === 'ditolak') {
    $keputusan = 'ditolak';
} else {
    $keputusan = '';
}

if ($id_order <= 0 || $keputusan === '') {
    header("Location: " . $redirect_target . $sep . "error=" . urlencode("Data konfirmasi paket provider tidak valid."));
    exit;
}

$stmt_ord = mysqli_prepare($conn, "SELECT * FROM provider_paket_orders WHERE id_order = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_ord, "i", $id_order);
mysqli_stmt_execute($stmt_ord);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_ord));

if (!$order) {
    header("Location: " . $redirect_target . $sep . "error=" . urlencode("Data pengajuan paket provider tidak ditemukan."));
    exit;
}

$id_provider = (int) $order['id_provider'];
$kode_paket  = strtolower(trim((string) $order['kode_paket']));
$catatan_val = $catatan_admin !== '' ? $catatan_admin : null;

mysqli_begin_transaction($conn);
try {
    $stmt_upd = mysqli_prepare($conn, "
        UPDATE provider_paket_orders
        SET status_order = ?, catatan_admin = ?, id_admin_verifikator = ?
        WHERE id_order = ?
    ");
    mysqli_stmt_bind_param($stmt_upd, "ssii", $keputusan, $catatan_val, $id_admin, $id_order);
    if (!mysqli_stmt_execute($stmt_upd)) {
        throw new RuntimeException("Gagal memperbarui status pengajuan paket.");
    }

    if ($keputusan === 'aktif') {
        $paket_baru = in_array($kode_paket, ['unggulan', 'upgrade_unggulan'], true) ? 'unggulan' : 'reguler';

        $stmt_prof = mysqli_prepare($conn, "
            INSERT INTO provider_profiles (id_user, paket_aktif, paket_aktif_sejak)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                paket_aktif = VALUES(paket_aktif),
                paket_aktif_sejak = NOW()
        ");
        mysqli_stmt_bind_param($stmt_prof, "is", $id_provider, $paket_baru);
        if (!mysqli_stmt_execute($stmt_prof)) {
            throw new RuntimeException("Gagal mengaktifkan paket pada profil provider.");
        }

        // Jika Paket Unggulan / Upgrade Unggulan diaktifkan, otomatis nyalakan sorotan is_unggulan pada program milik provider ini
        if ($paket_baru === 'unggulan') {
            $stmt_feat = mysqli_prepare($conn, "
                UPDATE beasiswa
                SET is_unggulan = 1
                WHERE id_provider = ?
                  AND LOWER(COALESCE(status_review, 'disetujui')) IN ('menunggu_review', 'disetujui')
            ");
            mysqli_stmt_bind_param($stmt_feat, "i", $id_provider);
            mysqli_stmt_execute($stmt_feat);
        }
    }

    mysqli_commit($conn);

    if ($keputusan === 'aktif') {
        $msg = "Paket \"" . $order['nama_paket'] . "\" berhasil diaktifkan" . (in_array($kode_paket, ['unggulan', 'upgrade_unggulan'], true) ? " beserta slot Beasiswa Unggulan." : ".");
    } else {
        $msg = "Pengajuan paket \"" . $order['nama_paket'] . "\" ditandai sebagai ditolak.";
    }
    header("Location: " . $redirect_target . $sep . "success=" . urlencode($msg));
} catch (Throwable $e) {
    mysqli_rollback($conn);
    header("Location: " . $redirect_target . $sep . "error=" . urlencode("Gagal memproses konfirmasi paket provider."));
}
exit;
?>
