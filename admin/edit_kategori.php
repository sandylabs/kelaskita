<?php
session_start();
$page_title = "Edit Kategori";

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../auth/login.php?error=Akses ditolak");
    exit();
}

require '../includes/koneksi.php';

// Cek apakah ID kategori ada di URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: kelola_kategori.php?error=ID Kategori tidak ditemukan");
    exit();
}
$id_kategori = intval($_GET['id']);

// Ambil data kategori yang akan diedit
$stmt = $conn->prepare("SELECT * FROM kategori WHERE id = ?");
$stmt->bind_param("i", $id_kategori);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    header("Location: kelola_kategori.php?error=Kategori tidak ditemukan");
    exit();
}
$kategori = $result->fetch_assoc();
$stmt->close();

// Panggil template
require 'templates/header.php';
require 'templates/sidebar.php';
?>

<div class="admin-container">
    <div class="content-card">
        <div class="content-header">
            <h1>Edit Kategori: "<?php echo htmlspecialchars($kategori['nama_kategori']); ?>"</h1>
            <a href="kelola_kategori.php" class="btn-add" style="background: #6c757d;">&larr; Kembali</a>
        </div>

        <form action="includes/proses_edit_kategori.php" method="POST">
            <input type="hidden" name="id_kategori" value="<?php echo $kategori['id']; ?>">
            
            <div class="form-group">
                <label for="nama_kategori">Nama Kategori</label>
                <input type="text" id="nama_kategori" name="nama_kategori" value="<?php echo htmlspecialchars($kategori['nama_kategori']); ?>" required>
            </div>
            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="4"><?php echo htmlspecialchars($kategori['deskripsi']); ?></textarea>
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