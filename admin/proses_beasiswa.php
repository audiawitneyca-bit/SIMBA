<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/tahap_helper.php';

// Proteksi hanya untuk admin
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit;
}

simba_ensure_verifikasi_schema($conn);

// 1. Proses Tambah Beasiswa
if (isset($_POST['tambah'])) {
    $nama_beasiswa = trim($_POST['nama_beasiswa'] ?? '');
    $penyelenggara = trim($_POST['penyelenggara'] ?? '');
    $deskripsi     = trim($_POST['deskripsi'] ?? '');
    $jenjang       = trim($_POST['jenjang'] ?? '');
    $jurusan       = trim($_POST['jurusan'] ?? '');
    $kuota         = (int) ($_POST['kuota'] ?? 0);
    $deadline      = trim($_POST['deadline'] ?? '');
    $status        = trim($_POST['status'] ?? 'Aktif');

    if ($penyelenggara === '') $penyelenggara = 'SIMBA Foundation';
    if ($jenjang === '')       $jenjang       = 'S1 / D3';
    if ($jurusan === '')       $jurusan       = 'Semua Jurusan';
    if (!in_array($status, ['Aktif', 'Ditutup'], true)) $status = 'Aktif';

    $stmt = mysqli_prepare($conn, "INSERT INTO beasiswa (nama_beasiswa, penyelenggara, deskripsi, jenjang, jurusan, kuota, deadline, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssssiss", $nama_beasiswa, $penyelenggara, $deskripsi, $jenjang, $jurusan, $kuota, $deadline, $status);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: ../pages/kelola_beasiswa.php?success=" . urlencode("Beasiswa berhasil ditambahkan"));
    } else {
        header("Location: ../pages/kelola_beasiswa.php?error=" . urlencode("Gagal menambahkan beasiswa"));
    }
    exit;
}

// 2. Proses Edit Beasiswa
if (isset($_POST['edit'])) {
    $id_beasiswa   = (int) ($_POST['id_beasiswa'] ?? 0);
    $nama_beasiswa = trim($_POST['nama_beasiswa'] ?? '');
    $penyelenggara = trim($_POST['penyelenggara'] ?? '');
    $deskripsi     = trim($_POST['deskripsi'] ?? '');
    $jenjang       = trim($_POST['jenjang'] ?? '');
    $jurusan       = trim($_POST['jurusan'] ?? '');
    $kuota         = (int) ($_POST['kuota'] ?? 0);
    $deadline      = trim($_POST['deadline'] ?? '');
    $status        = trim($_POST['status'] ?? 'Aktif');

    if ($penyelenggara === '') $penyelenggara = 'SIMBA Foundation';
    if ($jenjang === '')       $jenjang       = 'S1 / D3';
    if ($jurusan === '')       $jurusan       = 'Semua Jurusan';
    if (!in_array($status, ['Aktif', 'Ditutup'], true)) $status = 'Aktif';

    $stmt = mysqli_prepare($conn, "UPDATE beasiswa SET nama_beasiswa = ?, penyelenggara = ?, deskripsi = ?, jenjang = ?, jurusan = ?, kuota = ?, deadline = ?, status = ? WHERE id_beasiswa = ?");
    mysqli_stmt_bind_param($stmt, "sssssissi", $nama_beasiswa, $penyelenggara, $deskripsi, $jenjang, $jurusan, $kuota, $deadline, $status, $id_beasiswa);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: ../pages/kelola_beasiswa.php?success=" . urlencode("Data beasiswa berhasil diperbarui"));
    } else {
        header("Location: ../pages/kelola_beasiswa.php?error=" . urlencode("Gagal memperbarui data beasiswa"));
    }
    exit;
}

// 3. Proses Hapus Beasiswa
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    $stmt = mysqli_prepare($conn, "DELETE FROM beasiswa WHERE id_beasiswa = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: ../pages/kelola_beasiswa.php?success=" . urlencode("Beasiswa berhasil dihapus"));
    } else {
        header("Location: ../pages/kelola_beasiswa.php?error=" . urlencode("Gagal menghapus beasiswa"));
    }
    exit;
}

// 4. Proses Set Beasiswa Unggulan ("Paling Banyak Diminati" di Landing Page)
if (isset($_GET['unggulan'])) {
    $id = (int) $_GET['unggulan'];
    mysqli_query($conn, "UPDATE beasiswa SET is_unggulan = 0");
    $stmt = mysqli_prepare($conn, "UPDATE beasiswa SET is_unggulan = 1 WHERE id_beasiswa = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    header("Location: ../pages/kelola_beasiswa.php?success=" . urlencode("Program unggulan landing page berhasil diperbarui"));
    exit;
}

header("Location: ../pages/kelola_beasiswa.php");
exit;
?>
