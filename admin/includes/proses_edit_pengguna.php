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
    if (!isset($_POST['id_pengguna'], $_POST['peran'])) {
        header("Location: ../kelola_pengguna.php?error=Data tidak lengkap.");
        exit();
    }

    $id_pengguna = $_POST['id_pengguna'];
    $peran = $_POST['peran'];

    // Validasi peran untuk keamanan, pastikan nilainya hanya 'siswa' atau 'admin'
    if ($peran !== 'siswa' && $peran !== 'admin') {
        header("Location: ../edit_pengguna.php?id=$id_pengguna&error=Peran tidak valid.");
        exit();
    }

    // Tidak mengizinkan admin mengubah perannya sendiri untuk mencegah terkunci dari sistem
    if ($id_pengguna == $_SESSION['user_id']) {
        header("Location: ../edit_pengguna.php?id=$id_pengguna&error=Anda tidak dapat mengubah peran Anda sendiri.");
        exit();
    }

    // Query UPDATE untuk memperbarui peran pengguna di database
    $stmt = $conn->prepare("UPDATE pengguna SET peran = ? WHERE id = ?");
    $stmt->bind_param("si", $peran, $id_pengguna);

    if ($stmt->execute()) {
        // Jika berhasil, arahkan kembali ke halaman kelola pengguna dengan pesan sukses
        header("Location: ../kelola_pengguna.php?pesan=Peran pengguna berhasil diperbarui!");
        exit();
    } else {
        // Jika gagal, arahkan kembali ke form edit pengguna dengan pesan error
        header("Location: ../edit_pengguna.php?id=$id_pengguna&error=Gagal memperbarui peran pengguna.");
        exit();
    }

    $stmt->close();
    $conn->close();

} else {
    // Jika halaman diakses langsung, kembalikan
    header("Location: ../kelola_pengguna.php");
    exit();
}
?>