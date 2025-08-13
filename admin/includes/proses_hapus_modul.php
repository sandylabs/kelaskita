<?php
session_start();
require '../../includes/koneksi.php'; // Path untuk naik dua level

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../../auth/login.php?error=Akses ditolak");
    exit();
}

// Cek apakah ID modul ada di URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: ../kelola_kursus.php?error=ID Modul tidak valid.");
    exit();
}

$id_modul = intval($_GET['id']);

// Sebelum menghapus, kita perlu tahu ID kursus agar bisa kembali ke halaman yang benar
$stmt_kursus_id = $conn->prepare("SELECT id_kursus FROM modul WHERE id = ?");
$stmt_kursus_id->bind_param("i", $id_modul);
$stmt_kursus_id->execute();
$result_kursus_id = $stmt_kursus_id->get_result();
if ($result_kursus_id->num_rows === 0) {
    header("Location: ../kelola_kursus.php?error=Modul tidak ditemukan.");
    exit();
}
$id_kursus = $result_kursus_id->fetch_assoc()['id_kursus'];
$stmt_kursus_id->close();


// Mulai transaksi database untuk memastikan semua proses berjalan atau tidak sama sekali
$conn->begin_transaction();

try {
    // 1. Ambil semua ID kuis yang terkait dengan modul ini
    $stmt_kuis = $conn->prepare("SELECT id FROM kuis WHERE id_modul = ?");
    $stmt_kuis->bind_param("i", $id_modul);
    $stmt_kuis->execute();
    $result_kuis = $stmt_kuis->get_result();
    
    $kuis_ids = [];
    while ($row = $result_kuis->fetch_assoc()) {
        $kuis_ids[] = $row['id'];
    }
    $stmt_kuis->close();

    if (!empty($kuis_ids)) {
        $placeholders = implode(',', array_fill(0, count($kuis_ids), '?'));
        $types = str_repeat('i', count($kuis_ids));

        // 2. Hapus semua jawaban kuis yang terkait
        $stmt_hapus_jawaban = $conn->prepare("DELETE FROM jawaban_kuis WHERE id_kuis IN ($placeholders)");
        $stmt_hapus_jawaban->bind_param($types, ...$kuis_ids);
        $stmt_hapus_jawaban->execute();
        $stmt_hapus_jawaban->close();
    }

    // 3. Hapus semua hasil kuis (skor) yang terkait
    $stmt_hapus_hasil = $conn->prepare("DELETE FROM hasil_kuis WHERE id_modul = ?");
    $stmt_hapus_hasil->bind_param("i", $id_modul);
    $stmt_hapus_hasil->execute();
    $stmt_hapus_hasil->close();

    // 4. Hapus semua soal kuis yang terkait
    $stmt_hapus_kuis = $conn->prepare("DELETE FROM kuis WHERE id_modul = ?");
    $stmt_hapus_kuis->bind_param("i", $id_modul);
    $stmt_hapus_kuis->execute();
    $stmt_hapus_kuis->close();

    // 5. Terakhir, hapus modul itu sendiri
    $stmt_hapus_modul = $conn->prepare("DELETE FROM modul WHERE id = ?");
    $stmt_hapus_modul->bind_param("i", $id_modul);
    $stmt_hapus_modul->execute();
    $stmt_hapus_modul->close();

    // Jika semua query berhasil, commit transaksi
    $conn->commit();
    header("Location: ../detail_kursus.php?id=$id_kursus&pesan=Modul berhasil dihapus.");

} catch (mysqli_sql_exception $exception) {
    // Jika ada satu saja query yang gagal, batalkan semua perubahan
    $conn->rollback();
    header("Location: ../detail_kursus.php?id=$id_kursus&error=Gagal menghapus modul.");
}

$conn->close();
?>