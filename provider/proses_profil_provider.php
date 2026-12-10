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

/**
 * Validasi dan simpan file legalitas resmi instansi (PDF / JPG / JPEG / PNG, maksimal 2 MB).
 */
function simba_upload_legalitas_provider(string $field, int $id_provider, bool $required): array {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            return ['ok' => false, 'error' => 'Dokumen legalitas resmi instansi wajib diunggah.'];
        }
        return ['ok' => true, 'path' => null];
    }

    $file = $_FILES[$field];
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'Ukuran dokumen legalitas melebihi batas maksimal 2 MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => "Terjadi kesalahan saat mengunggah dokumen legalitas (kode: {$file['error']})."];
    }

    $max_bytes = 2 * 1024 * 1024; // 2 MB
    if ($file['size'] <= 0 || $file['size'] > $max_bytes) {
        return ['ok' => false, 'error' => 'Ukuran dokumen legalitas harus lebih dari 0 dan maksimal 2 MB.'];
    }

    $ext         = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_ext = ['pdf', 'jpg', 'jpeg', 'png'];
    if (!in_array($ext, $allowed_ext, true)) {
        return ['ok' => false, 'error' => "Format dokumen legalitas tidak didukung (.{$ext}). Gunakan PDF, JPG, atau PNG."];
    }

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        $allowed_mime = ['application/pdf', 'application/x-pdf', 'image/jpeg', 'image/png'];
        if ($mime && !in_array($mime, $allowed_mime, true)) {
            return ['ok' => false, 'error' => "Tipe file dokumen legalitas tidak valid ({$mime}). Gunakan PDF, JPG, atau PNG."];
        }
    }

    $dest_dir = dirname(__DIR__) . '/uploads/legalitas';
    if (!is_dir($dest_dir) && !mkdir($dest_dir, 0755, true)) {
        return ['ok' => false, 'error' => 'Gagal menyiapkan folder penyimpanan dokumen legalitas.'];
    }

    $safe_name = 'legalitas_p' . $id_provider . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest_path = $dest_dir . '/' . $safe_name;

    if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan dokumen legalitas ke server.'];
    }

    return ['ok' => true, 'path' => 'uploads/legalitas/' . $safe_name];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/profil_provider.php");
    exit;
}

$id_provider = (int) $_SESSION['id_user'];

$nama_instansi      = trim($_POST['nama_instansi'] ?? '');
$jenis_instansi     = trim($_POST['jenis_instansi'] ?? '');
$no_legalitas       = trim($_POST['no_legalitas'] ?? '');
$website            = trim($_POST['website'] ?? '');
$media_sosial       = trim($_POST['media_sosial'] ?? '');
$email_resmi        = trim($_POST['email_resmi'] ?? '');
$no_telp_instansi   = trim($_POST['no_telp_instansi'] ?? '');
$alamat_instansi    = trim($_POST['alamat_instansi'] ?? '');
$nama_pic           = trim($_POST['nama_pic'] ?? '');
$jabatan_pic        = trim($_POST['jabatan_pic'] ?? '');
$no_hp_pic          = trim($_POST['no_hp_pic'] ?? '');
$deskripsi_instansi = trim($_POST['deskripsi_instansi'] ?? '');

// Validasi field wajib Anti-SCAM
if (
    $nama_instansi === '' ||
    $jenis_instansi === '' ||
    $no_legalitas === '' ||
    $website === '' ||
    $email_resmi === '' ||
    $no_telp_instansi === '' ||
    $alamat_instansi === '' ||
    $nama_pic === '' ||
    $jabatan_pic === '' ||
    $deskripsi_instansi === ''
) {
    header("Location: ../pages/profil_provider.php?error=" . urlencode("Seluruh field wajib bertanda bintang (*) harus diisi lengkap untuk verifikasi Anti-SCAM."));
    exit;
}

