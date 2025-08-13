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
    $judul = $_POST['judul'];
    $deskripsi = $_POST['deskripsi'];
    $id_kategori = $_POST['id_kategori'];
    $dibuat_oleh = $_SESSION['user_id']; // ID admin yang sedang login

    $gambar_thumbnail = '';
    $upload_ok = 1;

    // Logika untuk menangani upload gambar thumbnail
    if (isset($_FILES['gambar_thumbnail']) && $_FILES['gambar_thumbnail']['error'] == 0) {
        $target_dir = "../../assets/images/"; // Direktori penyimpanan gambar
        $nama_file_asli = basename($_FILES["gambar_thumbnail"]["name"]);
        $tipe_file = strtolower(pathinfo($nama_file_asli, PATHINFO_EXTENSION));
        
        // Buat nama file unik untuk mencegah penimpaan file
        $nama_file_unik = uniqid() . '.' . $tipe_file;
        $target_file = $target_dir . $nama_file_unik;

        // Cek apakah file adalah gambar asli
        $check = getimagesize($_FILES["gambar_thumbnail"]["tmp_name"]);
        if($check === false) {
            $upload_ok = 0;
            header("Location: ../tambah_kursus.php?error=File yang diunggah bukan gambar.");
            exit();
        }

        // Batasi tipe file
        if($tipe_file != "jpg" && $tipe_file != "png" && $tipe_file != "jpeg") {
            $upload_ok = 0;
            header("Location: ../tambah_kursus.php?error=Maaf, hanya format JPG, JPEG, & PNG yang diizinkan.");
            exit();
        }

        // Jika semua pengecekan lolos, coba unggah file
        if ($upload_ok == 1) {
            if (move_uploaded_file($_FILES["gambar_thumbnail"]["tmp_name"], $target_file)) {
                $gambar_thumbnail = $nama_file_unik; // Simpan nama file unik ke database
            } else {
                header("Location: ../tambah_kursus.php?error=Terjadi kesalahan saat mengunggah file.");
                exit();
            }
        }
    }

    // Masukkan data ke database
    $stmt = $conn->prepare("INSERT INTO kursus (judul, deskripsi, gambar_thumbnail, id_kategori, dibuat_oleh) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssii", $judul, $deskripsi, $gambar_thumbnail, $id_kategori, $dibuat_oleh);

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
    // Jika diakses langsung, kembalikan ke halaman tambah
    header("Location: ../tambah_kursus.php");
    exit();
}
?>