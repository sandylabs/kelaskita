<?php
session_start();
require '../../includes/koneksi.php'; // Naik dua level untuk mencapai folder includes utama

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../../auth/login.php?error=Akses ditolak");
    exit();
}

// Cek apakah data dikirim melalui metode POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validasi dasar: pastikan nama kategori tidak kosong
    if (!isset($_POST['nama_kategori']) || empty($_POST['nama_kategori'])) {
        header("Location: ../tambah_kategori.php?error=Nama kategori wajib diisi.");
        exit();
    }

    $nama_kategori = $_POST['nama_kategori'];
    $deskripsi = $_POST['deskripsi'] ?? '';

    // Masukkan data kategori baru ke database
    $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)");
    $stmt->bind_param("ss", $nama_kategori, $deskripsi);

    if ($stmt->execute()) {
        // Jika berhasil, arahkan kembali ke halaman kelola kategori dengan pesan sukses
        header("Location: ../kelola_kategori.php?pesan=Kategori baru berhasil ditambahkan!");
        exit();
    } else {
        // Jika gagal, arahkan kembali dengan pesan error
        header("Location: ../tambah_kategori.php?error=Gagal menyimpan kategori.");
        exit();
    }

    $stmt->close();
    $conn->close();

} else {
    // Jika halaman diakses langsung, kembalikan ke halaman utama admin
    header("Location: ../index.php");
    exit();
}
?>