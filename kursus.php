<?php
session_start();
require 'includes/koneksi.php';

// --- (Logika PHP di bagian atas tetap sama, tidak ada perubahan) ---
$status_pendaftaran = [];
$rata_rata_skor = [];
if (isset($_SESSION['user_id'])) {
    $id_pengguna = $_SESSION['user_id'];
    $query_status = "SELECT id_kursus, status FROM pendaftaran WHERE id_pengguna = ?";
    $stmt_status = $conn->prepare($query_status);
    $stmt_status->bind_param("i", $id_pengguna);
    $stmt_status->execute();
    $result_status = $stmt_status->get_result();
    while ($row = $result_status->fetch_assoc()) {
        $status_pendaftaran[$row['id_kursus']] = $row['status'];
    }
    $stmt_status->close();
    $query_avg_skor = "SELECT k.id as id_kursus, AVG(hk.skor) as avg_skor FROM hasil_kuis hk JOIN modul m ON hk.id_modul = m.id JOIN kursus k ON m.id_kursus = k.id WHERE hk.id_pengguna = ? GROUP BY k.id";
    $stmt_avg = $conn->prepare($query_avg_skor);
    $stmt_avg->bind_param("i", $id_pengguna);
    $stmt_avg->execute();
    $result_avg = $stmt_avg->get_result();
    while ($row = $result_avg->fetch_assoc()){
        $rata_rata_skor[$row['id_kursus']] = round($row['avg_skor']);
    }
    $stmt_avg->close();
}

