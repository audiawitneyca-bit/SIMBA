<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

$id_admin           = (int) $_SESSION['id_user'];
$allowed_status     = ['menunggu', 'revisi', 'diterima', 'ditolak'];
$allowed_tahap      = ['pendaftaran', 'screening', 'verifikasi_akademik', 'seleksi_akhir', 'pengumuman'];
$allowed_doc_status = ['menunggu', 'sesuai', 'revisi', 'tidak_valid'];

/**
 * Ambil status & tahap pendaftaran sebelum diperbarui untuk kebutuhan audit log_verifikasi.
 */
function simba_fetch_snapshot_pendaftaran(mysqli $conn, int $id_pendaftaran): ?array {
    $stmt = @mysqli_prepare($conn, "SELECT status, tahap_verifikasi, catatan_admin FROM pendaftaran WHERE id_pendaftaran = ? LIMIT 1");
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, "i", $id_pendaftaran);
    if (!@mysqli_stmt_execute($stmt)) {
        return null;
    }
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    return $row ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id             = (int) ($_POST['id_pendaftaran'] ?? 0);
    $status         = strtolower(trim($_POST['status'] ?? ''));
    $tahap_input    = strtolower(trim($_POST['tahap_verifikasi'] ?? 'screening'));
    $catatan_admin  = trim($_POST['catatan_admin'] ?? '');
    $from_screening = !empty($_POST['from_screening']);

    if ($id > 0 && in_array($status, $allowed_status, true)) {
        if (!in_array($tahap_input, $allowed_tahap, true)) {
            $tahap_input = 'screening';
        }
        // Jika keputusan final (diterima/ditolak), otomatis arahkan tahap ke pengumuman
        if ($status === 'diterima' || $status === 'ditolak') {
            $tahap_input = 'pengumuman';
        }

        $prev           = simba_fetch_snapshot_pendaftaran($conn, $id);
        $status_sebelum = $prev ? strtolower(trim((string) ($prev['status'] ?? 'menunggu'))) : null;
        $tahap_sebelum  = $prev ? simba_normalize_tahap($prev['tahap_verifikasi'] ?? null, $prev['status'] ?? null) : null;
        $catatan_val    = $catatan_admin !== '' ? $catatan_admin : null;

        if ($from_screening) {
            $status_ktm       = strtolower(trim($_POST['status_ktm'] ?? 'menunggu'));
            $status_transkrip = strtolower(trim($_POST['status_transkrip'] ?? 'menunggu'));
            if (!in_array($status_ktm, $allowed_doc_status, true)) $status_ktm = 'menunggu';
            if (!in_array($status_transkrip, $allowed_doc_status, true)) $status_transkrip = 'menunggu';

            $catatan_ktm       = trim($_POST['catatan_ktm'] ?? '');
            $catatan_transkrip = trim($_POST['catatan_transkrip'] ?? '');
            $cat_ktm_val       = $catatan_ktm !== '' ? $catatan_ktm : null;
            $cat_trans_val     = $catatan_transkrip !== '' ? $catatan_transkrip : null;

            $stmt = mysqli_prepare($conn, "
                UPDATE pendaftaran
                SET status = ?,
                    tahap_verifikasi = ?,
                    status_ktm = ?,
                    status_transkrip = ?,
                    catatan_ktm = ?,
                    catatan_transkrip = ?,
                    catatan_admin = ?
                WHERE id_pendaftaran = ?
            ");
            mysqli_stmt_bind_param(
                $stmt,
                "sssssssi",
                $status,
                $tahap_input,
                $status_ktm,
                $status_transkrip,
                $cat_ktm_val,
                $cat_trans_val,
                $catatan_val,
                $id
            );
            if (mysqli_stmt_execute($stmt)) {
                $parts_catatan = array_filter([
                    $catatan_val,
                    $cat_ktm_val ? "KTM ($status_ktm): $cat_ktm_val" : null,
                    $cat_trans_val ? "Transkrip ($status_transkrip): $cat_trans_val" : null,
                ]);
                $log_catatan = !empty($parts_catatan) ? implode(' | ', $parts_catatan) : null;
                simba_catat_log_verifikasi($conn, $id, $id_admin, $tahap_sebelum, $tahap_input, $status_sebelum, $status, $log_catatan);
            }

            $msg = "Hasil screening berkas & tahapan (" . simba_get_tahap_label($tahap_input) . " • " . ucfirst($status) . ") berhasil disimpan.";
            header("Location: ../pages/screening_berkas.php?id=" . $id . "&success=" . urlencode($msg));
            exit;
        }

        $stmt = mysqli_prepare($conn, "UPDATE pendaftaran SET status = ?, tahap_verifikasi = ?, catatan_admin = ? WHERE id_pendaftaran = ?");
        mysqli_stmt_bind_param($stmt, "sssi", $status, $tahap_input, $catatan_val, $id);
        if (mysqli_stmt_execute($stmt)) {
            simba_catat_log_verifikasi($conn, $id, $id_admin, $tahap_sebelum, $tahap_input, $status_sebelum, $status, $catatan_val);
        }

        $msg = "Tahapan (" . simba_get_tahap_label($tahap_input) . ") & status pendaftaran berhasil diperbarui menjadi " . ucfirst($status);
        header("Location: ../pages/verifikasi_pendaftar.php?success=" . urlencode($msg));
        exit;
    }

    $redir = $from_screening && $id > 0
        ? "../pages/screening_berkas.php?id=" . $id . "&error=" . urlencode("Data verifikasi tidak valid")
        : "../pages/verifikasi_pendaftar.php?error=" . urlencode("Data verifikasi tidak valid");
    header("Location: " . $redir);
    exit;
}

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id     = (int) $_GET['id'];
    $status = strtolower(trim($_GET['status']));

    if ($id > 0 && in_array($status, $allowed_status, true)) {
        $prev           = simba_fetch_snapshot_pendaftaran($conn, $id);
        $status_sebelum = $prev ? strtolower(trim((string) ($prev['status'] ?? 'menunggu'))) : null;
        $tahap_sebelum  = $prev ? simba_normalize_tahap($prev['tahap_verifikasi'] ?? null, $prev['status'] ?? null) : null;
        $tahap_get      = ($status === 'diterima' || $status === 'ditolak') ? 'pengumuman' : 'screening';
        $catatan_log    = null;

        if (isset($_GET['catatan'])) {
            $catatan     = trim($_GET['catatan']);
            $catatan_val = $catatan !== '' ? $catatan : null;
            $catatan_log = $catatan_val;
            $stmt = mysqli_prepare($conn, "UPDATE pendaftaran SET status = ?, tahap_verifikasi = ?, catatan_admin = ? WHERE id_pendaftaran = ?");
            mysqli_stmt_bind_param($stmt, "sssi", $status, $tahap_get, $catatan_val, $id);
        } else {
            $catatan_log = $prev['catatan_admin'] ?? null;
            $stmt = mysqli_prepare($conn, "UPDATE pendaftaran SET status = ?, tahap_verifikasi = ? WHERE id_pendaftaran = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $status, $tahap_get, $id);
        }
        if (mysqli_stmt_execute($stmt)) {
            simba_catat_log_verifikasi($conn, $id, $id_admin, $tahap_sebelum, $tahap_get, $status_sebelum, $status, $catatan_log);
        }
    }
}

header("Location: ../pages/verifikasi_pendaftar.php?success=" . urlencode("Status berhasil diperbarui"));
exit;
?>
