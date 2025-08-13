<?php
require 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    if (empty($nama) || empty($email) || empty($password)) {
        header("Location: ../auth/register.php?error=Semua kolom wajib diisi");
        exit();
    }

    // Cek apakah email sudah ada
    $stmt_check = $conn->prepare("SELECT id FROM pengguna WHERE email = ?");
    $stmt_check->bind_param("s", $email);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows > 0) {
        header("Location: ../auth/register.php?error=Email sudah terdaftar!");
        exit();
    }
    $stmt_check->close();

    // Hash password untuk keamanan
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    $stmt_insert = $conn->prepare("INSERT INTO pengguna (nama, email, password) VALUES (?, ?, ?)");
    $stmt_insert->bind_param("sss", $nama, $email, $hashed_password);

    if ($stmt_insert->execute()) {
        header("Location: ../auth/login.php?success=Registrasi berhasil! Silakan login.");
        exit();
    } else {
        header("Location: ../auth/register.php?error=Terjadi kesalahan. Silakan coba lagi.");
        exit();
    }

} else {
    header("Location: ../auth/register.php");
    exit();
}
?>