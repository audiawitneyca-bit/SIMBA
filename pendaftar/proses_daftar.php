<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'pendaftar') {
    header("Location: ../pages/login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

/**
 * Validasi dan simpan dokumen syarat (KTM / Transkrip / Pendukung) dengan batas maksimal 2MB.
 * Hanya menerima format PDF, JPG, JPEG, atau PNG.
 */
function simba_upload_dokumen($field, $subdir, $id_user, $label, $required = true) {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            return ['ok' => false, 'error' => "Dokumen $label wajib diunggah."];
        }
        return ['ok' => true, 'path' => null];
    }

    $file = $_FILES[$field];
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => "Ukuran file $label melebihi batas maksimal 2 MB."];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => "Terjadi kesalahan saat mengunggah $label (kode: {$file['error']})."];
    }

    $max_bytes = 2 * 1024 * 1024; // 2 MB
    if ($file['size'] <= 0 || $file['size'] > $max_bytes) {
        return ['ok' => false, 'error' => "Ukuran file $label tidak boleh melebihi 2 MB."];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_ext = ['pdf', 'jpg', 'jpeg', 'png'];
    if (!in_array($ext, $allowed_ext, true)) {
        return ['ok' => false, 'error' => "Format $label tidak didukung (.{$ext}). Gunakan PDF, JPG, atau PNG."];
    }

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        $allowed_mime = ['application/pdf', 'image/jpeg', 'image/png', 'application/x-pdf'];
        if ($mime && !in_array($mime, $allowed_mime, true)) {
            return ['ok' => false, 'error' => "Tipe konten file $label tidak valid ($mime). Gunakan PDF, JPG, atau PNG."];
        }
    }

    $dest_dir = dirname(__DIR__) . '/uploads/' . $subdir;
    if (!is_dir($dest_dir) && !mkdir($dest_dir, 0755, true)) {
        return ['ok' => false, 'error' => "Gagal menyiapkan folder penyimpanan dokumen $label."];
    }

    $safe_name = $subdir . '_u' . $id_user . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest_path = $dest_dir . '/' . $safe_name;

    if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
        return ['ok' => false, 'error' => "Gagal menyimpan dokumen $label ke server."];
    }

    return ['ok' => true, 'path' => 'uploads/' . $subdir . '/' . $safe_name];
}

/**
 * Sinkronkan data biodata akademik terbaru yang dikirim dari halaman penuh pendaftaran ke profil user.
 */
