<?php
session_start();
require '../../includes/koneksi.php'; // Path diubah untuk naik dua level

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../../auth/login.php?error=Akses ditolak");
    exit();
}

// Cek apakah data dikirim melalui metode POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validasi dasar: pastikan semua field yang dibutuhkan ada
    if (!isset($_POST['id_kursus'], $_POST['judul'], $_POST['urutan'])) {
        header("Location: ../tambah_modul.php?error=Data tidak lengkap.");
        exit();
    }

    $id_kursus = $_POST['id_kursus'];
    $judul = $_POST['judul'];
    $urutan = $_POST['urutan'];
    // Ambil konten dan video, biarkan kosong jika tidak diisi
    $konten = $_POST['konten'] ?? '';
    $tautan_video = $_POST['tautan_video'] ?? '';

    // Cek apakah judul dan urutan tidak kosong
    if (empty($judul) || empty($urutan)) {
        header("Location: ../tambah_modul.php?id_kursus=$id_kursus&error=Judul dan Nomor Urutan wajib diisi.");
        exit();
    }

    // Masukkan data modul baru ke database
    $stmt = $conn->prepare("INSERT INTO modul (id_kursus, judul, urutan, konten, tautan_video) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("isiss", $id_kursus, $judul, $urutan, $konten, $tautan_video);

    if ($stmt->execute()) {
        // Jika berhasil, arahkan kembali ke halaman detail kursus dengan pesan sukses
        header("Location: ../detail_kursus.php?id=$id_kursus&pesan=Modul baru berhasil ditambahkan!");
        exit();
    } else {
        // Jika gagal, arahkan kembali ke form tambah modul dengan pesan error
        header("Location: ../tambah_modul.php?id_kursus=$id_kursus&error=Gagal menyimpan modul ke database.");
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