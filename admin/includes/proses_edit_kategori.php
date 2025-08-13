<?php
session_start();
require '../../includes/koneksi.php'; // Path untuk naik dua level

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../../auth/login.php?error=Akses ditolak");
    exit();
}

// Cek apakah data dikirim melalui metode POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validasi dasar: pastikan semua field yang dibutuhkan ada
    if (!isset($_POST['id_kategori'], $_POST['nama_kategori'])) {
        header("Location: ../kelola_kategori.php?error=Data tidak lengkap.");
        exit();
    }

    $id_kategori = $_POST['id_kategori'];
    $nama_kategori = $_POST['nama_kategori'];
    $deskripsi = $_POST['deskripsi'] ?? '';

    // Cek apakah nama kategori tidak kosong
    if (empty($nama_kategori)) {
        header("Location: ../edit_kategori.php?id=$id_kategori&error=Nama kategori wajib diisi.");
        exit();
    }

    // Query UPDATE untuk memperbarui data kategori di database
    $stmt = $conn->prepare("UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id = ?");
    $stmt->bind_param("ssi", $nama_kategori, $deskripsi, $id_kategori);

    if ($stmt->execute()) {
        // Jika berhasil, arahkan kembali ke halaman kelola kategori dengan pesan sukses
        header("Location: ../kelola_kategori.php?pesan=Kategori berhasil diperbarui!");
        exit();
    } else {
        // Jika gagal, arahkan kembali ke form edit kategori dengan pesan error
        header("Location: ../edit_kategori.php?id=$id_kategori&error=Gagal memperbarui kategori.");
        exit();
    }

    $stmt->close();
    $conn->close();

} else {
    // Jika halaman diakses langsung, kembalikan
    header("Location: ../kelola_kategori.php");
    exit();
}
?>