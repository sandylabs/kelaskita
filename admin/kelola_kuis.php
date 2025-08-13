<?php
session_start();
$page_title = "Kelola Kuis";

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../auth/login.php?error=Akses ditolak");
    exit();
}

require '../includes/koneksi.php';

// Cek apakah ID modul ada di URL
if (!isset($_GET['id_modul']) || empty($_GET['id_modul'])) {
    header("Location: kelola_kursus.php?error=ID Modul tidak ditemukan");
    exit();
}
$id_modul = intval($_GET['id_modul']);

// Ambil data modul dan kursus untuk judul dan navigasi
$stmt_modul = $conn->prepare("SELECT m.id, m.judul, m.id_kursus, k.judul as judul_kursus FROM modul m JOIN kursus k ON m.id_kursus = k.id WHERE m.id = ?");
$stmt_modul->bind_param("i", $id_modul);
$stmt_modul->execute();
$result_modul = $stmt_modul->get_result();
if ($result_modul->num_rows === 0) {
    header("Location: kelola_kursus.php?error=Modul tidak ditemukan");
    exit();
}
$modul = $result_modul->fetch_assoc();
$stmt_modul->close();

// Ambil semua soal kuis yang terkait dengan modul ini
$stmt_kuis = $conn->prepare("SELECT * FROM kuis WHERE id_modul = ? ORDER BY id ASC");
$stmt_kuis->bind_param("i", $id_modul);
$stmt_kuis->execute();
$result_kuis = $stmt_kuis->get_result();

// Panggil template
require 'templates/header.php';
require 'templates/sidebar.php';
?>

<div class="admin-container">
    <div class="content-card">
        <div class="content-header">
            <div>
                <h1>Kelola Kuis untuk Modul: "<?php echo htmlspecialchars($modul['judul']); ?>"</h1>
                <p style="margin-top: 5px; color: #6b7280;">Kursus: <?php echo htmlspecialchars($modul['judul_kursus']); ?></p>
            </div>
            <a href="detail_kursus.php?id=<?php echo $modul['id_kursus']; ?>" class="btn-add" style="background: #6c757d;">&larr; Kembali ke Detail Kursus</a>
        </div>
        
        <div style="text-align: right; margin-bottom: 20px;">
             <a href="tambah_soal.php?id_modul=<?php echo $id_modul; ?>" class="btn-add">+ Tambah Soal Baru</a>
        </div>
        
        <table class="admin-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Soal</th>
                    <th>Jawaban Benar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_kuis && mysqli_num_rows($result_kuis) > 0): ?>
                    <?php $nomor = 1; ?>
                    <?php while ($kuis = mysqli_fetch_assoc($result_kuis)): ?>
                        <tr>
                            <td><?php echo $nomor++; ?></td>
                            <td><?php echo htmlspecialchars(substr($kuis['soal'], 0, 100)); ?>...</td>
                            <td><strong><?php echo $kuis['jawaban_benar']; ?>:</strong> <?php echo htmlspecialchars($kuis['pilihan_' . strtolower($kuis['jawaban_benar'])]); ?></td>
                            <td class="actions">
                                <a href="edit_soal.php?id=<?php echo $kuis['id']; ?>" class="edit" title="Edit Soal"><i class="fa-solid fa-pencil"></i></a>
                                <a href="includes/proses_hapus_soal.php?id=<?php echo $kuis['id']; ?>" class="delete" title="Hapus Soal" onclick="return confirm('Apakah Anda yakin ingin menghapus soal ini?');"><i class="fa-solid fa-trash-can"></i></a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">Belum ada soal untuk modul ini.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
require 'templates/footer.php';
?>