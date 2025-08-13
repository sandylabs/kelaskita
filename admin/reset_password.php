<?php
session_start();
$page_title = "Reset Password Pengguna";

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

$stmt = $conn->prepare("SELECT nama, email FROM pengguna WHERE id = ?");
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
            <h1>Reset Password untuk: "<?php echo htmlspecialchars($pengguna['nama']); ?>"</h1>
            <a href="edit_pengguna.php?id=<?php echo $id_pengguna; ?>" class="btn-add" style="background: #6c757d;">&larr; Kembali</a>
        </div>
        
        <p style="font-size: 14px; color: #6b7280; margin-bottom: 20px;">
            Anda akan mengatur ulang password untuk pengguna dengan email: <strong><?php echo htmlspecialchars($pengguna['email']); ?></strong>.
            Harap berikan password baru ini kepada pengguna secara langsung.
        </p>

        <form action="includes/proses_reset_password.php" method="POST">
            <input type="hidden" name="id_pengguna" value="<?php echo $id_pengguna; ?>">
            <div class="form-group">
                <label for="password">Password Baru</label>
                <div class="password-wrapper" style="max-width: 400px;">
                    <input type="password" id="password" name="new_password" required>
                    <span class="toggle-password" onclick="togglePasswordVisibility()"><i class="fa-solid fa-eye" id="eye-icon"></i></span>
                </div>
            </div>
            <div class="form-action">
                <button type="submit" class="btn-primary-action">Simpan Password Baru</button>
            </div>
        </form>
    </div>
</div>

<script>
function togglePasswordVisibility() {
    const passwordInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eye-icon');
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        eyeIcon.classList.remove('fa-eye');
        eyeIcon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        eyeIcon.classList.remove('fa-eye-slash');
        eyeIcon.classList.add('fa-eye');
    }
}
</script>
<?php
require 'templates/footer.php';
?>