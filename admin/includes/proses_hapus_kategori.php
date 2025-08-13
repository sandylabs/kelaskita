<?php
session_start();
require '../../includes/koneksi.php'; // Path untuk naik dua level

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../../auth/login.php?error=Akses ditolak");
    exit();
}

// Cek apakah ID kategori ada di URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: ../kelola_kategori.php?error=ID Kategori tidak valid.");
    exit();
}

$id_kategori = intval($_GET['id']);

// === PENTING: Cek Keamanan Sebelum Menghapus ===
// Periksa apakah kategori ini masih digunakan oleh kursus lain
$stmt_check = $conn->prepare("SELECT COUNT(*) as total FROM kursus WHERE id_kategori = ?");
$stmt_check->bind_param("i", $id_kategori);
$stmt_check->execute();
$result_check = $stmt_check->get_result()->fetch_assoc();
$stmt_check->close();

if ($result_check['total'] > 0) {
    // Jika masih ada kursus yang menggunakan kategori ini, batalkan penghapusan
    header("Location: ../kelola_kategori.php?error=Gagal! Kategori ini masih digunakan oleh " . $result_check['total'] . " kursus.");
    exit();
}

// Jika aman untuk dihapus, lanjutkan proses
$stmt_delete = $conn->prepare("DELETE FROM kategori WHERE id = ?");
$stmt_delete->bind_param("i", $id_kategori);

if ($stmt_delete->execute()) {
    header("Location: ../kelola_kategori.php?pesan=Kategori berhasil dihapus.");
} else {
    header("Location: ../kelola_kategori.php?error=Gagal menghapus kategori.");
}

$stmt_delete->close();
$conn->close();
?>