function simba_sync_profil_user(mysqli $conn, int $id_user, array $post, float $ipk): void {
    $nama_lengkap = trim($post['nama_lengkap'] ?? '');
    $nim          = trim($post['nim'] ?? '');
    $universitas  = trim($post['universitas'] ?? '');
    $jenjang      = trim($post['jenjang'] ?? '');
    $jurusan      = trim($post['jurusan'] ?? '');
    $semester_raw = isset($post['semester']) && $post['semester'] !== '' ? (int) $post['semester'] : null;
    $no_hp        = trim($post['no_hp'] ?? '');

    if ($nama_lengkap === '' && $nim === '' && $universitas === '' && $jenjang === '' && $jurusan === '' && $semester_raw === null && $no_hp === '') {
        return;
    }

    $q_cur = mysqli_prepare($conn, "SELECT nama_lengkap, nim, universitas, jenjang, jurusan, semester, no_hp FROM users WHERE id_user = ?");
    mysqli_stmt_bind_param($q_cur, "i", $id_user);
    mysqli_stmt_execute($q_cur);
    $cur = mysqli_fetch_assoc(mysqli_stmt_get_result($q_cur));
    if (!$cur) {
        return;
    }

    $new_nama        = $nama_lengkap !== '' ? $nama_lengkap : $cur['nama_lengkap'];
    $new_nim         = $nim !== '' ? $nim : $cur['nim'];
    $new_universitas = $universitas !== '' ? $universitas : ($cur['universitas'] ?? null);
    $new_jenjang     = $jenjang !== '' ? $jenjang : $cur['jenjang'];
    $new_jurusan     = $jurusan !== '' ? $jurusan : $cur['jurusan'];
    $new_semester    = ($semester_raw !== null && $semester_raw >= 1 && $semester_raw <= 14) ? $semester_raw : $cur['semester'];
    $new_no_hp       = $no_hp !== '' ? $no_hp : $cur['no_hp'];

    $upd_u = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, nim = ?, universitas = ?, jenjang = ?, jurusan = ?, ipk = ?, semester = ?, no_hp = ? WHERE id_user = ?");
    mysqli_stmt_bind_param($upd_u, "sssssdisi", $new_nama, $new_nim, $new_universitas, $new_jenjang, $new_jurusan, $ipk, $new_semester, $new_no_hp, $id_user);
    if (@mysqli_stmt_execute($upd_u)) {
        $_SESSION['nama'] = $new_nama;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_user          = (int) $_SESSION['id_user'];
    $ipk              = (float) ($_POST['ipk'] ?? 0);
    $semester_val     = (isset($_POST['semester']) && $_POST['semester'] !== '') ? (int) $_POST['semester'] : null;
    $no_hp_raw        = trim($_POST['no_hp'] ?? '');
    $no_hp_val        = $no_hp_raw !== '' ? $no_hp_raw : null;
    $univ_raw         = trim($_POST['universitas'] ?? '');
    $univ_val         = $univ_raw !== '' ? $univ_raw : null;
    $alasan_mendaftar = trim($_POST['alasan_mendaftar'] ?? '');
    $revisi_id        = isset($_POST['revisi_id']) ? (int) $_POST['revisi_id'] : 0;
    $id_beasiswa      = (int) ($_POST['id_beasiswa'] ?? 0);

    $error_redirect = $revisi_id > 0
        ? "../pages/daftar_beasiswa.php?revisi=" . $revisi_id
        : ($id_beasiswa > 0 ? "../pages/daftar_beasiswa.php?id=" . $id_beasiswa : "../pages/dashboard_pendaftar.php");

    if ($ipk < 0 || $ipk > 4.0) {
        header("Location: " . $error_redirect . (str_contains($error_redirect, '?') ? '&' : '?') . "error=" . urlencode("Nilai IPK harus di antara 0.00 sampai 4.00."));
        exit;
    }

    if ($semester_val !== null && ($semester_val < 1 || $semester_val > 14)) {
        header("Location: " . $error_redirect . (str_contains($error_redirect, '?') ? '&' : '?') . "error=" . urlencode("Semester harus di antara 1 sampai 14."));
        exit;
    }

    // Mode 1: Kirim ulang / Perbaikan Berkas (Revisi)
    if ($revisi_id > 0) {
        $q_old = mysqli_prepare($conn, "SELECT id_pendaftaran, id_beasiswa, file_ktm, file_transkrip, file_pendukung, status_ktm, status_transkrip, semester, no_hp, universitas, status, tahap_verifikasi FROM pendaftaran WHERE id_pendaftaran = ? AND id_user = ?");
        mysqli_stmt_bind_param($q_old, "ii", $revisi_id, $id_user);
        mysqli_stmt_execute($q_old);
        $res_old = mysqli_stmt_get_result($q_old);
        $old     = mysqli_fetch_assoc($res_old);

        if (!$old || strtolower($old['status']) !== 'revisi') {
            header("Location: ../pages/dashboard_pendaftar.php?error=" . urlencode("Data pengajuan tidak ditemukan atau tidak berstatus revisi."));
            exit;
        }

        $up_ktm = simba_upload_dokumen('file_ktm', 'ktm', $id_user, 'KTM', false);
        if (!$up_ktm['ok']) {
            header("Location: ../pages/daftar_beasiswa.php?revisi=" . $revisi_id . "&error=" . urlencode($up_ktm['error']));
            exit;
        }

        $up_transkrip = simba_upload_dokumen('file_transkrip', 'transkrip', $id_user, 'Transkrip Nilai', false);
        if (!$up_transkrip['ok']) {
            header("Location: ../pages/daftar_beasiswa.php?revisi=" . $revisi_id . "&error=" . urlencode($up_transkrip['error']));
            exit;
        }

        $up_pendukung = simba_upload_dokumen('file_pendukung', 'pendukung', $id_user, 'Dokumen Pendukung', false);
        if (!$up_pendukung['ok']) {
            header("Location: ../pages/daftar_beasiswa.php?revisi=" . $revisi_id . "&error=" . urlencode($up_pendukung['error']));
            exit;
        }

        $new_ktm       = $up_ktm['path'] ?? $old['file_ktm'];
        $new_transkrip = $up_transkrip['path'] ?? $old['file_transkrip'];
        $new_pendukung = $up_pendukung['path'] ?? ($old['file_pendukung'] ?? null);
        $new_semester  = $semester_val ?? ($old['semester'] ?? null);
        $new_no_hp     = $no_hp_val ?? ($old['no_hp'] ?? null);
        $new_univ      = $univ_val ?? ($old['universitas'] ?? null);

        // Reset status screening dokumen yang diunggah ulang atau sebelumnya perlu revisi/tidak valid
        $new_status_ktm = ($up_ktm['path'] !== null || in_array(strtolower($old['status_ktm'] ?? ''), ['revisi', 'tidak_valid'], true))
            ? 'menunggu'
            : ($old['status_ktm'] ?? 'menunggu');
        $new_status_transkrip = ($up_transkrip['path'] !== null || in_array(strtolower($old['status_transkrip'] ?? ''), ['revisi', 'tidak_valid'], true))
            ? 'menunggu'
            : ($old['status_transkrip'] ?? 'menunggu');

        // Pertahankan tahap custom provider bila tersedia, jika tidak gunakan tahap 'screening' standar
        $revisi_stages = simba_get_beasiswa_tahap($conn, (int) $old['id_beasiswa']);
        $tahap_revisi  = 'screening';
        if (count($revisi_stages) > 0) {
            $valid_keys = array_map(fn($s) => 'tahap_' . (int) $s['id_tahap'], $revisi_stages);
            $old_t      = trim((string) ($old['tahap_verifikasi'] ?? ''));
            if (in_array($old_t, $valid_keys, true)) {
                $tahap_revisi = $old_t;
            } elseif (in_array('tahap_' . $old_t, $valid_keys, true)) {
                $tahap_revisi = 'tahap_' . $old_t;
            } else {
                $tahap_revisi = $valid_keys[0];
            }
        }

        $upd = mysqli_prepare($conn, "UPDATE pendaftaran SET ipk = ?, semester = ?, no_hp = ?, universitas = ?, alasan_mendaftar = ?, file_ktm = ?, file_transkrip = ?, file_pendukung = ?, status_ktm = ?, status_transkrip = ?, status = 'menunggu', tahap_verifikasi = ? WHERE id_pendaftaran = ? AND id_user = ?");
        mysqli_stmt_bind_param($upd, "disssssssssii", $ipk, $new_semester, $new_no_hp, $new_univ, $alasan_mendaftar, $new_ktm, $new_transkrip, $new_pendukung, $new_status_ktm, $new_status_transkrip, $tahap_revisi, $revisi_id, $id_user);

        if (mysqli_stmt_execute($upd)) {
            simba_sync_profil_user($conn, $id_user, $_POST, $ipk);
            header("Location: ../pages/monitoring_status.php?id=" . $revisi_id . "&sukses=revisi");
        } else {
            header("Location: ../pages/daftar_beasiswa.php?revisi=" . $revisi_id . "&error=" . urlencode("Gagal mengirim perbaikan berkas."));
        }
        exit;
    }

    // Mode 2: Pengajuan Pendaftaran Baru
    if ($id_beasiswa <= 0) {
        header("Location: ../pages/dashboard_pendaftar.php?error=" . urlencode("Program beasiswa tidak valid."));
        exit;
    }

    // Pastikan program beasiswa sudah disetujui Admin SIMBA, aktif, dan masih dalam tenggat waktu
    $q_b = mysqli_prepare($conn, "SELECT nama_beasiswa, kuota, deadline, status, status_review FROM beasiswa WHERE id_beasiswa = ?");
    mysqli_stmt_bind_param($q_b, "i", $id_beasiswa);
    mysqli_stmt_execute($q_b);
    $res_b = mysqli_stmt_get_result($q_b);
    $beasiswa = mysqli_fetch_assoc($res_b);

    if (!$beasiswa) {
        header("Location: ../pages/dashboard_pendaftar.php?error=" . urlencode("Program beasiswa tidak ditemukan."));
        exit;
    }
    $status_review = strtolower(trim((string) ($beasiswa['status_review'] ?? 'disetujui')));
    if ($status_review !== 'disetujui') {
        header("Location: ../pages/dashboard_pendaftar.php?error=" . urlencode("Maaf, program beasiswa ini belum disetujui Admin SIMBA sehingga belum dapat didaftari."));
        exit;
    }
    if (!empty($beasiswa['status']) && strtolower($beasiswa['status']) !== 'aktif') {
        header("Location: ../pages/dashboard_pendaftar.php?error=" . urlencode("Maaf, program beasiswa ini sedang ditutup."));
        exit;
    }
    if (!empty($beasiswa['deadline']) && $beasiswa['deadline'] < date('Y-m-d')) {
        header("Location: ../pages/dashboard_pendaftar.php?error=" . urlencode("Maaf, batas pendaftaran program beasiswa ini sudah berakhir."));
        exit;
    }

    // Validasi defensif batas kuota penerima program beasiswa
    if ((int) ($beasiswa['kuota'] ?? 0) > 0 && simba_get_sisa_kuota($conn, $id_beasiswa) <= 0) {
        header("Location: ../pages/dashboard_pendaftar.php?error=" . urlencode("Maaf, kuota penerima untuk program beasiswa ini sudah penuh."));
        exit;
    }

    // Cek agar tidak mendaftar dua kali di beasiswa yang sama
    $cek = mysqli_prepare($conn, "SELECT id_pendaftaran FROM pendaftaran WHERE id_user = ? AND id_beasiswa = ?");
    mysqli_stmt_bind_param($cek, "ii", $id_user, $id_beasiswa);
    mysqli_stmt_execute($cek);
    mysqli_stmt_store_result($cek);

    if (mysqli_stmt_num_rows($cek) > 0) {
        header("Location: ../pages/dashboard_pendaftar.php?error=" . urlencode("Kamu sudah mendaftar di beasiswa ini"));
        exit;
    }

    if ($alasan_mendaftar === '' || mb_strlen($alasan_mendaftar) < 10) {
        header("Location: ../pages/daftar_beasiswa.php?id=" . $id_beasiswa . "&error=" . urlencode("Alasan / motivasi mendaftar wajib diisi dengan jelas."));
        exit;
    }

    // Unggah dokumen syarat (KTM, Transkrip Nilai, dan Dokumen Pendukung opsional)
    $up_ktm = simba_upload_dokumen('file_ktm', 'ktm', $id_user, 'KTM', true);
    if (!$up_ktm['ok']) {
        header("Location: ../pages/daftar_beasiswa.php?id=" . $id_beasiswa . "&error=" . urlencode($up_ktm['error']));
        exit;
    }

    $up_transkrip = simba_upload_dokumen('file_transkrip', 'transkrip', $id_user, 'Transkrip Nilai', true);
    if (!$up_transkrip['ok']) {
        if (!empty($up_ktm['path']) && file_exists(dirname(__DIR__) . '/' . $up_ktm['path'])) {
            @unlink(dirname(__DIR__) . '/' . $up_ktm['path']);
        }
        header("Location: ../pages/daftar_beasiswa.php?id=" . $id_beasiswa . "&error=" . urlencode($up_transkrip['error']));
        exit;
    }

    $up_pendukung = simba_upload_dokumen('file_pendukung', 'pendukung', $id_user, 'Dokumen Pendukung', false);
    if (!$up_pendukung['ok']) {
        if (!empty($up_ktm['path']) && file_exists(dirname(__DIR__) . '/' . $up_ktm['path'])) {
            @unlink(dirname(__DIR__) . '/' . $up_ktm['path']);
        }
        if (!empty($up_transkrip['path']) && file_exists(dirname(__DIR__) . '/' . $up_transkrip['path'])) {
            @unlink(dirname(__DIR__) . '/' . $up_transkrip['path']);
        }
        header("Location: ../pages/daftar_beasiswa.php?id=" . $id_beasiswa . "&error=" . urlencode($up_pendukung['error']));
        exit;
    }

    $path_ktm       = $up_ktm['path'];
    $path_transkrip = $up_transkrip['path'];
    $path_pendukung = $up_pendukung['path'];

    // Tentukan tahap awal: gunakan custom tahap pertama dari beasiswa_tahap jika tersedia, else 'screening'
    $custom_stages = simba_get_beasiswa_tahap($conn, $id_beasiswa);
    $tahap_awal    = count($custom_stages) > 0
        ? ('tahap_' . (int) $custom_stages[0]['id_tahap'])
        : 'screening';

    // Simpan pendaftaran dengan status awal 'menunggu' dan tahap awal yang sesuai
    $stmt = mysqli_prepare($conn, "INSERT INTO pendaftaran (id_user, id_beasiswa, ipk, semester, no_hp, universitas, alasan_mendaftar, file_ktm, file_transkrip, file_pendukung, status_ktm, status_transkrip, status, tahap_verifikasi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu', 'menunggu', 'menunggu', ?)");
    mysqli_stmt_bind_param($stmt, "iidisssssss", $id_user, $id_beasiswa, $ipk, $semester_val, $no_hp_val, $univ_val, $alasan_mendaftar, $path_ktm, $path_transkrip, $path_pendukung, $tahap_awal);

    if (mysqli_stmt_execute($stmt)) {
        $new_id = mysqli_insert_id($conn);
        simba_sync_profil_user($conn, $id_user, $_POST, $ipk);
        header("Location: ../pages/monitoring_status.php?id=" . $new_id . "&sukses=1");
    } else {
        header("Location: ../pages/daftar_beasiswa.php?id=" . $id_beasiswa . "&error=" . urlencode("Gagal mengirim pendaftaran."));
    }
    exit;
}

header("Location: ../pages/dashboard_pendaftar.php");
exit;
?>
