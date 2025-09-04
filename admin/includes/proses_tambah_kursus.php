<?php
session_start();
require '../../includes/koneksi.php';

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../../auth/login.php?error=Akses ditolak");
    exit();
}

// Cek apakah data dikirim melalui metode POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $judul = $_POST['judul'];
    $deskripsi = $_POST['deskripsi'];
    $harga = $_POST['harga']; // Tambahkan baris ini
    $id_kategori = $_POST['id_kategori'];
    $dibuat_oleh = $_SESSION['user_id'];

    $gambar_thumbnail = '';
    $upload_ok = 1;

    // Logika untuk menangani upload gambar thumbnail
    if (isset($_FILES['gambar_thumbnail']) && $_FILES['gambar_thumbnail']['error'] == 0) {
        $target_dir = "../../assets/images/";
        $nama_file_asli = basename($_FILES["gambar_thumbnail"]["name"]);
        $tipe_file = strtolower(pathinfo($nama_file_asli, PATHINFO_EXTENSION));
        
        $nama_file_unik = uniqid() . '.' . $tipe_file;
        $target_file = $target_dir . $nama_file_unik;

        $check = getimagesize($_FILES["gambar_thumbnail"]["tmp_name"]);
        if($check === false) {
            $upload_ok = 0;
            header("Location: ../tambah_kursus.php?error=File yang diunggah bukan gambar.");
            exit();
        }

        if($tipe_file != "jpg" && $tipe_file != "png" && $tipe_file != "jpeg") {
            $upload_ok = 0;
            header("Location: ../tambah_kursus.php?error=Maaf, hanya format JPG, JPEG, & PNG yang diizinkan.");
            exit();
        }

        if ($upload_ok == 1) {
            if (move_uploaded_file($_FILES["gambar_thumbnail"]["tmp_name"], $target_file)) {
                $gambar_thumbnail = $nama_file_unik;
            } else {
                header("Location: ../tambah_kursus.php?error=Terjadi kesalahan saat mengunggah file.");
                exit();
            }
        }
    }

    // Masukkan data ke database, tambahkan `harga` ke dalam query
    $stmt = $conn->prepare("INSERT INTO kursus (judul, deskripsi, harga, gambar_thumbnail, id_kategori, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdsii", $judul, $deskripsi, $harga, $gambar_thumbnail, $id_kategori, $dibuat_oleh); // d untuk tipe data double (decimal)

    if ($stmt->execute()) {
        header("Location: ../kelola_kursus.php?pesan=Kursus baru berhasil ditambahkan!");
        exit();
    } else {
        header("Location: ../tambah_kursus.php?error=Gagal menyimpan kursus ke database.");
        exit();
    }

    $stmt->close();
    $conn->close();

} else {
    header("Location: ../tambah_kursus.php");
    exit();
}
?>