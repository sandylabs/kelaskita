<?php
session_start();
$page_title = "Tambah Modul Baru";

// Keamanan & koneksi
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../auth/login.php?error=Akses ditolak");
    exit();
}
require '../includes/koneksi.php';

// Cek ID Kursus
if (!isset($_GET['id_kursus']) || empty($_GET['id_kursus'])) {
    header("Location: kelola_kursus.php?error=ID Kursus tidak valid");
    exit();
}
$id_kursus = intval($_GET['id_kursus']);

// Ambil judul kursus
$stmt = $conn->prepare("SELECT judul FROM kursus WHERE id = ?");
$stmt->bind_param("i", $id_kursus);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    header("Location: kelola_kursus.php?error=Kursus tidak ditemukan");
    exit();
}
$kursus = $result->fetch_assoc();
$stmt->close();

require 'templates/header.php';
require 'templates/sidebar.php';
?>
<script src="https://cdn.tiny.cloud/1/tr85vet6cyl7ce9q24zyh7oy5pi69zpknmcgoju139xquv3d/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>

<script>
  tinymce.init({
    selector: 'textarea#konten', // Menargetkan textarea dengan ID 'konten'
    plugins: 'lists link image table code help wordcount',
    toolbar: 'undo redo | blocks | bold italic | alignleft aligncenter alignright | bullist numlist outdent indent | link image'
  });
</script>

<div class="admin-container">
    <div class="content-card">
        <div class="content-header">
            <h1>Tambah Modul untuk Kursus: "<?php echo htmlspecialchars($kursus['judul']); ?>"</h1>
            <a href="detail_kursus.php?id=<?php echo $id_kursus; ?>" class="btn-add" style="background: #6c757d;">&larr; Kembali ke Detail Kursus</a>
        </div>

        <form action="includes/proses_tambah_modul.php" method="POST">
            <input type="hidden" name="id_kursus" value="<?php echo $id_kursus; ?>">
            
            <div class="form-group">
                <label for="judul">Judul Modul</label>
                <input type="text" id="judul" name="judul" required>
            </div>
            <div class="form-group">
                <label for="urutan">Nomor Urutan</label>
                <input type="number" id="urutan" name="urutan" required min="1" placeholder="Contoh: 1">
                <small>Menentukan urutan modul di halaman belajar.</small>
            </div>
            <div class="form-group">
                <label for="konten">Konten Teks</label>
                <textarea id="konten" name="konten" rows="15"></textarea>
            </div>
            <div class="form-group">
                <label for="tautan_video">ID Video YouTube</label>
                <input type="text" id="tautan_video" name="tautan_video" placeholder="Contoh: dQw4w9WgXcQ">
                <small>Isi bagian ini jika modul Anda berbasis video. Kosongkan jika hanya teks.</small>
            </div>
            <div class="form-action">
                <button type="submit" class="btn-primary-action">Simpan Modul</button>
            </div>
        </form>
    </div>
</div>
<?php
require 'templates/footer.php';
?>