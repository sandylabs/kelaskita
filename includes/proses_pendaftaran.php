<?php
session_start();
require 'koneksi.php';

// 1. Cek apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php?error=Anda harus login untuk mendaftar kursus");
    exit();
}

// 2. Cek apakah ID Kursus dikirim melalui URL
if (!isset($_GET['id_kursus']) || empty($_GET['id_kursus'])) {
    header('Location: ../kursus.php');
    exit();
}

// 3. Ambil data yang dibutuhkan
$id_pengguna = $_SESSION['user_id'];
$id_kursus = intval($_GET['id_kursus']);

// 4. Ambil harga kursus dari database
$stmt_harga = $conn->prepare("SELECT harga FROM kursus WHERE id = ?");
$stmt_harga->bind_param("i", $id_kursus);
$stmt_harga->execute();
$kursus = $stmt_harga->get_result()->fetch_assoc();
$stmt_harga->close();

if (!$kursus) {
    header("Location: ../kursus.php?pesan=Kursus tidak ditemukan.");
    exit();
}

// === LOGIKA BARU: CEK HARGA ===
// Jika harga kursus lebih besar dari 0, tolak pendaftaran melalui URL ini
if ($kursus['harga'] > 0) {
    header("Location: ../detail_kursus.php?id=$id_kursus&pesan=Silakan lakukan pembayaran untuk mendaftar kursus ini.");
    exit();
}

// 5. Cek apakah pengguna sudah terdaftar di kursus ini sebelumnya
$query_cek = "SELECT id FROM pendaftaran WHERE id_pengguna = ? AND id_kursus = ?";
$stmt_cek = $conn->prepare($query_cek);
$stmt_cek->bind_param("ii", $id_pengguna, $id_kursus);
$stmt_cek->execute();
$result_cek = $stmt_cek->get_result();

if ($result_cek->num_rows > 0) {
    header("Location: ../detail_kursus.php?id=$id_kursus&pesan=Anda sudah terdaftar di kursus ini.");
    exit();
}
$stmt_cek->close();

// 6. Jika semua pengecekan lolos (kursus gratis), masukkan data ke tabel `pendaftaran`
$query_daftar = "INSERT INTO pendaftaran (id_pengguna, id_kursus, tanggal_daftar) VALUES (?, ?, NOW())";
$stmt_daftar = $conn->prepare($query_daftar);
$stmt_daftar->bind_param("ii", $id_pengguna, $id_kursus);

if ($stmt_daftar->execute()) {
    header("Location: ../detail_kursus.php?id=$id_kursus&pesan=Selamat! Anda berhasil terdaftar.");
    exit();
} else {
    header("Location: ../detail_kursus.php?id=$id_kursus&pesan=Terjadi kesalahan. Silakan coba lagi.");
    exit();
}

$stmt_daftar->close();
$conn->close();
?>