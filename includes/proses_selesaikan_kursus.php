<?php
session_start();
require 'koneksi.php';

// 1. Verifikasi: Pastikan pengguna login dan ada ID kursus
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php?error=Anda harus login");
    exit();
}

if (!isset($_GET['id_kursus']) || empty($_GET['id_kursus'])) {
    header("Location: ../kursus.php"); // Kembali jika tidak ada ID
    exit();
}

// 2. Ambil data yang dibutuhkan
$id_pengguna = $_SESSION['user_id'];
$id_kursus = intval($_GET['id_kursus']);

// 3. Update status di tabel pendaftaran menjadi 'selesai'
// Query ini hanya akan mengubah status untuk pengguna yang sedang login dan kursus yang spesifik.
$query_update = "UPDATE pendaftaran SET status = 'selesai' WHERE id_pengguna = ? AND id_kursus = ?";
$stmt_update = $conn->prepare($query_update);
$stmt_update->bind_param("ii", $id_pengguna, $id_kursus);

// 4. Eksekusi query dan arahkan pengguna
if ($stmt_update->execute()) {
    // Jika berhasil, arahkan ke halaman daftar kursus dengan pesan sukses
    // Nanti ini bisa kita arahkan ke halaman Dashboard
    header("Location: ../kursus.php?pesan=Selamat, Anda telah menyelesaikan kursus!");
    exit();
} else {
    // Jika gagal, kembalikan ke ruang belajar dengan pesan error
    header("Location: ../ruang_belajar.php?id_kursus=$id_kursus&pesan=Gagal menyelesaikan kursus, coba lagi.");
    exit();
}

$stmt_update->close();
$conn->close();
?>