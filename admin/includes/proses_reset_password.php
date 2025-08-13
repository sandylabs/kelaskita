<?php
session_start();
require '../../includes/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../../auth/login.php?error=Akses ditolak");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['id_pengguna'], $_POST['new_password'])) {
        header("Location: ../kelola_pengguna.php?error=Data tidak lengkap.");
        exit();
    }

    $id_pengguna = $_POST['id_pengguna'];
    $new_password = $_POST['new_password'];

    if (empty($new_password)) {
        header("Location: ../reset_password.php?id=$id_pengguna&error=Password baru tidak boleh kosong.");
        exit();
    }

    // Hash password baru sebelum disimpan
    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

    // Update password di database
    $stmt = $conn->prepare("UPDATE pengguna SET password = ? WHERE id = ?");
    $stmt->bind_param("si", $hashed_password, $id_pengguna);

    if ($stmt->execute()) {
        header("Location: ../kelola_pengguna.php?pesan=Password pengguna berhasil direset!");
        exit();
    } else {
        header("Location: ../reset_password.php?id=$id_pengguna&error=Gagal mereset password.");
        exit();
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: ../kelola_kursus.php");
    exit();
}
?>