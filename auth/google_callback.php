<?php
// auth/google_callback.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/koneksi.php';
require_once '../config/google_oauth.php';

// 1. Validasi Kode Otorisasi dari Google
if (!isset($_GET['code'])) {
    header("Location: ../pages/login.php?error=" . urlencode("Login Google dibatalkan atau tidak ada kode otorisasi."));
    exit;
}

// Cek validasi state jika session tersedia
if (isset($_SESSION['oauth_state']) && isset($_GET['state']) && $_GET['state'] !== $_SESSION['oauth_state']) {
    header("Location: ../pages/login.php?error=" . urlencode("Sesi login Google kedaluwarsa. Silakan coba klik tombol login lagi."));
    exit;
}
unset($_SESSION['oauth_state']);

$code = $_GET['code'];

// 2. Fungsi Helper HTTP Request (Aman di macOS MAMP, Windows Laragon/XAMPP, dan Linux)
function send_http_request($method, $url, $headers = [], $body = null) {
    // Di macOS MAMP php-cgi, libcurl/stream di child process hasil fork() bisa memicu
    // crash Objective-C (NSPlaceholderString) jika OBJC_DISABLE_INITIALIZE_FORK_SAFETY belum aktif.
    // Menjalankan /usr/bin/curl via proc_open membuat proses baru (execve) yang kebal fork-crash.
    if (PHP_OS_FAMILY === 'Darwin' && PHP_VERSION_ID >= 70400 && function_exists('proc_open') && is_executable('/usr/bin/curl')) {
        $cmd = ['/usr/bin/curl', '-sS', '--max-time', '15', '-X', $method, '-A', 'SIMBA-PHP'];
        foreach ($headers as $header) {
            $cmd[] = '-H';
            $cmd[] = $header;
        }
        if ($body !== null) {
            $cmd[] = '--data-binary';
            $cmd[] = '@-';
        }
        $cmd[] = $url;

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = @proc_open($cmd, $descriptors, $pipes);
        if (is_resource($proc)) {
            if ($body !== null) {
                fwrite($pipes[0], $body);
            }
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exit_code = proc_close($proc);
            if ($exit_code === 0 && $stdout !== false && $stdout !== '') {
                return $stdout;
            }
        }
    }

    $http_opts = [
        'header'        => implode("\r\n", array_merge($headers, ['User-Agent: SIMBA-PHP'])) . "\r\n",
        'method'        => $method,
        'ignore_errors' => true,
        'timeout'       => 15
    ];
    if ($body !== null) {
        $http_opts['content'] = $body;
    }

    $context = stream_context_create([
        'http' => $http_opts,
        'ssl'  => [
            'verify_peer'      => false,
            'verify_peer_name' => false
        ]
    ]);
    $response = @file_get_contents($url, false, $context);

    // Fallback ke ekstensi cURL (hindari di macOS jika fork-safety belum dinonaktifkan agar php-cgi tidak crash 500)
    $can_use_curl_ext = (PHP_OS_FAMILY !== 'Darwin' || getenv('OBJC_DISABLE_INITIALIZE_FORK_SAFETY') === 'YES');
    if ($response === false && $can_use_curl_ext && function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge($headers, ['User-Agent: SIMBA-PHP']));
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body ?? '');
        }
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $response = curl_exec($ch);
        curl_close($ch);
    }

    return $response;
}

function send_http_post($url, $data) {
    $content = http_build_query($data);
    $headers = [
        'Content-Type: application/x-www-form-urlencoded',
        'Content-Length: ' . strlen($content),
    ];
    return send_http_request('POST', $url, $headers, $content);
}

function send_http_get($url, $accessToken) {
    $headers = [
        'Authorization: Bearer ' . $accessToken,
    ];
    return send_http_request('GET', $url, $headers);
}

// 3. Tukar Code dengan Access Token
$post_fields = [
    'code'          => $code,
    'client_id'     => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri'  => GOOGLE_REDIRECT_URI,
    'grant_type'    => 'authorization_code'
];

$token_raw = send_http_post(GOOGLE_TOKEN_URL, $post_fields);
$token_data = json_decode($token_raw, true);

if (!isset($token_data['access_token'])) {
    $error_detail = $token_data['error_description'] ?? ($token_data['error'] ?? 'Gagal memperoleh access token dari Google.');
    header("Location: ../pages/login.php?error=" . urlencode($error_detail));
    exit;
}

// 4. Ambil Profil Pengguna dari Google
$profile_raw = send_http_get(GOOGLE_USERINFO_URL, $token_data['access_token']);
$user_google = json_decode($profile_raw, true);

$google_id = $user_google['sub'] ?? null;
$email     = $user_google['email'] ?? null;
$nama      = $user_google['name'] ?? 'Pendaftar Google';

if (!$email) {
    header("Location: ../pages/login.php?error=" . urlencode("Email Google tidak dapat diakses."));
    exit;
}

// 5. Cek struktur tabel users (apakah sudah ada kolom google_id)
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'google_id'");
$has_google_id = ($check_col && mysqli_num_rows($check_col) > 0);

// Cek apakah user sudah terdaftar di database SIMBA
$stmt = mysqli_prepare($conn, "SELECT id_user, nama_lengkap, role FROM users WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if ($user) {
    // Pengguna sudah ada: update google_id jika belum tersimpan
    if ($has_google_id && $google_id) {
        $update = mysqli_prepare($conn, "UPDATE users SET google_id = ? WHERE id_user = ?");
        mysqli_stmt_bind_param($update, "si", $google_id, $user['id_user']);
        mysqli_stmt_execute($update);
    }
    $id_user = $user['id_user'];
    $role    = $user['role'];
    $nama    = $user['nama_lengkap'];
} else {
    // Pengguna baru: daftarkan akun baru otomatis sebagai 'pendaftar'
    $dummy_pass = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);

    if ($has_google_id) {
        $insert = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, email, password, google_id, role) VALUES (?, ?, ?, ?, 'pendaftar')");
        mysqli_stmt_bind_param($insert, "ssss", $nama, $email, $dummy_pass, $google_id);
    } else {
        $insert = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, email, password, role) VALUES (?, ?, ?, 'pendaftar')");
        mysqli_stmt_bind_param($insert, "sss", $nama, $email, $dummy_pass);
    }

    if (!mysqli_stmt_execute($insert)) {
        header("Location: ../pages/register.php?error=" . urlencode("Gagal mendaftarkan akun baru melalui Google ke database."));
        exit;
    }

    $id_user = mysqli_insert_id($conn);
    $role    = 'pendaftar';
}

// 6. Inisialisasi Session Login SIMBA
$_SESSION['id_user'] = $id_user;
$_SESSION['nama']    = $nama;
$_SESSION['role']    = $role;

// 7. Arahkan pengguna ke halaman dasbor sesuai 3 aktor SIMBA
if ($role === 'admin') {
    header("Location: ../pages/dashboard_admin.php");
} elseif ($role === 'provider') {
    header("Location: ../pages/dashboard_provider.php");
} else {
    header("Location: ../pages/dashboard_pendaftar.php");
}
exit;
?>
