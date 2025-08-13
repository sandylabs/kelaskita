<?php
session_start();
$page_title = "Edit Modul";

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../auth/login.php?error=Akses ditolak");
    exit();
}

require '../includes/koneksi.php';

// Cek apakah ID modul ada di URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: kelola_kursus.php?error=ID Modul tidak ditemukan");
    exit();
}
$id_modul = intval($_GET['id']);

// Ambil data modul yang akan diedit
$stmt = $conn->prepare("SELECT * FROM modul WHERE id = ?");
$stmt->bind_param("i", $id_modul);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    header("Location: kelola_kursus.php?error=Modul tidak ditemukan");
    exit();
}
$modul = $result->fetch_assoc();
$stmt->close();

// Ambil judul kursus untuk ditampilkan di halaman
$stmt_kursus = $conn->prepare("SELECT judul FROM kursus WHERE id = ?");
$stmt_kursus->bind_param("i", $modul['id_kursus']);
$stmt_kursus->execute();
$kursus = $stmt_kursus->get_result()->fetch_assoc();
$stmt_kursus->close();

// Panggil template
require 'templates/header.php';
require 'templates/sidebar.php';
?>

<script src="https://cdn.tiny.cloud/1/tr85vet6cyl7ce9q24zyh7oy5pi69zpknmcgoju139xquv3d/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>

<script>
  tinymce.init({
    selector: 'textarea#konten',
    plugins: 'lists link image table code help wordcount',
    toolbar: 'undo redo | blocks | bold italic | alignleft aligncenter alignright | bullist numlist outdent indent | link image'
  });
</script>

<div class="admin-container">
    <div class="content-card">
        <div class="content-header">
            <h1>Edit Modul untuk Kursus: "<?php echo htmlspecialchars($kursus['judul']); ?>"</h1>
            <a href="detail_kursus.php?id=<?php echo $modul['id_kursus']; ?>" class="btn-add" style="background: #6c757d;">&larr; Kembali ke Detail Kursus</a>
        </div>

        <form action="includes/proses_edit_modul.php" method="POST">
            <input type="hidden" name="id_modul" value="<?php echo $modul['id']; ?>">
            <input type="hidden" name="id_kursus" value="<?php echo $modul['id_kursus']; ?>">
            
            <div class="form-group">
                <label for="judul">Judul Modul</label>
                <input type="text" id="judul" name="judul" value="<?php echo htmlspecialchars($modul['judul']); ?>" required>
            </div>
            <div class="form-group">
                <label for="urutan">Nomor Urutan</label>
                <input type="number" id="urutan" name="urutan" value="<?php echo htmlspecialchars($modul['urutan']); ?>" required min="1">
            </div>
            <div class="form-group">
                <label for="konten">Konten Teks</label>
                <textarea id="konten" name="konten" rows="15"><?php echo htmlspecialchars($modul['konten']); ?></textarea>
            </div>
            <div class="form-group">
                <label for="tautan_video">ID Video YouTube</label>
                <input type="text" id="tautan_video" name="tautan_video" value="<?php echo htmlspecialchars($modul['tautan_video']); ?>" placeholder="Contoh: dQw4w9WgXcQ">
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