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
    if (!isset($_POST['id_kuis'], $_POST['id_modul'], $_POST['soal'], $_POST['pilihan_a'], $_POST['pilihan_b'], $_POST['pilihan_c'], $_POST['pilihan_d'], $_POST['jawaban_benar'])) {
        header("Location: ../kelola_kursus.php?error=Data tidak lengkap.");
        exit();
    }

    $id_kuis = $_POST['id_kuis'];
    $id_modul = $_POST['id_modul']; // Kita butuh ini untuk redirect kembali
    $soal = $_POST['soal'];
    $pilihan_a = $_POST['pilihan_a'];
    $pilihan_b = $_POST['pilihan_b'];
    $pilihan_c = $_POST['pilihan_c'];
    $pilihan_d = $_POST['pilihan_d'];
    $jawaban_benar = $_POST['jawaban_benar'];

    // Cek apakah field tidak kosong
    if (empty($soal) || empty($pilihan_a) || empty($pilihan_b) || empty($pilihan_c) || empty($pilihan_d) || empty($jawaban_benar)) {
        header("Location: ../edit_soal.php?id=$id_kuis&error=Semua field wajib diisi.");
        exit();
    }

    // Query UPDATE untuk memperbarui data soal di database
    $stmt = $conn->prepare("UPDATE kuis SET soal = ?, pilihan_a = ?, pilihan_b = ?, pilihan_c = ?, pilihan_d = ?, jawaban_benar = ? WHERE id = ?");
    $stmt->bind_param("ssssssi", $soal, $pilihan_a, $pilihan_b, $pilihan_c, $pilihan_d, $jawaban_benar, $id_kuis);

    if ($stmt->execute()) {
        // Jika berhasil, arahkan kembali ke halaman kelola kuis dengan pesan sukses
        header("Location: ../kelola_kuis.php?id_modul=$id_modul&pesan=Soal berhasil diperbarui!");
        exit();
    } else {
        // Jika gagal, arahkan kembali ke form edit soal dengan pesan error
        header("Location: ../edit_soal.php?id=$id_kuis&error=Gagal memperbarui soal.");
        exit();
    }

    $stmt->close();
    $conn->close();

} else {
    // Jika halaman diakses langsung, kembalikan
    header("Location: ../kelola_kursus.php");
    exit();
}
?>