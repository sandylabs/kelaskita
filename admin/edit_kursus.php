<?php
session_start();
$page_title = "Edit Kursus";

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

// Ambil data kursus yang akan diedit dari database
$stmt = $conn->prepare("SELECT * FROM kursus WHERE id = ?");
$stmt->bind_param("i", $id_kursus);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    header("Location: kelola_kursus.php?error=Kursus tidak ditemukan");
    exit();
}
$kursus = $result->fetch_assoc();
$stmt->close();

// Ambil semua data kategori untuk ditampilkan di dropdown
$query_kategori = "SELECT * FROM kategori ORDER BY nama_kategori ASC";
$result_kategori = mysqli_query($conn, $query_kategori);

// Panggil template
require 'templates/header.php';
require 'templates/sidebar.php';
?>

<div class="admin-container">
    <div class="content-card">
        <div class="content-header">
            <h1>Edit Kursus: "<?php echo htmlspecialchars($kursus['judul']); ?>"</h1>
            <a href="kelola_kursus.php" class="btn-add" style="background: #6c757d;">&larr; Kembali</a>
        </div>

        <form action="includes/proses_edit_kursus.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id_kursus" value="<?php echo $kursus['id']; ?>">
            
            <div class="form-group">
                <label for="judul">Judul Kursus</label>
                <input type="text" id="judul" name="judul" value="<?php echo htmlspecialchars($kursus['judul']); ?>" required>
            </div>
            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="6" required><?php echo htmlspecialchars($kursus['deskripsi']); ?></textarea>
            </div>
            <div class="form-group">
                <label for="id_kategori">Kategori</label>
                <select id="id_kategori" name="id_kategori" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php while ($kategori = mysqli_fetch_assoc($result_kategori)): ?>
                        <option value="<?php echo $kategori['id']; ?>" <?php if($kategori['id'] == $kursus['id_kategori']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="gambar_thumbnail">Ganti Gambar Thumbnail</label>
                <input type="file" id="gambar_thumbnail" name="gambar_thumbnail" accept="image/*">
                <?php if (!empty($kursus['gambar_thumbnail'])): ?>
                    <p style="margin-top: 10px;">
                        Gambar saat ini: 
                        <img src="../assets/images/<?php echo htmlspecialchars($kursus['gambar_thumbnail']); ?>" alt="Thumbnail" width="100" style="vertical-align: middle; margin-left: 10px;">
                    </p>
                <?php endif; ?>
                <small>Kosongkan jika tidak ingin mengubah gambar.</small>
            </div>

            <div class="form-group">
                <label for="harga">Harga Kursus (Rp)</label>
                <input type="number" id="harga" name="harga" min="0" value="<?php echo htmlspecialchars($kursus['harga']); ?>" required>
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