if (!filter_var($email_resmi, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../pages/profil_provider.php?error=" . urlencode("Format Email Resmi Instansi tidak valid."));
    exit;
}

if (!filter_var($website, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $website)) {
    header("Location: ../pages/profil_provider.php?error=" . urlencode("Website Resmi Instansi harus diawali http:// atau https:// dan berformat URL valid."));
    exit;
}

// Ambil profil & status verifikasi tersimpan sebelumnya (jika ada)
$existing_prof  = simba_get_provider_profile($conn, $id_provider);
$old_legalitas  = trim((string) ($existing_prof['file_legalitas'] ?? ''));
$old_verif_stat = strtolower(trim((string) ($existing_prof['status_verifikasi'] ?? 'belum_lengkap')));

$upload = simba_upload_legalitas_provider('file_legalitas', $id_provider, $old_legalitas === '');
if (!$upload['ok']) {
    header("Location: ../pages/profil_provider.php?error=" . urlencode($upload['error']));
    exit;
}

$final_legalitas = $upload['path'] !== null ? $upload['path'] : $old_legalitas;
$media_sosial_v  = $media_sosial !== '' ? $media_sosial : null;
$no_hp_pic_v     = $no_hp_pic !== '' ? $no_hp_pic : null;

// Jika instansi belum terverifikasi (belum_lengkap / ditolak), ajukan otomatis ke antrean ACC Admin SIMBA
$new_verif_status = ($old_verif_stat === 'terverifikasi') ? 'terverifikasi' : 'menunggu_verifikasi';
$clear_catatan    = ($old_verif_stat === 'terverifikasi') ? ($existing_prof['catatan_verifikasi'] ?? null) : null;

$sql = "
    INSERT INTO provider_profiles (
        id_user, nama_instansi, jenis_instansi, no_legalitas, website,
        media_sosial, email_resmi, no_telp_instansi, alamat_instansi,
        nama_pic, jabatan_pic, no_hp_pic, deskripsi_instansi, file_legalitas,
        status_verifikasi, catatan_verifikasi
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        nama_instansi      = VALUES(nama_instansi),
        jenis_instansi     = VALUES(jenis_instansi),
        no_legalitas       = VALUES(no_legalitas),
        website            = VALUES(website),
        media_sosial       = VALUES(media_sosial),
        email_resmi        = VALUES(email_resmi),
        no_telp_instansi   = VALUES(no_telp_instansi),
        alamat_instansi    = VALUES(alamat_instansi),
        nama_pic           = VALUES(nama_pic),
        jabatan_pic        = VALUES(jabatan_pic),
        no_hp_pic          = VALUES(no_hp_pic),
        deskripsi_instansi = VALUES(deskripsi_instansi),
        file_legalitas     = VALUES(file_legalitas),
        status_verifikasi  = VALUES(status_verifikasi),
        catatan_verifikasi = VALUES(catatan_verifikasi)
";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    header("Location: ../pages/profil_provider.php?error=" . urlencode("Gagal menyiapkan penyimpanan profil instansi."));
    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "isssssssssssssss",
    $id_provider,
    $nama_instansi,
    $jenis_instansi,
    $no_legalitas,
    $website,
    $media_sosial_v,
    $email_resmi,
    $no_telp_instansi,
    $alamat_instansi,
    $nama_pic,
    $jabatan_pic,
    $no_hp_pic_v,
    $deskripsi_instansi,
    $final_legalitas,
    $new_verif_status,
    $clear_catatan
);

if (mysqli_stmt_execute($stmt)) {
    // Sinkronkan nama PIC dan No HP ke tabel users
    $stmt_u = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, no_hp = ? WHERE id_user = ?");
    if ($stmt_u) {
        mysqli_stmt_bind_param($stmt_u, "ssi", $nama_pic, $no_hp_pic_v, $id_provider);
        @mysqli_stmt_execute($stmt_u);
    }
    $_SESSION['nama'] = $nama_pic;

    if ($new_verif_status === 'terverifikasi') {
        $msg = "Profil & dokumen legalitas instansi berhasil diperbarui.";
    } else {
        $msg = "Profil & dokumen legalitas instansi berhasil disimpan dan dikirim ke Admin SIMBA! Menu Paket & Program Beasiswa akan otomatis terbuka setelah instansi Anda di-ACC Admin.";
    }
    header("Location: ../pages/profil_provider.php?success=" . urlencode($msg));
} else {
    header("Location: ../pages/profil_provider.php?error=" . urlencode("Gagal menyimpan profil instansi. Silakan coba lagi."));
}
exit;
?>
