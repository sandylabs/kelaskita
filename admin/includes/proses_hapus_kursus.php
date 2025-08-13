<?php
session_start();
require '../../includes/koneksi.php'; // Path diubah untuk naik dua level

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../../auth/login.php?error=Akses ditolak");
    exit();
}

// Cek apakah ID kursus ada di URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: ../kelola_kursus.php?error=ID Kursus tidak valid.");
    exit();
}

$id_kursus = intval($_GET['id']);

// Mulai transaksi database untuk memastikan semua proses berjalan atau tidak sama sekali
$conn->begin_transaction();

try {
    // 1. Ambil semua ID modul yang terkait dengan kursus ini
    $query_modul = "SELECT id FROM modul WHERE id_kursus = ?";
    $stmt_modul = $conn->prepare($query_modul);
    $stmt_modul->bind_param("i", $id_kursus);
    $stmt_modul->execute();
    $result_modul = $stmt_modul->get_result();
    
    $modul_ids = [];
    while ($row = $result_modul->fetch_assoc()) {
        $modul_ids[] = $row['id'];
    }
    $stmt_modul->close();

    if (!empty($modul_ids)) {
        // Buat placeholder untuk query IN (...)
        $placeholders = implode(',', array_fill(0, count($modul_ids), '?'));
        $types = str_repeat('i', count($modul_ids));

        // 2. Hapus semua jawaban kuis yang terkait dengan modul-modul ini
        $query_hapus_jawaban = "DELETE FROM jawaban_kuis WHERE id_kuis IN (SELECT id FROM kuis WHERE id_modul IN ($placeholders))";
        $stmt_hapus_jawaban = $conn->prepare($query_hapus_jawaban);
        $stmt_hapus_jawaban->bind_param($types, ...$modul_ids);
        $stmt_hapus_jawaban->execute();
        $stmt_hapus_jawaban->close();

        // 3. Hapus semua hasil kuis (skor) yang terkait dengan modul-modul ini
        $query_hapus_hasil = "DELETE FROM hasil_kuis WHERE id_modul IN ($placeholders)";
        $stmt_hapus_hasil = $conn->prepare($query_hapus_hasil);
        $stmt_hapus_hasil->bind_param($types, ...$modul_ids);
        $stmt_hapus_hasil->execute();
        $stmt_hapus_hasil->close();

        // 4. Hapus semua soal kuis yang terkait dengan modul-modul ini
        $query_hapus_kuis = "DELETE FROM kuis WHERE id_modul IN ($placeholders)";
        $stmt_hapus_kuis = $conn->prepare($query_hapus_kuis);
        $stmt_hapus_kuis->bind_param($types, ...$modul_ids);
        $stmt_hapus_kuis->execute();
        $stmt_hapus_kuis->close();

        // 5. Hapus semua modul yang terkait dengan kursus ini
        $query_hapus_modul = "DELETE FROM modul WHERE id_kursus = ?";
        $stmt_hapus_modul = $conn->prepare($query_hapus_modul);
        $stmt_hapus_modul->bind_param("i", $id_kursus);
        $stmt_hapus_modul->execute();
        $stmt_hapus_modul->close();
    }

    // 6. Hapus semua data pendaftaran yang terkait dengan kursus ini
    $query_hapus_pendaftaran = "DELETE FROM pendaftaran WHERE id_kursus = ?";
    $stmt_hapus_pendaftaran = $conn->prepare($query_hapus_pendaftaran);
    $stmt_hapus_pendaftaran->bind_param("i", $id_kursus);
    $stmt_hapus_pendaftaran->execute();
    $stmt_hapus_pendaftaran->close();

    // 7. Terakhir, hapus kursus itu sendiri
    $stmt_hapus_kursus = $conn->prepare("DELETE FROM kursus WHERE id = ?");
    $stmt_hapus_kursus->bind_param("i", $id_kursus);
    $stmt_hapus_kursus->execute();
    $stmt_hapus_kursus->close();

    // Jika semua query berhasil, commit transaksi
    $conn->commit();
    header("Location: ../kelola_kursus.php?pesan=Kursus dan semua data terkait berhasil dihapus.");

} catch (mysqli_sql_exception $exception) {
    // Jika ada satu saja query yang gagal, batalkan semua perubahan
    $conn->rollback();
    header("Location: ../kelola_kursus.php?error=Gagal menghapus kursus: " . $exception->getMessage());
}

$conn->close();
?>