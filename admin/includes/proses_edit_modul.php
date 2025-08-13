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
    if (!isset($_POST['id_modul'], $_POST['id_kursus'], $_POST['judul'], $_POST['urutan'])) {
        header("Location: ../kelola_kursus.php?error=Data tidak lengkap.");
        exit();
    }

    $id_modul = $_POST['id_modul'];
    $id_kursus = $_POST['id_kursus']; // Kita butuh ini untuk redirect kembali
    $judul = $_POST['judul'];
    $urutan = $_POST['urutan'];
    $konten = $_POST['konten'] ?? '';
    $tautan_video = $_POST['tautan_video'] ?? '';

    // Cek apakah judul dan urutan tidak kosong
    if (empty($judul) || empty($urutan)) {
        header("Location: ../edit_modul.php?id=$id_modul&error=Judul dan Nomor Urutan wajib diisi.");
        exit();
    }

    // Query UPDATE untuk memperbarui data modul di database
    $stmt = $conn->prepare("UPDATE modul SET judul = ?, urutan = ?, konten = ?, tautan_video = ? WHERE id = ?");
    $stmt->bind_param("sisss", $judul, $urutan, $konten, $tautan_video, $id_modul);

    if ($stmt->execute()) {
        // Jika berhasil, arahkan kembali ke halaman detail kursus dengan pesan sukses
        header("Location: ../detail_kursus.php?id=$id_kursus&pesan=Modul berhasil diperbarui!");
        exit();
    } else {
        // Jika gagal, arahkan kembali ke form edit modul dengan pesan error
        header("Location: ../edit_modul.php?id=$id_modul&error=Gagal memperbarui modul.");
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