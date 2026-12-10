<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

// Proteksi untuk Admin SIMBA dan Provider Beasiswa (Provider dibatasi hanya pada program miliknya)
$cur_role = $_SESSION['role'] ?? '';
if (!isset($_SESSION['id_user']) || !in_array($cur_role, ['admin', 'provider'], true)) {
    header("Location: ../pages/login.php");
    exit;
}

/**
 * Sanitasi nilai sel CSV untuk mencegah CSV/Formula Injection di Excel, Calc, & Google Sheets.
 * Nilai yang diawali '=', '+', '-', '@', tab, atau CR diamankan dengan prefiks kutip tunggal (').
 */
function simba_sanitize_csv_cell($value) {
    if (is_int($value) || is_float($value)) {
        return $value;
    }

    $str = (string) $value;
    if ($str === '' || $str === '-') {
        return $str;
    }

    $trimmed_left = ltrim($str, " \t\r\n");
    if ($trimmed_left !== '' && in_array($trimmed_left[0], ['=', '+', '-', '@'], true)) {
        return "'" . $str;
    }

    if (in_array($str[0], ["\t", "\r"], true)) {
        return "'" . $str;
    }

    return $str;
}

/**
 * Terapkan sanitasi CSV Injection pada seluruh kolom dalam satu baris data.
 */
function simba_sanitize_csv_row(array $row): array {
    return array_map('simba_sanitize_csv_cell', $row);
}

simba_ensure_verifikasi_schema($conn);

$id_actor    = (int) $_SESSION['id_user'];
$id_beasiswa = isset($_GET['id_beasiswa']) ? (int) $_GET['id_beasiswa'] : 0;
$rows        = simba_get_rekap_penerima($conn, $id_beasiswa);

if ($cur_role === 'provider') {
    $owned_ids = [];
    $stmt_own  = mysqli_prepare($conn, "SELECT id_beasiswa FROM beasiswa WHERE id_provider = ?");
    mysqli_stmt_bind_param($stmt_own, "i", $id_actor);
    mysqli_stmt_execute($stmt_own);
    $res_own = mysqli_stmt_get_result($stmt_own);
    while ($res_own && ($ob = mysqli_fetch_assoc($res_own))) {
        $owned_ids[] = (int) $ob['id_beasiswa'];
    }
    $rows = array_values(array_filter($rows, function ($r) use ($owned_ids) {
        return in_array((int) ($r['id_beasiswa'] ?? 0), $owned_ids, true);
    }));
}

$filename_suffix = $id_beasiswa > 0 ? '_program_' . $id_beasiswa : '_semua_program';
$filename        = 'rekap_penerima_simba' . $filename_suffix . '_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// UTF-8 BOM agar karakter Indonesia rapi saat dibuka di Microsoft Excel (Windows & Mac)
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'No',
    'No. Registrasi',
    'Nama Lengkap',
    'Email',
    'NIM',
    'Universitas / Perguruan Tinggi',
    'Jenjang',
    'Jurusan / Prodi',
    'Semester',
    'No. HP / WhatsApp',
    'IPK',
    'Program Beasiswa',
    'Instansi Penyelenggara',
    'Tanggal Daftar',
    'Tanggal Verifikasi',
    'Catatan / Instruksi Seleksi'
]);

$no = 1;
foreach ($rows as $r) {
    $no_reg      = simba_format_no_registrasi((int)$r['id_pendaftaran'], $r['tanggal_daftar'] ?? null);
    $universitas = trim((string)($r['daftar_universitas'] ?: ($r['profil_universitas'] ?? '')));
    $semester    = $r['semester'] ?: ($r['profil_semester'] ?? '');
    $no_hp       = trim((string)($r['no_hp'] ?: ($r['profil_no_hp'] ?? '')));
    $tgl_daftar  = !empty($r['tanggal_daftar']) ? date('Y-m-d H:i', strtotime($r['tanggal_daftar'])) : '-';
    $tgl_verif   = !empty($r['updated_at']) ? date('Y-m-d H:i', strtotime($r['updated_at'])) : $tgl_daftar;

    fputcsv($output, simba_sanitize_csv_row([
        $no++,
        $no_reg,
        $r['nama_lengkap'] ?? '-',
        $r['email'] ?? '-',
        $r['nim'] ?: '-',
        $universitas !== '' ? $universitas : '-',
        $r['jenjang'] ?: '-',
        $r['jurusan'] ?: '-',
        $semester !== '' && $semester !== null ? 'Semester ' . $semester : '-',
        $no_hp !== '' ? $no_hp : '-',
        isset($r['ipk']) && $r['ipk'] !== null ? number_format((float)$r['ipk'], 2, '.', '') : '-',
        $r['nama_beasiswa'] ?? '-',
        $r['penyelenggara'] ?? 'SIMBA Foundation',
        $tgl_daftar,
        $tgl_verif,
        $r['catatan_admin'] ?: '-'
    ]));
}

fclose($output);
exit;
?>
