<?php
session_start();
$page_title = "Detail Kursus";

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../auth/login.php?error=Akses ditolak");
    exit();
}

require '../includes/koneksi.php';

// Cek apakah ID kursus ada di URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: kelola_kursus.php?error=ID Kursus tidak ditemukan");
    exit();
}
$id_kursus = intval($_GET['id']);

// Ambil data kursus yang akan ditampilkan
$stmt_kursus = $conn->prepare("SELECT k.*, kat.nama_kategori FROM kursus k JOIN kategori kat ON k.id_kategori = kat.id WHERE k.id = ?");
$stmt_kursus->bind_param("i", $id_kursus);
$stmt_kursus->execute();
$result_kursus = $stmt_kursus->get_result();
if ($result_kursus->num_rows === 0) {
    header("Location: kelola_kursus.php?error=Kursus tidak ditemukan");
    exit();
}
$kursus = $result_kursus->fetch_assoc();
$stmt_kursus->close();

// Ambil semua modul yang terkait dengan kursus ini
$stmt_modul = $conn->prepare("SELECT * FROM modul WHERE id_kursus = ? ORDER BY urutan ASC");
$stmt_modul->bind_param("i", $id_kursus);
$stmt_modul->execute();
$result_modul = $stmt_modul->get_result();

// Panggil template
require 'templates/header.php';
require 'templates/sidebar.php';
?>

<div class="admin-container">
    <div class="content-card">
        <div class="content-header">
            <h1>Detail Kursus: "<?php echo htmlspecialchars($kursus['judul']); ?>"</h1>
            <a href="kelola_kursus.php" class="btn-add" style="background: #6c757d;">&larr; Kembali ke Daftar Kursus</a>
        </div>
        <p><strong>Kategori:</strong> <?php echo htmlspecialchars($kursus['nama_kategori']); ?></p>
        <p><strong>Deskripsi:</strong> <?php echo nl2br(htmlspecialchars($kursus['deskripsi'])); ?></p>
        <?php if (!empty($kursus['gambar_thumbnail'])): ?>
            <p style="margin-top: 15px;"><strong>Thumbnail:</strong></p>
            <img src="../assets/images/<?php echo htmlspecialchars($kursus['gambar_thumbnail']); ?>" alt="Thumbnail" style="max-width: 250px; border-radius: 8px; margin-top: 5px;">
        <?php endif; ?>
    </div>

    <div class="content-card" style="margin-top: 30px;">
        <div class="content-header">
            <h2>Daftar Modul</h2>
            <a href="tambah_modul.php?id_kursus=<?php echo $id_kursus; ?>" class="btn-add">+ Tambah Modul Baru</a>
        </div>
        
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Urutan</th>
                    <th>Judul Modul</th>
                    <th>Tipe Konten</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_modul && mysqli_num_rows($result_modul) > 0): ?>
                    <?php while ($modul = mysqli_fetch_assoc($result_modul)): ?>
                        <tr>
                            <td><?php echo $modul['urutan']; ?></td>
                            <td><?php echo htmlspecialchars($modul['judul']); ?></td>
                            <td>
                                <?php 
                                    if (!empty($modul['tautan_video'])) {
                                        echo 'Video';
                                    } elseif (!empty($modul['konten'])) {
                                        echo 'Teks';
                                    } else {
                                        echo 'Kosong';
                                    }
                                ?>
                            </td>
                            <td class="actions">
                                <a href="kelola_kuis.php?id_modul=<?php echo $modul['id']; ?>" class="edit" title="Kelola Kuis" style="background-color: #fefce8; color: #a16207;"><i class="fa-solid fa-clipboard-question"></i></a>
                                <a href="edit_modul.php?id=<?php echo $modul['id']; ?>" class="edit" title="Edit Modul"><i class="fa-solid fa-pencil"></i></a>
                                <a href="includes/proses_hapus_modul.php?id=<?php echo $modul['id']; ?>" class="delete" title="Hapus Modul" onclick="return confirm('Yakin ingin menghapus modul ini? Semua kuis di dalamnya juga akan terhapus.');"><i class="fa-solid fa-trash-can"></i></a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">Belum ada modul untuk kursus ini.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
require 'templates/footer.php';
?>