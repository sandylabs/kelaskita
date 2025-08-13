<?php
session_start();
$page_title = "Kelola Pengguna";

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../auth/login.php?error=Akses ditolak");
    exit();
}

require '../includes/koneksi.php';

// =================================================================
// BAGIAN 1: LOGIKA PAGINATION DAN SEARCH
// =================================================================

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$where_sql = "";
$search_keyword = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_keyword = $_GET['search'];
    $safe_keyword = "%" . $conn->real_escape_string($search_keyword) . "%";
    $where_sql = " WHERE nama LIKE ? OR email LIKE ?";
}

// --- Query untuk menghitung total data (untuk pagination) ---
$total_result_query = "SELECT COUNT(*) as total FROM pengguna" . $where_sql;
$stmt_total = $conn->prepare($total_result_query);
if (!empty($where_sql)) {
    $stmt_total->bind_param("ss", $safe_keyword, $safe_keyword);
}
$stmt_total->execute();
$total_rows = $stmt_total->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);
$stmt_total->close();

// --- Query utama untuk mengambil data pengguna ---
$query = "SELECT * FROM pengguna" . $where_sql . " ORDER BY id ASC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);
if (!empty($where_sql)) {
    $stmt->bind_param("ssii", $safe_keyword, $safe_keyword, $limit, $offset);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}
$stmt->execute();
$result = $stmt->get_result();

require 'templates/header.php';
require 'templates/sidebar.php';
?>

<div class="admin-container">
    <div class="content-card">
        <div class="content-header">
            <h1>Daftar Semua Pengguna</h1>
        </div>

        <?php
        if (isset($_GET['pesan'])) {
            echo '<div class="message success">' . htmlspecialchars($_GET['pesan']) . '<button class="close-alert">&times;</button></div>';
        }
        if (isset($_GET['error'])) {
            echo '<div class="message error">' . htmlspecialchars($_GET['error']) . '<button class="close-alert">&times;</button></div>';
        }
        ?>

        <form action="kelola_pengguna.php" method="GET" class="search-filter-bar">
            <input type="text" name="search" placeholder="Cari nama atau email pengguna..." value="<?php echo htmlspecialchars($search_keyword); ?>">
            <button type="submit" class="btn-filter">Cari</button>
        </form>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Tanggal Bergabung</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['nama']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td>
                                <span class="role-badge <?php echo $row['peran']; ?>">
                                    <?php echo ucfirst($row['peran']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d M Y, H:i', strtotime($row['created_at'])); ?></td>
                            <td class="actions">
                                <a href="edit_pengguna.php?id=<?php echo $row['id']; ?>" class="edit" title="Edit Pengguna"><i class="fa-solid fa-pencil"></i></a>
                                <a href="includes/proses_hapus_pengguna.php?id=<?php echo $row['id']; ?>" class="delete" title="Hapus Pengguna" onclick="return confirm('Peringatan: Menghapus pengguna akan menghapus SEMUA data terkait (pendaftaran, progres, nilai). Aksi ini tidak bisa dibatalkan. Lanjutkan?');"><i class="fa-solid fa-trash-can"></i></a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">Tidak ada pengguna yang ditemukan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>&search=<?php echo $search_keyword; ?>">Sebelumnya</a>
            <?php else: ?>
                <span class="disabled">Sebelumnya</span>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?>&search=<?php echo $search_keyword; ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page + 1; ?>&search=<?php echo $search_keyword; ?>">Selanjutnya</a>
            <?php else: ?>
                <span class="disabled">Selanjutnya</span>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
require 'templates/footer.php';
?>