$search_keyword = '';
$category_filter = '';
$where_clauses = [];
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
$limit = 6; // Menampilkan 6 kursus per halaman
$total_pages = ceil($total_rows / $limit);
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$query_kursus = "SELECT kursus.*, kategori.nama_kategori, pengguna.nama AS nama_pengguna FROM kursus JOIN kategori ON kursus.id_kategori = kategori.id JOIN pengguna ON kursus.dibuat_oleh = pengguna.id" . $where_sql . " ORDER BY kursus.created_at DESC LIMIT $limit OFFSET $offset";
$result_kursus = mysqli_query($conn, $query_kursus);
$query_kategori = "SELECT * FROM kategori ORDER BY nama_kategori ASC";
$result_kategori = mysqli_query($conn, $query_kategori);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Daftar Kursus - KelasKita</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .page-header { background: linear-gradient(135deg, #4F46E5, #3730A3); color: white; padding: 50px 20px; text-align: center; border-bottom: 5px solid var(--accent); }
        .page-header h1 { font-size: 36px; font-weight: 700; margin-bottom: 10px; }
        .search-filter-container { background: #fff; padding: 20px; margin-top: -40px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1); position: relative; z-index: 10; }
        .search-filter-bar { display: flex; gap: 15px; align-items: center; }
        .search-filter-bar input, .search-filter-bar select { width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 15px; }
        .search-filter-bar button { height: 48px; padding: 12px 25px; border: none; border-radius: 8px; background: var(--accent); color: #92400e; font-size: 16px; font-weight: 600; cursor: pointer; transition: transform 0.2s; }
        .search-filter-bar button:hover { transform: scale(1.05); }
        .course-grid { padding: 60px 0; }
        .no-results { text-align: center; padding: 80px 20px; background: var(--bg-light); border-radius: 12px; grid-column: 1 / -1; }
        .no-results h3 { font-size: 24px; color: var(--secondary); margin-bottom: 10px; }
        .no-results p { font-size: 16px; color: #555; }
        .course-card { position: relative; display: flex; flex-direction: column; }
        .course-card-content { flex-grow: 1; }
        .status-badge { position: absolute; top: 10px; right: 10px; background-color: #10b981; color: white; padding: 5px 12px; font-size: 12px; font-weight: 600; border-radius: 20px; z-index: 5; }
        .page-notification { padding: 15px; margin-bottom: 20px; border-radius: 8px; background-color: #dcfce7; color: #16a34a; font-weight: 500; }
        .score-info { display: flex; justify-content: space-between; align-items: center; padding: 10px 16px; border-top: 1px solid #f0f0f0; background: #fafafa; font-size: 14px; }
        .score-info .label { color: #555; }
        .score-info .value { font-weight: 700; color: var(--primary); font-size: 16px; }
        .thumbnail-fallback { display: flex; align-items: center; justify-content: center; height: 160px; background: var(--primary); color: white; text-align: center; font-size: 20px; font-weight: 600; padding: 15px; }
    </style>
</head>
<body>
    <header>
        <div style="font-weight: bold; font-size: 22px; color: var(--primary);">📘 KelasKita</div>
        <nav>
            <a href="index.php">Beranda</a>
            <a href="kursus.php">Kursus</a>
            <a href="dashboard.php">Dashboard</a>
        </nav>
        <div>
            <?php if (isset($_SESSION['user_id'])): ?><span style="margin-right: 15px;">Halo, <strong><?php echo htmlspecialchars($_SESSION['user_nama']); ?></strong>!</span><a class="btn-register" href="auth/logout.php">Logout</a><?php else: ?><a class="btn-login" href="auth/login.php">Login</a><a class="btn-register" href="auth/register.php">Daftar</a><?php endif; ?>
        </div>
    </header>

    <main>
        <section class="page-header">
            <h1>Jelajahi Semua Kursus</h1>
            <p>Temukan kursus yang tepat untuk meningkatkan keahlianmu.</p>
        </section>

        <div class="container">
            <?php if (isset($_GET['pesan'])): ?><div class="page-notification" style="margin-top: 20px;"><?php echo htmlspecialchars($_GET['pesan']); ?></div><?php endif; ?>
            <div class="search-filter-container" style="margin-top: 20px;">
                <form action="kursus.php" method="GET" class="search-filter-bar">
                    <input type="text" name="search" placeholder="Ketik judul kursus..." value="<?php echo htmlspecialchars($search_keyword); ?>">
                    <select name="kategori">
                        <option value="">Semua Kategori</option>
                        <?php mysqli_data_seek($result_kategori, 0); while ($kategori = mysqli_fetch_assoc($result_kategori)) : ?>
                        <option value="<?php echo $kategori['id']; ?>" <?php if ($kategori['id'] == $category_filter) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                    <button type="submit">Cari</button>
                </form>
            </div>
        </div>

        <section class="course-grid">
            <div class="container">
                <div class="course-list">
                    <?php if ($result_kursus && mysqli_num_rows($result_kursus) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($result_kursus)) : ?>
                        <div class="course-card">
                            <div class="course-card-content">
                                <?php if (isset($status_pendaftaran[$row['id']]) && $status_pendaftaran[$row['id']] == 'selesai'): ?><div class="status-badge">✓ Selesai</div><?php endif; ?>
                                <a href="detail_kursus.php?id=<?php echo $row['id']; ?>" style="text-decoration:none; color:inherit;">
                                    <?php if (!empty($row['gambar_thumbnail']) && file_exists('assets/images/' . $row['gambar_thumbnail'])): ?>
                                        <img src="assets/images/<?php echo htmlspecialchars($row['gambar_thumbnail']); ?>" alt="<?php echo htmlspecialchars($row['judul']); ?>">
                                    <?php else: ?>
                                        <div class="thumbnail-fallback"><span><?php echo htmlspecialchars($row['judul']); ?></span></div>
                                    <?php endif; ?>
                                    <div class="info">
                                        <h4><?php echo htmlspecialchars($row['judul']); ?></h4>
                                        <p><?php echo htmlspecialchars($row['nama_kategori']); ?> · Oleh <?php echo htmlspecialchars($row['nama_pengguna']); ?></p>
                                    </div>
                                </a>
                            </div>
                            <?php if(isset($rata_rata_skor[$row['id']])): ?>
                                <div class="score-info"><span class="label">Rata-rata Nilai:</span><span class="value"><?php echo $rata_rata_skor[$row['id']]; ?></span></div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                    <?php else : ?>
                        <div class="no-results"><h3>Oops! Kursus tidak ditemukan.</h3><p>Coba gunakan kata kunci atau filter kategori yang berbeda.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-widget about-widget"><h4 class="footer-logo">📘 KelasKita</h4><p>Platform belajar online yang dirancang untuk membantu Anda meraih potensi penuh dalam dunia digital.</p><div class="social-icons"><a href="#" aria-label="Facebook"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M22.675 0h-21.35c-.732 0-1.325.593-1.325 1.325v21.351c0 .731.593 1.324 1.325 1.324h11.494v-9.294h-3.128v-3.622h3.128v-2.671c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12v9.293h6.116c.73 0 1.323-.593 1.323-1.325v-21.35c0-.732-.593-1.325-1.325-1.325z"/></svg></a><a href="#" aria-label="Instagram"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.069-4.85.069-3.204 0-3.584-.012-4.849-.069-3.26-.149-4.771-1.664-4.919-4.919-.058-1.265-.069-1.645-.069-4.849 0-3.204.012-3.584.069-4.849.149-3.225 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.162 6.162 6.162 6.162-2.759 6.162-6.162-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4s1.791-4 4-4 4 1.79 4 4-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44 1.441-.645 1.441-1.44c0-.795-.645-1.44-1.441-1.44z"/></svg></a>
                        <a href="#" aria-label="LinkedIn"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M4.98 3.5c0 1.381-1.11 2.5-2.48 2.5s-2.48-1.119-2.48-2.5c0-1.38 1.11-2.5 2.48-2.5s2.48 1.12 2.48 2.5zm.02 4.5h-5v16h5v-16zm7.982 0h-4.968v16h4.969v-8.399c0-4.405 6.025-4.167 6.025 0v8.399h4.988v-10.131c0-7.88-8.922-7.593-11.018-3.714v-2.155z"/></svg></a>
                    </div>
                </div>
                <div class="footer-widget"><h5 class="widget-title">Jelajahi</h5><ul class="footer-links"><li><a href="index.php">Beranda</a></li><li><a href="kursus.php">Semua Kursus</a></li><li><a href="#">Tentang Kami</a></li><li><a href="#">Menjadi Mentor</a></li></ul></div>
                <div class="footer-widget"><h5 class="widget-title">Kategori</h5><ul class="footer-links"><li><a href="kursus.php?kategori=1">Frontend</a></li><li><a href="kursus.php?kategori=2">Backend</a></li><li><a href="kursus.php?kategori=3">Mobile</a></li></ul></div>
                <div class="footer-widget"><h5 class="widget-title">Bantuan</h5><ul class="footer-links"><li><a href="#">Pusat Bantuan</a></li><li><a href="#">Kebijakan Privasi</a></li><li><a href="#">Syarat & Ketentuan</a></li></ul></div>
            </div>
        </div>
        <div class="copyright-bar"><div class="container"><p>&copy; <?php echo date('Y'); ?> KelasKita. Semua Hak Dilindungi.</p></div></div>
    </footer>
</body>
</html>