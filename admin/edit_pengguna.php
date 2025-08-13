<?php
session_start();
$page_title = "Edit Peran Pengguna";

if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../auth/login.php?error=Akses ditolak");
    exit();
}
require '../includes/koneksi.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: kelola_pengguna.php?error=ID Pengguna tidak ditemukan");
    exit();
}
$id_pengguna = intval($_GET['id']);

$stmt = $conn->prepare("SELECT * FROM pengguna WHERE id = ?");
$stmt->bind_param("i", $id_pengguna);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    header("Location: kelola_pengguna.php?error=Pengguna tidak ditemukan");
    exit();
}
$pengguna = $result->fetch_assoc();
$stmt->close();

require 'templates/header.php';
require 'templates/sidebar.php';
?>

<div class="admin-container">
    <div class="content-card">
        <div class="content-header">
            <h1>Edit Pengguna: "<?php echo htmlspecialchars($pengguna['nama']); ?>"</h1>
            <a href="kelola_pengguna.php" class="btn-add" style="background: #6c757d;">&larr; Kembali</a>
        </div>

        <form action="includes/proses_edit_pengguna.php" method="POST">
            <input type="hidden" name="id_pengguna" value="<?php echo $pengguna['id']; ?>">

            <div class="form-group"><label>Nama</label><input type="text" value="<?php echo htmlspecialchars($pengguna['nama']); ?>" disabled></div>
            <div class="form-group"><label>Email</label><input type="text" value="<?php echo htmlspecialchars($pengguna['email']); ?>" disabled></div>

            <div class="form-group">
                <label for="peran">Peran (Role)</label>
                <select id="peran" name="peran" required>
                    <option value="siswa" <?php if($pengguna['peran'] == 'siswa') echo 'selected'; ?>>Siswa</option>
                    <option value="admin" <?php if($pengguna['peran'] == 'admin') echo 'selected'; ?>>Admin</option>
                </select>
            </div>

            <div class="form-action">
                <button type="submit" class="btn-primary-action">Simpan Perubahan Peran</button>
            </div>
        </form>

        <hr style="margin: 30px 0; border: 1px solid #f1f5f9;">
        <div class="form-group">
            <label>Reset Password</label>
            <p style="font-size: 14px; color: #6b7280; margin-bottom: 10px;">Klik tombol di bawah untuk mengatur ulang password pengguna ini. Anda akan diarahkan ke halaman baru.</p>
            <a href="reset_password.php?id=<?php echo $pengguna['id']; ?>" class="btn-add" style="background-color: #b91c1c;">Reset Password Pengguna</a>
        </div>

    </div>
</div>

<?php
require 'templates/footer.php';
?>