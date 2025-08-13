<?php
session_start();
require 'koneksi.php';

// Verifikasi: Pastikan pengguna login dan data dikirim melalui POST
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php?error=Anda harus login untuk mengirim jawaban");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Ambil semua data yang dikirim dari form
    $id_pengguna = $_SESSION['user_id'];
    $id_modul = $_POST['id_modul'];
    $id_kursus = $_POST['id_kursus'];
    $jawaban_siswa = isset($_POST['jawaban']) ? $_POST['jawaban'] : [];

    // Validasi: Cek apakah ada jawaban yang dikirim
    if (empty($jawaban_siswa)) {
        header("Location: ../ruang_belajar.php?id_kursus=$id_kursus&id_modul=$id_modul&pesan=Tidak ada jawaban yang dipilih.");
        exit();
    }

    $jumlah_benar = 0;
    $jumlah_soal = count($jawaban_siswa);

    // Loop melalui setiap jawaban yang dikirim
    foreach ($jawaban_siswa as $id_kuis => $jawaban_dipilih) {
        
        $stmt_kunci = $conn->prepare("SELECT jawaban_benar FROM kuis WHERE id = ?");
        $stmt_kunci->bind_param("i", $id_kuis);
        $stmt_kunci->execute();
        $result_kunci = $stmt_kunci->get_result();
        
        if ($result_kunci->num_rows > 0) {
            $kunci = $result_kunci->fetch_assoc();
            $jawaban_benar_db = $kunci['jawaban_benar'];
            
            $is_correct = ($jawaban_dipilih == $jawaban_benar_db) ? 1 : 0;
            if($is_correct) {
                $jumlah_benar++;
            }

            // Simpan atau Update detail per jawaban di tabel `jawaban_kuis`
            $stmt_cek_jawaban = $conn->prepare("SELECT id FROM jawaban_kuis WHERE id_pengguna = ? AND id_kuis = ?");
            $stmt_cek_jawaban->bind_param("ii", $id_pengguna, $id_kuis);
            $stmt_cek_jawaban->execute();
            if ($stmt_cek_jawaban->get_result()->num_rows > 0) {
                $stmt_update = $conn->prepare("UPDATE jawaban_kuis SET jawaban_dipilih = ?, benar = ?, answered_at = NOW() WHERE id_pengguna = ? AND id_kuis = ?");
                $stmt_update->bind_param("siii", $jawaban_dipilih, $is_correct, $id_pengguna, $id_kuis);
                $stmt_update->execute();
                $stmt_update->close();
            } else {
                $stmt_insert = $conn->prepare("INSERT INTO jawaban_kuis (id_pengguna, id_kuis, jawaban_dipilih, benar) VALUES (?, ?, ?, ?)");
                $stmt_insert->bind_param("iisi", $id_pengguna, $id_kuis, $jawaban_dipilih, $is_correct);
                $stmt_insert->execute();
                $stmt_insert->close();
            }
            $stmt_cek_jawaban->close();
        }
        $stmt_kunci->close();
    }
    
    // === BAGIAN BARU: HITUNG DAN SIMPAN SKOR AKHIR ===
    if ($jumlah_soal > 0) {
        $skor = round(($jumlah_benar / $jumlah_soal) * 100);

        // Cek apakah sudah ada hasil kuis sebelumnya untuk modul ini
        $stmt_cek_hasil = $conn->prepare("SELECT id FROM hasil_kuis WHERE id_pengguna = ? AND id_modul = ?");
        $stmt_cek_hasil->bind_param("ii", $id_pengguna, $id_modul);
        $stmt_cek_hasil->execute();
        if ($stmt_cek_hasil->get_result()->num_rows > 0) {
            // Jika sudah ada, UPDATE skor
            $stmt_update_hasil = $conn->prepare("UPDATE hasil_kuis SET skor = ?, jumlah_soal = ?, jumlah_benar = ?, tanggal_pengerjaan = NOW() WHERE id_pengguna = ? AND id_modul = ?");
            $stmt_update_hasil->bind_param("iiiii", $skor, $jumlah_soal, $jumlah_benar, $id_pengguna, $id_modul);
            $stmt_update_hasil->execute();
            $stmt_update_hasil->close();
        } else {
            // Jika belum ada, INSERT skor baru
            $stmt_insert_hasil = $conn->prepare("INSERT INTO hasil_kuis (id_pengguna, id_modul, skor, jumlah_soal, jumlah_benar) VALUES (?, ?, ?, ?, ?)");
            $stmt_insert_hasil->bind_param("iiiii", $id_pengguna, $id_modul, $skor, $jumlah_soal, $jumlah_benar);
            $stmt_insert_hasil->execute();
            $stmt_insert_hasil->close();
        }
        $stmt_cek_hasil->close();
    }

    // Arahkan kembali ke ruang belajar
    header("Location: ../ruang_belajar.php?id_kursus=$id_kursus&id_modul=$id_modul&pesan=jawaban_terkirim");
    exit();

} else {
    header("Location: ../index.php");
    exit();
}
?>