<?php
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

simba_ensure_verifikasi_schema($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw_role = strtolower(trim($_POST['role'] ?? 'pendaftar'));
    // Hanya izinkan 'pendaftar' atau 'provider'; tolak/fallback ke 'pendaftar' jika ada yang mengirim 'admin'
    $role     = ($raw_role === 'provider') ? 'provider' : 'pendaftar';
    $err_base = $role === 'provider' ? '../pages/register.php?role=provider&error=' : '../pages/register.php?error=';

    $nama     = trim($_POST['nama_lengkap'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $nim      = trim($_POST['nim'] ?? '');
    $jenjang  = trim($_POST['jenjang'] ?? '');
    $jurusan  = trim($_POST['jurusan'] ?? '');

    // Field khusus Provider Beasiswa
    $nama_instansi  = trim($_POST['nama_instansi'] ?? '');
    $jenis_instansi = trim($_POST['jenis_instansi'] ?? '');

    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: " . $err_base . urlencode("Nama lengkap dan format email harus valid."));
        exit;
    }

    if (strlen($password) < 6) {
        header("Location: " . $err_base . urlencode("Kata sandi minimal 6 karakter."));
        exit;
    }

    if ($role === 'provider' && ($nama_instansi === '' || $jenis_instansi === '')) {
        header("Location: " . $err_base . urlencode("Nama resmi instansi dan jenis instansi wajib diisi untuk akun Provider."));
        exit;
    }

    // Cek apakah email sudah terdaftar
    $cek = mysqli_prepare($conn, "SELECT id_user FROM users WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($cek, "s", $email);
    mysqli_stmt_execute($cek);
    mysqli_stmt_store_result($cek);

    if (mysqli_stmt_num_rows($cek) > 0) {
        header("Location: " . $err_base . urlencode("Email sudah terdaftar"));
        exit;
    }

    // Enkripsi password dan simpan akun sesuai peran ('pendaftar' atau 'provider')
    $hash = password_hash($password, PASSWORD_DEFAULT);

    if ($role === 'provider') {
        mysqli_begin_transaction($conn);
        try {
            $stmt = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, email, password, role) VALUES (?, ?, ?, 'provider')");
            if (!$stmt) {
                throw new RuntimeException("Gagal menyiapkan penyimpanan akun provider.");
            }
            mysqli_stmt_bind_param($stmt, "sss", $nama, $email, $hash);
            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException("Gagal menyimpan akun provider.");
            }

            $new_user_id = (int) mysqli_insert_id($conn);

            $stmt_prof = mysqli_prepare($conn, "
                INSERT INTO provider_profiles (id_user, nama_instansi, jenis_instansi, nama_pic, email_resmi)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    nama_instansi = VALUES(nama_instansi),
                    jenis_instansi = VALUES(jenis_instansi),
                    nama_pic = VALUES(nama_pic),
                    email_resmi = VALUES(email_resmi)
            ");
            if (!$stmt_prof) {
                throw new RuntimeException("Gagal menyiapkan profil awal provider.");
            }
            mysqli_stmt_bind_param($stmt_prof, "issss", $new_user_id, $nama_instansi, $jenis_instansi, $nama, $email);
            if (!mysqli_stmt_execute($stmt_prof)) {
                throw new RuntimeException("Gagal menyimpan profil awal instansi.");
            }

            mysqli_commit($conn);
            header("Location: ../pages/login.php?success=" . urlencode("Registrasi akun Provider berhasil! Silakan login lalu lengkapi profil & dokumen legalitas instansi."));
            exit;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            header("Location: " . $err_base . urlencode("Gagal mendaftarkan akun provider. Silakan coba lagi."));
            exit;
        }
    }

    $nim_val     = $nim !== '' ? $nim : null;
    $jenjang_val = $jenjang !== '' ? $jenjang : null;
    $jurusan_val = $jurusan !== '' ? $jurusan : null;

    $stmt = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, email, password, role, nim, jenjang, jurusan) VALUES (?, ?, ?, 'pendaftar', ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssssss", $nama, $email, $hash, $nim_val, $jenjang_val, $jurusan_val);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: ../pages/login.php?success=" . urlencode("Registrasi berhasil, silakan login"));
    } else {
        header("Location: " . $err_base . urlencode("Gagal mendaftar"));
    }
    exit;
}

header("Location: ../pages/register.php");
exit;
?>
