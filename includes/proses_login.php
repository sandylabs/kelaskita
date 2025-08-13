<?php
session_start();
require 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        header("Location: ../auth/login.php?error=Email dan password wajib diisi");
        exit();
    }

    $stmt = $conn->prepare("SELECT id, nama, email, password, peran FROM pengguna WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Verifikasi password
        if (password_verify($password, $user['password'])) {
            // Jika password benar, set semua session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_peran'] = $user['peran']; // Session penting untuk peran!
            
            // === PERUBAHAN UTAMA: PENGALIHAN BERDASARKAN PERAN ===
            if ($user['peran'] == 'admin') {
                // Jika admin, arahkan ke dashboard admin
                header("Location: ../admin/index.php");
                exit();
            } else {
                // Jika siswa, arahkan ke dashboard siswa
                header("Location: ../dashboard.php");
                exit();
            }
            // =======================================================

        }
    }
    
    // Jika email tidak ditemukan atau password salah
    header("Location: ../auth/login.php?error=Email atau password salah");
    exit();

} else {
    header("Location: ../auth/login.php");
    exit();
}
?>