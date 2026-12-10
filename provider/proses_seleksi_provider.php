<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

// Guard khusus Provider Beasiswa
if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'provider') {
    header("Location: ../pages/login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/seleksi_pendaftar_provider.php");
    exit;
}

$id_provider        = (int) $_SESSION['id_user'];

// Gate Anti-SCAM: Instansi WAJIB sudah di-ACC Admin SIMBA sebelum memproses seleksi pendaftar
$verif_instansi = simba_get_provider_verifikasi_status($conn, $id_provider);
if (!$verif_instansi['is_verified']) {
    header("Location: ../pages/dashboard_provider.php?error=" . urlencode($verif_instansi['message']));
    exit;
}

$id_pendaftaran     = (int) ($_POST['id_pendaftaran'] ?? 0);
$status             = strtolower(trim($_POST['status'] ?? ''));
$tahap_input        = trim((string) ($_POST['tahap_verifikasi'] ?? ''));
$catatan_admin      = trim($_POST['catatan_admin'] ?? '');
$from_screening     = !empty($_POST['from_screening']);

$allowed_status     = ['menunggu', 'revisi', 'diterima', 'ditolak'];
$allowed_default_th = ['pendaftaran', 'screening', 'verifikasi_akademik', 'seleksi_akhir', 'pengumuman'];
$allowed_doc_status = ['menunggu', 'sesuai', 'revisi', 'tidak_valid'];

$err_redirect = ($from_screening && $id_pendaftaran > 0)
    ? "../pages/screening_berkas.php?id=" . $id_pendaftaran . "&error="
    : "../pages/seleksi_pendaftar_provider.php?error=";

if ($id_pendaftaran <= 0 || !in_array($status, $allowed_status, true)) {
    header("Location: " . $err_redirect . urlencode("Data keputusan seleksi pendaftar tidak valid."));
    exit;
}

// Verifikasi kepemilikan: pendaftaran HARUS berasal dari beasiswa milik provider ini
$stmt_own = mysqli_prepare($conn, "
    SELECT p.id_pendaftaran, p.id_beasiswa, p.status, p.tahap_verifikasi, p.catatan_admin
    FROM pendaftaran p
    JOIN beasiswa b ON p.id_beasiswa = b.id_beasiswa
    WHERE p.id_pendaftaran = ? AND b.id_provider = ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmt_own, "ii", $id_pendaftaran, $id_provider);
mysqli_stmt_execute($stmt_own);
$prev = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_own));

if (!$prev) {
    header("Location: ../pages/seleksi_pendaftar_provider.php?error=" . urlencode("Akses ditolak: Data pengajuan tidak ditemukan atau bukan milik program beasiswa instansi Anda."));
    exit;
}

$id_beasiswa    = (int) $prev['id_beasiswa'];
$status_sebelum = strtolower(trim((string) ($prev['status'] ?? 'menunggu')));
$raw_tahap_prev = trim((string) ($prev['tahap_verifikasi'] ?? ''));

// Resolusi tahapan verifikasi (mendukung custom tahapan 'tahap_<id>' maupun 5 tahap standar SIMBA)
$custom_stages = simba_get_beasiswa_tahap($conn, $id_beasiswa);
$has_custom    = count($custom_stages) > 0;

if ($has_custom) {
    $valid_custom_keys = array_map(fn($cs) => 'tahap_' . (int) $cs['id_tahap'], $custom_stages);
    $first_key         = $valid_custom_keys[0];
    $last_key          = $valid_custom_keys[count($valid_custom_keys) - 1];

    // Normalisasi tahap sebelumnya untuk audit log
    if (in_array($raw_tahap_prev, $valid_custom_keys, true)) {
        $tahap_sebelum = $raw_tahap_prev;
    } elseif (in_array('tahap_' . $raw_tahap_prev, $valid_custom_keys, true)) {
        $tahap_sebelum = 'tahap_' . $raw_tahap_prev;
    } else {
        $tahap_sebelum = $first_key;
    }

    // Tentukan tahap baru
    if ($status === 'diterima' || $status === 'ditolak') {
        $tahap_final = $last_key;
    } elseif ($tahap_input !== '' && in_array($tahap_input, $valid_custom_keys, true)) {
        $tahap_final = $tahap_input;
    } elseif ($tahap_input !== '' && in_array('tahap_' . $tahap_input, $valid_custom_keys, true)) {
        $tahap_final = 'tahap_' . $tahap_input;
    } else {
        $tahap_final = $tahap_sebelum;
    }
} else {
    $tahap_sebelum = simba_normalize_tahap($raw_tahap_prev, $status_sebelum);
    $tahap_lower   = strtolower($tahap_input);

    if ($status === 'diterima' || $status === 'ditolak') {
        $tahap_final = 'pengumuman';
    } elseif ($tahap_lower !== '' && in_array($tahap_lower, $allowed_default_th, true)) {
        $tahap_final = $tahap_lower;
    } else {
        $tahap_final = $tahap_sebelum;
    }
}

$catatan_val = $catatan_admin !== '' ? $catatan_admin : null;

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
        $tahap_final,
        $status_ktm,
        $status_transkrip,
        $cat_ktm_val,
        $cat_trans_val,
        $catatan_val,
        $id_pendaftaran
    );

    if (mysqli_stmt_execute($stmt)) {
        $parts_catatan = array_filter([
            $catatan_val,
            $cat_ktm_val ? "KTM ({$status_ktm}): {$cat_ktm_val}" : null,
            $cat_trans_val ? "Transkrip ({$status_transkrip}): {$cat_trans_val}" : null,
        ]);
        $log_catatan = !empty($parts_catatan) ? implode(' | ', $parts_catatan) : null;
        simba_catat_log_verifikasi($conn, $id_pendaftaran, $id_provider, $tahap_sebelum, $tahap_final, $status_sebelum, $status, $log_catatan);

        $msg = "Hasil screening berkas & tahapan (" . simba_get_tahap_label($tahap_final) . " • " . ucfirst($status) . ") berhasil disimpan.";
        header("Location: ../pages/screening_berkas.php?id=" . $id_pendaftaran . "&success=" . urlencode($msg));
    } else {
        header("Location: ../pages/screening_berkas.php?id=" . $id_pendaftaran . "&error=" . urlencode("Gagal menyimpan hasil screening berkas."));
    }
    exit;
}

// Mode POST cepat dari pages/seleksi_pendaftar_provider.php
$stmt = mysqli_prepare($conn, "UPDATE pendaftaran SET status = ?, tahap_verifikasi = ?, catatan_admin = ? WHERE id_pendaftaran = ?");
mysqli_stmt_bind_param($stmt, "sssi", $status, $tahap_final, $catatan_val, $id_pendaftaran);

if (mysqli_stmt_execute($stmt)) {
    simba_catat_log_verifikasi($conn, $id_pendaftaran, $id_provider, $tahap_sebelum, $tahap_final, $status_sebelum, $status, $catatan_val);
    $msg = "Keputusan seleksi (" . simba_get_tahap_label($tahap_final) . " • " . ucfirst($status) . ") berhasil disimpan.";
    header("Location: ../pages/seleksi_pendaftar_provider.php?success=" . urlencode($msg));
} else {
    header("Location: ../pages/seleksi_pendaftar_provider.php?error=" . urlencode("Gagal memperbarui keputusan seleksi pendaftar."));
}
exit;
?>
