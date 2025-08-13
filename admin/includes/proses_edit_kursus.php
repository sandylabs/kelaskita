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
    // Ambil semua data dari form
    $id_kursus = $_POST['id_kursus'];
    $judul = $_POST['judul'];
    $deskripsi = $_POST['deskripsi'];
    $id_kategori = $_POST['id_kategori'];

    // Cek apakah id kursus valid
    if (empty($id_kursus)) {
        header("Location: ../kelola_kursus.php?error=ID Kursus tidak valid.");
        exit();
    }

    // Ambil nama gambar lama dari database
    $stmt_old_img = $conn->prepare("SELECT gambar_thumbnail FROM kursus WHERE id = ?");
    $stmt_old_img->bind_param("i", $id_kursus);
    $stmt_old_img->execute();
    $result_old_img = $stmt_old_img->get_result();
    $old_data = $result_old_img->fetch_assoc();
    $gambar_lama = $old_data['gambar_thumbnail'];
    $stmt_old_img->close();

    $gambar_thumbnail = $gambar_lama; // Defaultnya gunakan gambar lama

    // Logika untuk menangani upload gambar thumbnail baru
    if (isset($_FILES['gambar_thumbnail']) && $_FILES['gambar_thumbnail']['error'] == 0) {
        $target_dir = "../../assets/images/";
        $nama_file_asli = basename($_FILES["gambar_thumbnail"]["name"]);
        $tipe_file = strtolower(pathinfo($nama_file_asli, PATHINFO_EXTENSION));
        
        $nama_file_unik = uniqid() . '.' . $tipe_file;
        $target_file = $target_dir . $nama_file_unik;

        // Validasi file (opsional tapi disarankan)
        $check = getimagesize($_FILES["gambar_thumbnail"]["tmp_name"]);
        if($check === false) {
            header("Location: ../edit_kursus.php?id=$id_kursus&error=File bukan gambar.");
            exit();
        }
        if($tipe_file != "jpg" && $tipe_file != "png" && $tipe_file != "jpeg") {
            header("Location: ../edit_kursus.php?id=$id_kursus&error=Hanya format JPG, JPEG, & PNG yang diizinkan.");
            exit();
        }

        // Coba unggah file baru
        if (move_uploaded_file($_FILES["gambar_thumbnail"]["tmp_name"], $target_file)) {
            // Hapus gambar lama jika ada dan berhasil unggah yang baru
            if (!empty($gambar_lama) && file_exists($target_dir . $gambar_lama)) {
                unlink($target_dir . $gambar_lama);
            }
            $gambar_thumbnail = $nama_file_unik; // Gunakan nama file baru
        } else {
            header("Location: ../edit_kursus.php?id=$id_kursus&error=Gagal mengunggah gambar.");
            exit();
        }
    }

    // Query UPDATE untuk memperbarui data di database
    $stmt = $conn->prepare("UPDATE kursus SET judul = ?, deskripsi = ?, gambar_thumbnail = ?, id_kategori = ? WHERE id = ?");
    $stmt->bind_param("sssii", $judul, $deskripsi, $gambar_thumbnail, $id_kategori, $id_kursus);

    if ($stmt->execute()) {
        header("Location: ../kelola_kursus.php?pesan=Kursus berhasil diperbarui!");
        exit();
    } else {
        header("Location: ../edit_kursus.php?id=$id_kursus&error=Gagal memperbarui kursus.");
        exit();
    }

    $stmt->close();
    $conn->close();

} else {
    // Jika diakses langsung, kembalikan
    header("Location: ../kelola_kursus.php");
    exit();
}
?>