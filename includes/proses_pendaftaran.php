<?php
session_start();
require 'koneksi.php';

// 1. Cek apakah pengguna sudah login
// Jika belum login, arahkan ke halaman login dengan pesan error.
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php?error=Anda harus login untuk mendaftar kursus");
    exit();
}

// 2. Cek apakah ID Kursus dikirim melalui URL
if (!isset($_GET['id_kursus']) || empty($_GET['id_kursus'])) {
    // Jika tidak ada ID, kembalikan ke halaman utama kursus
    header('Location: kursus.php');
    exit();
}

// 3. Ambil data yang dibutuhkan
$id_pengguna = $_SESSION['user_id'];
$id_kursus = intval($_GET['id_kursus']);

// 4. Cek apakah pengguna sudah terdaftar di kursus ini sebelumnya
// Ini penting untuk mencegah data duplikat di database.
$query_cek = "SELECT id FROM pendaftaran WHERE id_pengguna = ? AND id_kursus = ?";
$stmt_cek = $conn->prepare($query_cek);
$stmt_cek->bind_param("ii", $id_pengguna, $id_kursus);
$stmt_cek->execute();
$result_cek = $stmt_cek->get_result();

if ($result_cek->num_rows > 0) {
    // Jika sudah terdaftar, kembalikan ke halaman detail dengan pesan
    header("Location: ../detail_kursus.php?id=$id_kursus&pesan=Anda sudah terdaftar di kursus ini.");
    exit();
}
$stmt_cek->close();

// 5. Jika semua pengecekan lolos, masukkan data ke tabel `pendaftaran`
$query_daftar = "INSERT INTO pendaftaran (id_pengguna, id_kursus, tanggal_daftar) VALUES (?, ?, NOW())";
$stmt_daftar = $conn->prepare($query_daftar);
$stmt_daftar->bind_param("ii", $id_pengguna, $id_kursus);

// 6. Eksekusi query dan berikan feedback ke pengguna
if ($stmt_daftar->execute()) {
    // Jika pendaftaran berhasil, arahkan ke halaman "dashboard" atau halaman belajar
    // Untuk saat ini, kita arahkan kembali ke detail kursus dengan pesan sukses.
    header("Location: ../detail_kursus.php?id=$id_kursus&pesan=Selamat! Anda berhasil terdaftar.");
    exit();
} else {
    // Jika gagal, kembalikan dengan pesan error
    header("Location: ../detail_kursus.php?id=$id_kursus&pesan=Terjadi kesalahan. Silakan coba lagi.");
    exit();
}

$stmt_daftar->close();
$conn->close();
?>