<?php
session_start();
require '../../includes/koneksi.php'; // Path untuk naik dua level

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../../auth/login.php?error=Akses ditolak");
    exit();
}

// Cek apakah ID kuis (soal) ada di URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: ../kelola_kursus.php?error=ID Soal tidak valid.");
    exit();
}

$id_kuis = intval($_GET['id']);

// Sebelum menghapus, kita perlu tahu ID modul agar bisa kembali ke halaman yang benar
$stmt_modul_id = $conn->prepare("SELECT id_modul FROM kuis WHERE id = ?");
$stmt_modul_id->bind_param("i", $id_kuis);
$stmt_modul_id->execute();
$result_modul_id = $stmt_modul_id->get_result();
if ($result_modul_id->num_rows === 0) {
    header("Location: ../kelola_kursus.php?error=Soal tidak ditemukan.");
    exit();
}
$id_modul = $result_modul_id->fetch_assoc()['id_modul'];
$stmt_modul_id->close();


// Mulai transaksi database untuk memastikan semua proses berjalan atau tidak sama sekali
$conn->begin_transaction();

try {
    // 1. Hapus semua jawaban kuis yang terkait dengan soal ini
    $stmt_hapus_jawaban = $conn->prepare("DELETE FROM jawaban_kuis WHERE id_kuis = ?");
    $stmt_hapus_jawaban->bind_param("i", $id_kuis);
    $stmt_hapus_jawaban->execute();
    $stmt_hapus_jawaban->close();

    // 2. Terakhir, hapus soal itu sendiri
    $stmt_hapus_kuis = $conn->prepare("DELETE FROM kuis WHERE id = ?");
    $stmt_hapus_kuis->bind_param("i", $id_kuis);
    $stmt_hapus_kuis->execute();
    $stmt_hapus_kuis->close();

    // Jika semua query berhasil, commit transaksi
    $conn->commit();
    header("Location: ../kelola_kuis.php?id_modul=$id_modul&pesan=Soal berhasil dihapus.");

} catch (mysqli_sql_exception $exception) {
    // Jika ada satu saja query yang gagal, batalkan semua perubahan
    $conn->rollback();
    header("Location: ../kelola_kuis.php?id_modul=$id_modul&error=Gagal menghapus soal.");
}

$conn->close();
?>