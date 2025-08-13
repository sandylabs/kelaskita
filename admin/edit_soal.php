<?php
session_start();
$page_title = "Edit Soal Kuis";

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../auth/login.php?error=Akses ditolak");
    exit();
}

require '../includes/koneksi.php';

// Cek apakah ID kuis (soal) ada di URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: kelola_kursus.php?error=ID Soal tidak ditemukan");
    exit();
}
$id_kuis = intval($_GET['id']);

// Ambil data soal yang akan diedit
$stmt_kuis = $conn->prepare("SELECT * FROM kuis WHERE id = ?");
$stmt_kuis->bind_param("i", $id_kuis);
$stmt_kuis->execute();
$result_kuis = $stmt_kuis->get_result();
if ($result_kuis->num_rows === 0) {
    header("Location: kelola_kursus.php?error=Soal tidak ditemukan");
    exit();
}
$kuis = $result_kuis->fetch_assoc();
$stmt_kuis->close();

// Ambil data modul dan kursus untuk navigasi
$stmt_modul = $conn->prepare("SELECT m.judul, m.id_kursus, k.judul AS judul_kursus FROM modul m JOIN kursus k ON m.id_kursus = k.id WHERE m.id = ?");
$stmt_modul->bind_param("i", $kuis['id_modul']);
$stmt_modul->execute();
$modul = $stmt_modul->get_result()->fetch_assoc();
$stmt_modul->close();

// Panggil template
require 'templates/header.php';
require 'templates/sidebar.php';
?>

<div class="admin-container">
    <div class="content-card">
        <div class="content-header">
            <div>
                <h1>Edit Soal untuk Modul: "<?php echo htmlspecialchars($modul['judul']); ?>"</h1>
                 <p style="margin-top: 5px; color: #6b7280;">Kursus: <?php echo htmlspecialchars($modul['judul_kursus']); ?></p>
            </div>
            <a href="kelola_kuis.php?id_modul=<?php echo $kuis['id_modul']; ?>" class="btn-add" style="background: #6c757d;">&larr; Kembali ke Kelola Kuis</a>
        </div>

        <form action="includes/proses_edit_soal.php" method="POST">
            <input type="hidden" name="id_kuis" value="<?php echo $kuis['id']; ?>">
            <input type="hidden" name="id_modul" value="<?php echo $kuis['id_modul']; ?>">
            
            <div class="form-group">
                <label for="soal">Teks Soal</label>
                <textarea id="soal" name="soal" rows="4" required><?php echo htmlspecialchars($kuis['soal']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="pilihan_a">Pilihan A</label>
                <input type="text" id="pilihan_a" name="pilihan_a" value="<?php echo htmlspecialchars($kuis['pilihan_a']); ?>" required>
            </div>
            <div class="form-group">
                <label for="pilihan_b">Pilihan B</label>
                <input type="text" id="pilihan_b" name="pilihan_b" value="<?php echo htmlspecialchars($kuis['pilihan_b']); ?>" required>
            </div>
            <div class="form-group">
                <label for="pilihan_c">Pilihan C</label>
                <input type="text" id="pilihan_c" name="pilihan_c" value="<?php echo htmlspecialchars($kuis['pilihan_c']); ?>" required>
            </div>
            <div class="form-group">
                <label for="pilihan_d">Pilihan D</label>
                <input type="text" id="pilihan_d" name="pilihan_d" value="<?php echo htmlspecialchars($kuis['pilihan_d']); ?>" required>
            </div>

            <div class="form-group">
                <label for="jawaban_benar">Jawaban Benar</label>
                <select id="jawaban_benar" name="jawaban_benar" required>
                    <option value="A" <?php if($kuis['jawaban_benar'] == 'A') echo 'selected'; ?>>Pilihan A</option>
                    <option value="B" <?php if($kuis['jawaban_benar'] == 'B') echo 'selected'; ?>>Pilihan B</option>
                    <option value="C" <?php if($kuis['jawaban_benar'] == 'C') echo 'selected'; ?>>Pilihan C</option>
                    <option value="D" <?php if($kuis['jawaban_benar'] == 'D') echo 'selected'; ?>>Pilihan D</option>
                </select>
            </div>

            <div class="form-action">
                <button type="submit" class="btn-primary-action">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?php
require 'templates/footer.php';
?>