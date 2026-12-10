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

$redirect_base = (isset($_POST['redirect_to']) && $_POST['redirect_to'] === 'dashboard')
    ? '../pages/dashboard_provider.php'
    : '../pages/paket_provider.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/paket_provider.php");
    exit;
}

$id_provider      = (int) $_SESSION['id_user'];

// Gate Anti-SCAM: Instansi WAJIB melengkapi profil & sudah di-ACC Admin SIMBA sebelum boleh memilih langganan
$verif_instansi = simba_get_provider_verifikasi_status($conn, $id_provider);
if (!$verif_instansi['is_verified']) {
    header("Location: ../pages/dashboard_provider.php?error=" . urlencode($verif_instansi['message']));
    exit;
}

$kode_paket       = strtolower(trim($_POST['kode_paket'] ?? ''));
$catatan_provider = trim($_POST['catatan_provider'] ?? '');

$catalog = simba_get_paket_catalog();
if (!isset($catalog[$kode_paket])) {
    header("Location: " . $redirect_base . "?error=" . urlencode("Pilihan paket layanan tidak valid."));
    exit;
}

$paket_status = simba_get_provider_paket_status($conn, $id_provider);
$paket_aktif  = $paket_status['paket_aktif'];

if ($paket_status['pending_order'] !== null) {
    header("Location: " . $redirect_base . "?error=" . urlencode("Anda masih memiliki pengajuan paket yang sedang menunggu konfirmasi administratif Admin SIMBA."));
    exit;
}

if ($paket_aktif === 'unggulan') {
    header("Location: " . $redirect_base . "?error=" . urlencode("Instansi Anda sudah mengaktifkan Paket Unggulan Batch (All-In) untuk batch saat ini."));
    exit;
}

if ($paket_aktif === 'reguler' && $kode_paket === 'reguler') {
    header("Location: " . $redirect_base . "?error=" . urlencode("Paket Reguler Batch sudah aktif. Pilih Upgrade Slot Beasiswa Unggulan (+Rp 100.000) bila ingin mengaktifkan sorotan unggulan."));
    exit;
}

if ($paket_aktif === 'belum_aktif' && $kode_paket === 'upgrade_unggulan') {
    header("Location: " . $redirect_base . "?error=" . urlencode("Paket Reguler belum aktif. Silakan pilih Paket Reguler Batch (Rp 100.000) atau Paket Unggulan Batch All-In (Rp 200.000)."));
    exit;
}

$item        = $catalog[$kode_paket];
$nama_paket  = $item['nama'];
$harga       = (int) $item['harga'];
$catatan_val = $catatan_provider !== '' ? $catatan_provider : null;

$stmt = mysqli_prepare($conn, "
    INSERT INTO provider_paket_orders (
        id_provider, kode_paket, nama_paket, harga, status_order, catatan_provider
    ) VALUES (?, ?, ?, ?, 'menunggu_konfirmasi', ?)
");
if (!$stmt) {
    header("Location: " . $redirect_base . "?error=" . urlencode("Gagal menyiapkan pengajuan paket layanan."));
    exit;
}

mysqli_stmt_bind_param($stmt, "issis", $id_provider, $kode_paket, $nama_paket, $harga, $catatan_val);

if (mysqli_stmt_execute($stmt)) {
    $msg = "Pengajuan " . $nama_paket . " (" . $item['harga_label'] . ") berhasil dicatat! Silakan selesaikan konfirmasi MOU/administrasi dengan Admin SIMBA agar paket segera diaktifkan.";
    header("Location: " . $redirect_base . "?success=" . urlencode($msg));
} else {
    header("Location: " . $redirect_base . "?error=" . urlencode("Gagal mengirim pengajuan paket layanan. Silakan coba lagi."));
}
exit;
?>
