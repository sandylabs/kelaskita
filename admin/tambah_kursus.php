<?php
session_start();
$page_title = "Tambah Kursus Baru";

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../auth/login.php?error=Akses ditolak");
    exit();
}

require '../includes/koneksi.php';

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
            <h1>Tambah Kursus Baru</h1>
            <a href="kelola_kursus.php" class="btn-add" style="background: #6c757d;">&larr; Kembali</a>
        </div>

        <form action="includes/proses_tambah_kursus.php" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="judul">Judul Kursus</label>
                <input type="text" id="judul" name="judul" required>
            </div>
            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="6" required></textarea>
            </div>
            <div class="form-group">
                <label for="id_kategori">Kategori</label>
                <select id="id_kategori" name="id_kategori" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php while ($kategori = mysqli_fetch_assoc($result_kategori)): ?>
                        <option value="<?php echo $kategori['id']; ?>"><?php echo htmlspecialchars($kategori['nama_kategori']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="gambar_thumbnail">Gambar Thumbnail</label>
                <input type="file" id="gambar_thumbnail" name="gambar_thumbnail" accept="image/*">
                <small>Kosongkan jika tidak ingin mengubah gambar.</small>
            </div>

            <div class="form-group">
                <label for="harga">Harga Kursus (Rp)</label>
                <input type="number" id="harga" name="harga" min="0" value="0" required>
            </div>
            <div class="form-action">
                <button type="submit" class="btn-primary-action">Simpan Kursus</button>
            </div>
        </form>
    </div>
</div>
<?php
require 'templates/footer.php';
?>