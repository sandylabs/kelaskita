<?php
session_start();
$page_title = "Kelola Kursus";

// Keamanan: Cek sesi login dan peran admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../auth/login.php?error=Akses ditolak");
    exit();
}

require '../includes/koneksi.php';

// =================================================================
// BAGIAN 1: LOGIKA PAGINATION, SEARCH, DAN FILTER
// =================================================================

$limit = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$where_clauses = [];
$search_keyword = '';
$category_filter = '';

if (isset($_GET['kategori']) && !empty($_GET['kategori'])) {
    $category_filter = $_GET['kategori'];
    $where_clauses[] = "kursus.id_kategori = " . intval($category_filter);
}

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_keyword = $_GET['search'];
    $safe_keyword = "%" . $conn->real_escape_string($search_keyword) . "%";
    $where_clauses[] = "kursus.judul LIKE '" . $safe_keyword . "'";
}

$where_sql = "";
if (!empty($where_clauses)) {
    $where_sql = " WHERE " . implode(' AND ', $where_clauses);
}

$total_result_query = "SELECT COUNT(*) as total FROM kursus" . $where_sql;
$total_result = mysqli_query($conn, $total_result_query);
$total_rows = mysqli_fetch_assoc($total_result)['total'];
$total_pages = ceil($total_rows / $limit);

$query = "SELECT kursus.*, kategori.nama_kategori, pengguna.nama AS nama_pembuat 
          FROM kursus 
          JOIN kategori ON kursus.id_kategori = kategori.id
          JOIN pengguna ON kursus.dibuat_oleh = pengguna.id
          $where_sql
          ORDER BY kursus.id DESC
          LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);

$query_kategori = "SELECT * FROM kategori ORDER BY nama_kategori ASC";
$result_kategori = mysqli_query($conn, $query_kategori);

require 'templates/header.php';
require 'templates/sidebar.php';
?>

<div class="admin-container">
    <div class="content-card">
        <div class="content-header">
            <h1>Daftar Semua Kursus</h1>
            <a href="tambah_kursus.php" class="btn-add">+ Tambah Kursus Baru</a>
        </div>
        
        <?php
        if (isset($_GET['pesan'])) {
            echo '<div class="message success">' . htmlspecialchars($_GET['pesan']) . '<button class="close-alert">&times;</button></div>';
        }
        if (isset($_GET['error'])) {
            echo '<div class="message error">' . htmlspecialchars($_GET['error']) . '<button class="close-alert">&times;</button></div>';
        }
        ?>

        <form action="kelola_kursus.php" method="GET" class="search-filter-bar">
            <input type="text" name="search" placeholder="Cari judul kursus..." value="<?php echo htmlspecialchars($search_keyword); ?>">
            <div class="select-wrapper">
                <select name="kategori">
                    <option value="">Semua Kategori</option>
                    <?php mysqli_data_seek($result_kategori, 0); ?>
                    <?php while ($kategori = mysqli_fetch_assoc($result_kategori)) : ?>
                    <option value="<?php echo $kategori['id']; ?>" <?php if ($kategori['id'] == $category_filter) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn-filter">Cari</button>
        </form>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Judul Kursus</th>
                    <th>Kategori</th>
                    <th>Pembuat</th>
                    <th>Tanggal Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                <?php $nomor = $offset + 1; ?>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?php echo $nomor++; ?></td>
                    <td><a href="detail_kursus.php?id=<?php echo $row['id']; ?>" style="font-weight: 600; text-decoration: none; color: var(--primary);"><?php echo htmlspecialchars($row['judul']); ?></a></td>
                    <td><?php echo htmlspecialchars($row['nama_kategori']); ?></td>
                    <td><?php echo htmlspecialchars($row['nama_pembuat']); ?></td>
                    <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                    <td class="actions">
                        <a href="edit_kursus.php?id=<?php echo $row['id']; ?>" class="edit" title="Edit"><i class="fa-solid fa-pencil"></i></a>
                        <a href="includes/proses_hapus_kursus.php?id=<?php echo $row['id']; ?>" class="delete" title="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus kursus ini?');"><i class="fa-solid fa-trash-can"></i></a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center;">Tidak ada kursus yang ditemukan.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="pagination">
            <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo $search_keyword; ?>&kategori=<?php echo $category_filter; ?>">Sebelumnya</a>
            <?php else: ?>
            <span class="disabled">Sebelumnya</span>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <?php if ($i == $page): ?>
            <span class="active"><?php echo $i; ?></span>
            <?php else: ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo $search_keyword; ?>&kategori=<?php echo $category_filter; ?>"><?php echo $i; ?></a>
            <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo $search_keyword; ?>&kategori=<?php echo $category_filter; ?>">Selanjutnya</a>
            <?php else: ?>
            <span class="disabled">Selanjutnya</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
require 'templates/footer.php';
?>