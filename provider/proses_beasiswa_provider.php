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

$id_provider = (int) $_SESSION['id_user'];

// Gate Anti-SCAM: Instansi WAJIB sudah melengkapi profil & di-ACC Admin SIMBA sebelum boleh mengelola/mengajukan beasiswa
$verif_instansi = simba_get_provider_verifikasi_status($conn, $id_provider);
if (!$verif_instansi['is_verified']) {
    header("Location: ../pages/dashboard_provider.php?error=" . urlencode($verif_instansi['message']));
    exit;
}

// 1. Proses Hapus Program Beasiswa milik Provider (GET ?hapus=<id_beasiswa>)
if (isset($_GET['hapus'])) {
    $id_beasiswa = (int) $_GET['hapus'];
    if ($id_beasiswa <= 0) {
        header("Location: ../pages/kelola_beasiswa_provider.php?error=" . urlencode("ID program beasiswa tidak valid."));
        exit;
    }

    // Verifikasi kepemilikan provider
    $stmt_cek = mysqli_prepare($conn, "SELECT id_beasiswa, nama_beasiswa FROM beasiswa WHERE id_beasiswa = ? AND id_provider = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_cek, "ii", $id_beasiswa, $id_provider);
    mysqli_stmt_execute($stmt_cek);
    $owned = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek));

    if (!$owned) {
        header("Location: ../pages/kelola_beasiswa_provider.php?error=" . urlencode("Program beasiswa tidak ditemukan atau bukan milik akun instansi Anda."));
        exit;
    }

    mysqli_begin_transaction($conn);
    try {
        $stmt_del_t = mysqli_prepare($conn, "DELETE FROM beasiswa_tahap WHERE id_beasiswa = ?");
        mysqli_stmt_bind_param($stmt_del_t, "i", $id_beasiswa);
        mysqli_stmt_execute($stmt_del_t);

        $stmt_del_b = mysqli_prepare($conn, "DELETE FROM beasiswa WHERE id_beasiswa = ? AND id_provider = ?");
        mysqli_stmt_bind_param($stmt_del_b, "ii", $id_beasiswa, $id_provider);
        mysqli_stmt_execute($stmt_del_b);

        mysqli_commit($conn);
        header("Location: ../pages/kelola_beasiswa_provider.php?success=" . urlencode("Program \"" . $owned['nama_beasiswa'] . "\" berhasil dihapus."));
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        header("Location: ../pages/kelola_beasiswa_provider.php?error=" . urlencode("Gagal menghapus program beasiswa."));
    }
    exit;
}

