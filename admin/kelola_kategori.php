<?php
session_start();
$page_title = "Kelola Kategori";

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../auth/login.php?error=Akses ditolak");
    exit();
}

require '../includes/koneksi.php';

// =================================================================
// BAGIAN 1: LOGIKA PAGINATION DAN SEARCH
// =================================================================

// --- Pagination Logic ---
$limit = 5; // Jumlah kategori per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// --- Search Logic ---
$where_sql = "";
$search_keyword = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_keyword = $_GET['search'];
    $safe_keyword = "%" . $conn->real_escape_string($search_keyword) . "%";
    $where_sql = " WHERE nama_kategori LIKE ?";
}

// --- Query untuk menghitung total data (untuk pagination) ---
$total_result_query = "SELECT COUNT(*) as total FROM kategori" . $where_sql;
$stmt_total = $conn->prepare($total_result_query);
if (!empty($where_sql)) {
    $stmt_total->bind_param("s", $safe_keyword);
}
$stmt_total->execute();
$total_rows = $stmt_total->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);
$stmt_total->close();

// --- Query utama untuk mengambil data kategori dengan filter dan pagination ---
$query = "SELECT * FROM kategori" . $where_sql . " ORDER BY nama_kategori ASC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);
if (!empty($where_sql)) {
    $stmt->bind_param("sii", $safe_keyword, $limit, $offset);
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
            <h1>Manajemen Kategori Kursus</h1>
            <a href="tambah_kategori.php" class="btn-add">+ Tambah Kategori</a>
        </div>

        <?php if (isset($_GET['pesan'])) {
        echo '<div class="message success">' . htmlspecialchars($_GET['pesan']) . '<button class="close-alert">&times;</button></div>';}
        if (isset($_GET['error'])) {
        echo '<div class="message error">' . htmlspecialchars($_GET['error']) . '<button class="close-alert">&times;</button></div>';} ?>

        <form action="kelola_kategori.php" method="GET" class="search-filter-bar">
            <input type="text" name="search" placeholder="Cari nama kategori..."
                value="<?php echo htmlspecialchars($search_keyword); ?>">
            <button type="submit" class="btn-filter">Cari</button>
        </form>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                <?php $nomor = $offset + 1; // Penomoran dimulai dari offset + 1 ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $nomor++; ?></td>
                    <td><strong><?php echo htmlspecialchars($row['nama_kategori']); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['deskripsi']); ?></td>
                    <td class="actions">
                        <a href="edit_kategori.php?id=<?php echo $row['id']; ?>" class="edit" title="Edit Kategori"><i
                                class="fa-solid fa-pencil"></i></a>
                        <a href="includes/proses_hapus_kategori.php?id=<?php echo $row['id']; ?>" class="delete"
                            title="Hapus Kategori"
                            onclick="return confirm('Peringatan: Menghapus kategori hanya akan berhasil jika tidak ada kursus yang menggunakan kategori ini. Lanjutkan?');"><i
                                class="fa-solid fa-trash-can"></i></a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center;">Tidak ada kategori yang ditemukan.</td>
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

<?php require 'templates/footer.php'; ?>