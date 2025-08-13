<?php
session_start();
$page_title = "Tambah Kategori Baru";

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../auth/login.php?error=Akses ditolak");
    exit();
}

require '../includes/koneksi.php'; // Koneksi ke database
require 'templates/header.php';    // Template header
require 'templates/sidebar.php';    // Template sidebar
?>

<div class="admin-container">
    <div class="content-card">
        <div class="content-header">
            <h1>Tambah Kategori Baru</h1>
            <a href="kelola_kategori.php" class="btn-add" style="background: #6c757d;">&larr; Kembali</a>
        </div>

        <form action="includes/proses_tambah_kategori.php" method="POST">
            <div class="form-group">
                <label for="nama_kategori">Nama Kategori</label>
                <input type="text" id="nama_kategori" name="nama_kategori" required>
            </div>
            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="4"></textarea>
            </div>
            <div class="form-action">
                <button type="submit" class="btn-primary-action">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>
<?php
require 'templates/footer.php'; // Template footer
?>