// 2. Proses Pengajuan Program Beasiswa Baru + Custom Tahapan (POST ajukan)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajukan'])) {
    // Aturan bisnis SIMBA: 1 Instansi (Provider) maksimal 1 program beasiswa aktif/diajukan
    if (simba_count_provider_active_beasiswa($conn, $id_provider) >= 1) {
        header("Location: ../pages/kelola_beasiswa_provider.php?error=" . urlencode("Batas 1 Instansi = 1 Program Beasiswa: Instansi Anda sudah memiliki 1 program aktif/menunggu review. Hapus program lama terlebih dahulu jika ingin mengajukan program baru."));
        exit;
    }

    // Validasi Anti-SCAM sisi server: seluruh profil wajib & dokumen legalitas harus sudah lengkap
    $profil = simba_get_provider_profile($conn, $id_provider);
    $check  = simba_validate_provider_anti_scam($profil);

    if (!$check['complete']) {
        $kurang = implode(', ', array_slice($check['missing'], 0, 4));
        $suffix = count($check['missing']) > 4 ? ', dll.' : '';
        header("Location: ../pages/kelola_beasiswa_provider.php?error=" . urlencode("Pengajuan ditolak (Anti-SCAM): Lengkapi Profil & Legalitas Instansi terlebih dahulu ({$kurang}{$suffix})."));
        exit;
    }

    $nama_beasiswa = trim($_POST['nama_beasiswa'] ?? '');
    $benefit       = trim($_POST['benefit'] ?? '');
    $deskripsi     = trim($_POST['deskripsi'] ?? '');
    $persyaratan   = trim($_POST['persyaratan'] ?? '');
    $jenjang       = trim($_POST['jenjang'] ?? 'S1 / D3');
    $jurusan       = trim($_POST['jurusan'] ?? 'Semua Jurusan');
    $kuota         = (int) ($_POST['kuota'] ?? 0);
    $deadline      = trim($_POST['deadline'] ?? '');

    if ($nama_beasiswa === '' || $benefit === '' || $deskripsi === '' || $kuota <= 0 || $deadline === '') {
        header("Location: ../pages/kelola_beasiswa_provider.php?error=" . urlencode("Nama program, benefit, deskripsi, kuota minimal 1, dan deadline wajib diisi."));
        exit;
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) {
        header("Location: ../pages/kelola_beasiswa_provider.php?error=" . urlencode("Format tanggal batas akhir pendaftaran tidak valid."));
        exit;
    }

    if ($jenjang === '') $jenjang = 'S1 / D3';
    if ($jurusan === '') $jurusan = 'Semua Jurusan';

    // Validasi custom tahapan (minimal 2 tahap)
    $raw_nama      = isset($_POST['tahap_nama']) && is_array($_POST['tahap_nama']) ? $_POST['tahap_nama'] : [];
    $raw_jadwal    = isset($_POST['tahap_jadwal']) && is_array($_POST['tahap_jadwal']) ? $_POST['tahap_jadwal'] : [];
    $raw_deskripsi = isset($_POST['tahap_deskripsi']) && is_array($_POST['tahap_deskripsi']) ? $_POST['tahap_deskripsi'] : [];

    $clean_stages = [];
    foreach ($raw_nama as $idx => $nm) {
        $nm_clean = trim((string) $nm);
        if ($nm_clean === '') {
            continue;
        }
        $jd_clean = trim((string) ($raw_jadwal[$idx] ?? ''));
        $ds_clean = trim((string) ($raw_deskripsi[$idx] ?? ''));
        $clean_stages[] = [
            'nama_tahap'      => $nm_clean,
            'jadwal'          => $jd_clean !== '' ? $jd_clean : null,
            'deskripsi_tahap' => $ds_clean !== '' ? $ds_clean : null,
        ];
    }

    if (count($clean_stages) < 2) {
        header("Location: ../pages/kelola_beasiswa_provider.php?error=" . urlencode("Minimal harus menyusun 2 rangkaian tahapan seleksi custom."));
        exit;
    }

    $penyelenggara   = trim((string) ($profil['nama_instansi'] ?? ''));
    $persyaratan_val = $persyaratan !== '' ? $persyaratan : null;
    $is_unggulan_val = (strtolower(trim((string) ($profil['paket_aktif'] ?? ''))) === 'unggulan') ? 1 : 0;

    mysqli_begin_transaction($conn);
    try {
        $stmt_b = mysqli_prepare($conn, "
            INSERT INTO beasiswa (
                id_provider, nama_beasiswa, penyelenggara, benefit, deskripsi,
                persyaratan, jenjang, jurusan, kuota, deadline, status, status_review, is_unggulan
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Aktif', 'menunggu_review', ?)
        ");
        if (!$stmt_b) {
            throw new RuntimeException("Gagal menyiapkan penyimpanan program beasiswa.");
        }

        mysqli_stmt_bind_param(
            $stmt_b,
            "isssssssisi",
            $id_provider,
            $nama_beasiswa,
            $penyelenggara,
            $benefit,
            $deskripsi,
            $persyaratan_val,
            $jenjang,
            $jurusan,
            $kuota,
            $deadline,
            $is_unggulan_val
        );
        if (!mysqli_stmt_execute($stmt_b)) {
            throw new RuntimeException("Gagal menyimpan program beasiswa.");
        }

        $new_beasiswa_id = (int) mysqli_insert_id($conn);

        $stmt_t = mysqli_prepare($conn, "
            INSERT INTO beasiswa_tahap (id_beasiswa, urutan, nama_tahap, jadwal, deskripsi_tahap)
            VALUES (?, ?, ?, ?, ?)
        ");
        if (!$stmt_t) {
            throw new RuntimeException("Gagal menyiapkan penyimpanan tahapan custom.");
        }

        $urutan = 1;
        foreach ($clean_stages as $st) {
            $nm_t = $st['nama_tahap'];
            $jd_t = $st['jadwal'];
            $ds_t = $st['deskripsi_tahap'];
            mysqli_stmt_bind_param($stmt_t, "iisss", $new_beasiswa_id, $urutan, $nm_t, $jd_t, $ds_t);
            if (!mysqli_stmt_execute($stmt_t)) {
                throw new RuntimeException("Gagal menyimpan tahap custom ke-{$urutan}.");
            }
            $urutan++;
        }

        mysqli_commit($conn);
        header("Location: ../pages/kelola_beasiswa_provider.php?success=" . urlencode("Program \"" . $nama_beasiswa . "\" beserta " . count($clean_stages) . " tahapan custom berhasil diajukan dan menunggu review Admin SIMBA."));
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        header("Location: ../pages/kelola_beasiswa_provider.php?error=" . urlencode("Gagal mengajukan program beasiswa. Silakan coba lagi."));
    }
    exit;
}

header("Location: ../pages/kelola_beasiswa_provider.php");
exit;
?>
