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
    if (!isset($_POST['id_modul'], $_POST['id_kursus'], $_POST['soal'], $_POST['pilihan_a'], $_POST['pilihan_b'], $_POST['pilihan_c'], $_POST['pilihan_d'], $_POST['jawaban_benar'])) {
        header("Location: ../tambah_soal.php?id_modul=" . ($_POST['id_modul'] ?? '') . "&error=Data tidak lengkap.");
        exit();
    }

    $id_modul = $_POST['id_modul'];
    $id_kursus = $_POST['id_kursus']; // Kita butuh ini untuk redirect kembali
    $soal = $_POST['soal'];
    $pilihan_a = $_POST['pilihan_a'];
    $pilihan_b = $_POST['pilihan_b'];
    $pilihan_c = $_POST['pilihan_c'];
    $pilihan_d = $_POST['pilihan_d'];
    $jawaban_benar = $_POST['jawaban_benar'];

    // Cek apakah field tidak kosong
    if (empty($soal) || empty($pilihan_a) || empty($pilihan_b) || empty($pilihan_c) || empty($pilihan_d) || empty($jawaban_benar)) {
        header("Location: ../tambah_soal.php?id_modul=$id_modul&error=Semua field wajib diisi.");
        exit();
    }

    // Masukkan data soal baru ke database
    $stmt = $conn->prepare("INSERT INTO kuis (id_modul, soal, pilihan_a, pilihan_b, pilihan_c, pilihan_d, jawaban_benar) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssss", $id_modul, $soal, $pilihan_a, $pilihan_b, $pilihan_c, $pilihan_d, $jawaban_benar);

    if ($stmt->execute()) {
        // Jika berhasil, arahkan kembali ke halaman kelola kuis dengan pesan sukses
        header("Location: ../kelola_kuis.php?id_modul=$id_modul&pesan=Soal baru berhasil ditambahkan!");
        exit();
    } else {
        // Jika gagal, arahkan kembali ke form tambah soal dengan pesan error
        header("Location: ../tambah_soal.php?id_modul=$id_modul&error=Gagal menyimpan soal ke database.");
        exit();
    }

    $stmt->close();
    $conn->close();

} else {
    // Jika halaman diakses langsung tanpa metode POST, kembalikan
    header("Location: ../kelola_kursus.php");
    exit();
}
?>