<?php
session_start();
$page_title = "Tambah Soal Kuis";

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../auth/login.php?error=Akses ditolak");
    exit();
}

require '../includes/koneksi.php';

// Cek apakah ID modul ada di URL dan valid
if (!isset($_GET['id_modul']) || empty($_GET['id_modul'])) {
    header("Location: kelola_kursus.php?error=ID Modul tidak valid");
    exit();
}
$id_modul = intval($_GET['id_modul']);

// Ambil data modul dan kursus untuk judul dan navigasi
$stmt = $conn->prepare("SELECT m.judul, m.id_kursus, k.judul AS judul_kursus FROM modul m JOIN kursus k ON m.id_kursus = k.id WHERE m.id = ?");
$stmt->bind_param("i", $id_modul);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    header("Location: kelola_kursus.php?error=Modul tidak ditemukan");
    exit();
}
$modul = $result->fetch_assoc();
$stmt->close();

// Panggil template
require 'templates/header.php';
require 'templates/sidebar.php';
?>

<div class="admin-container">
    <div class="content-card">
        <div class="content-header">
            <div>
                <h1>Tambah Soal untuk Modul: "<?php echo htmlspecialchars($modul['judul']); ?>"</h1>
                <p style="margin-top: 5px; color: #6b7280;">Kursus: <?php echo htmlspecialchars($modul['judul_kursus']); ?></p>
            </div>
            <a href="kelola_kuis.php?id_modul=<?php echo $id_modul; ?>" class="btn-add" style="background: #6c757d;">&larr; Kembali ke Kelola Kuis</a>
        </div>

        <form action="includes/proses_tambah_soal.php" method="POST">
            <input type="hidden" name="id_modul" value="<?php echo $id_modul; ?>">
            <input type="hidden" name="id_kursus" value="<?php echo $modul['id_kursus']; ?>">

            <div class="form-group">
                <label for="soal">Teks Soal</label>
                <textarea id="soal" name="soal" rows="4" required></textarea>
            </div>
            
            <div class="form-group">
                <label for="pilihan_a">Pilihan A</label>
                <input type="text" id="pilihan_a" name="pilihan_a" required>
            </div>
            <div class="form-group">
                <label for="pilihan_b">Pilihan B</label>
                <input type="text" id="pilihan_b" name="pilihan_b" required>
            </div>
            <div class="form-group">
                <label for="pilihan_c">Pilihan C</label>
                <input type="text" id="pilihan_c" name="pilihan_c" required>
            </div>
            <div class="form-group">
                <label for="pilihan_d">Pilihan D</label>
                <input type="text" id="pilihan_d" name="pilihan_d" required>
            </div>

            <div class="form-group">
                <label for="jawaban_benar">Jawaban Benar</label>
                <select id="jawaban_benar" name="jawaban_benar" required>
                    <option value="">-- Pilih Jawaban yang Benar --</option>
                    <option value="A">Pilihan A</option>
                    <option value="B">Pilihan B</option>
                    <option value="C">Pilihan C</option>
                    <option value="D">Pilihan D</option>
                </select>
            </div>

            <div class="form-action">
                <button type="submit" class="btn-primary-action">Simpan Soal</button>
            </div>
        </form>
    </div>
</div>
<?php
require 'templates/footer.php';
?>