<?php
session_start();
require 'includes/koneksi.php';

// 1. Pastikan pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php?error=Anda harus login untuk mengakses dashboard");
    exit();
}

$id_pengguna = $_SESSION['user_id'];

// 2. Ambil semua data kursus yang terdaftar untuk pengguna ini
$query = "SELECT 
            k.*, 
            p.status,
            p.tanggal_daftar,
            (SELECT AVG(hk.skor) FROM hasil_kuis hk JOIN modul m ON hk.id_modul = m.id WHERE m.id_kursus = k.id AND hk.id_pengguna = ?) as rata_rata_skor
          FROM pendaftaran p
          JOIN kursus k ON p.id_kursus = k.id
          WHERE p.id_pengguna = ?
          ORDER BY p.tanggal_daftar DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $id_pengguna, $id_pengguna);
$stmt->execute();
$result = $stmt->get_result();

// 3. Pisahkan kursus menjadi dua array: aktif dan selesai
$kursus_aktif = [];
$kursus_selesai = [];

while ($row = $result->fetch_assoc()) {
    if ($row['status'] == 'selesai') {
        $kursus_selesai[] = $row;
    } else {
        $kursus_aktif[] = $row;
    }
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard - KelasKita</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .page-header { background: var(--bg-dark); color: white; padding: 50px 20px; }
        .page-header h1 { font-size: 32px; }
        .dashboard-container { padding: 40px 0; }
        .course-category-title { font-size: 24px; font-weight: 600; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #eee; }
        .course-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 24px; margin-bottom: 40px; }
        .course-card { position: relative; display: flex; flex-direction: column; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.08); transition: 0.3s; }
        .course-card:hover { transform: translateY(-6px); }
        .course-card-content { flex-grow: 1; }
        .status-badge { position: absolute; top: 10px; right: 10px; background-color: #10b981; color: white; padding: 5px 12px; font-size: 12px; font-weight: 600; border-radius: 20px; z-index: 5; }
        .course-card img { width: 100%; height: 160px; object-fit: cover; }
        .course-card .info { padding: 16px; }
        .course-card h4 { font-size: 18px; margin-bottom: 6px; }
        .course-card p { font-size: 14px; color: #666; }
        .score-info, .course-action { display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; border-top: 1px solid #f0f0f0; background: #fafafa; }
        .score-info .label { font-size: 14px; color: #555; }
        .score-info .value { font-weight: 700; color: var(--primary); font-size: 16px; }
        .btn-lanjutkan { display: block; width: 100%; text-align: center; background: var(--primary); color: white; padding: 12px; text-decoration: none; font-weight: 600; transition: background 0.3s; }
        .btn-lanjutkan:hover { background: var(--secondary); }
        .no-course { background: #fff; padding: 40px; text-align: center; border-radius: 12px; }
        .no-course h4 { font-size: 18px; color: #555; }
        .no-course a { margin-top: 15px; display: inline-block; }
        .thumbnail-fallback {
            display: flex; align-items: center; justify-content: center;
            height: 160px; background: var(--primary); color: white;
            text-align: center; font-size: 20px; font-weight: 600; padding: 15px;
        }
        /* === STYLE BARU UNTUK KURSUS SELESAI === */
        .thumbnail-fallback.success {
            background: #10b981; /* Warna hijau sukses */
        }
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
            <span style="margin-right: 15px;">Halo, <strong><?php echo htmlspecialchars($_SESSION['user_nama']); ?></strong>!</span>
            <a class="btn-register" href="auth/logout.php">Logout</a>
        </div>
    </header>

    <main>
        <section class="page-header">
            <div class="container">
                <h1>Dashboard Saya</h1>
                <p>Lihat kemajuan belajarmu di sini.</p>
            </div>
        </section>

        <div class="container dashboard-container">
            <h2 class="course-category-title">Kursus yang Sedang Diikuti</h2>
            <div class="course-list">
                <?php if (!empty($kursus_aktif)): ?>
                    <?php foreach ($kursus_aktif as $kursus): ?>
                        <div class="course-card">
                            <div class="course-card-content">
                                <a href="detail_kursus.php?id=<?php echo $kursus['id']; ?>" style="text-decoration:none; color:inherit;">
                                    <?php if (!empty($kursus['gambar_thumbnail']) && file_exists('assets/images/' . $kursus['gambar_thumbnail'])): ?>
                                        <img src="assets/images/<?php echo htmlspecialchars($kursus['gambar_thumbnail']); ?>" alt="<?php echo htmlspecialchars($kursus['judul']); ?>">
                                    <?php else: ?>
                                        <div class="thumbnail-fallback"><span><?php echo htmlspecialchars($kursus['judul']); ?></span></div>
                                    <?php endif; ?>
                                    <div class="info">
                                        <h4><?php echo htmlspecialchars($kursus['judul']); ?></h4>
                                        <p>Terdaftar pada: <?php echo date('d M Y', strtotime($kursus['tanggal_daftar'])); ?></p>
                                    </div>
                                </a>
                            </div>
                            <a href="ruang_belajar.php?id_kursus=<?php echo $kursus['id']; ?>" class="btn-lanjutkan">Lanjutkan Belajar →</a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-course" style="grid-column: 1 / -1;">
                        <h4>Anda belum mendaftar di kursus manapun.</h4>
                        <a href="kursus.php" class="btn-class">Cari Kursus</a>
                    </div>
                <?php endif; ?>
            </div>

            <h2 class="course-category-title">Kursus yang Telah Selesai</h2>
            <div class="course-list">
                <?php if (!empty($kursus_selesai)): ?>
                    <?php foreach ($kursus_selesai as $kursus): ?>
                        <div class="course-card">
                            <div class="course-card-content">
                                <div class="status-badge">✓ Selesai</div>
                                <a href="detail_kursus.php?id=<?php echo $kursus['id']; ?>" style="text-decoration:none; color:inherit;">
                                    <?php if (!empty($kursus['gambar_thumbnail']) && file_exists('assets/images/' . $kursus['gambar_thumbnail'])): ?>
                                        <img src="assets/images/<?php echo htmlspecialchars($kursus['gambar_thumbnail']); ?>" alt="<?php echo htmlspecialchars($kursus['judul']); ?>">
                                    <?php else: ?>
                                        <div class="thumbnail-fallback success"><span><?php echo htmlspecialchars($kursus['judul']); ?></span></div>
                                    <?php endif; ?>
                                    <div class="info">
                                        <h4><?php echo htmlspecialchars($kursus['judul']); ?></h4>
                                        <p>Diselesaikan pada: <?php echo date('d M Y', strtotime($kursus['tanggal_daftar'])); ?></p>
                                    </div>
                                </a>
                            </div>
                            <?php if(isset($kursus['rata_rata_skor'])): ?>
                            <div class="score-info">
                                <span class="label">Rata-rata Nilai Akhir:</span>
                                <span class="value"><?php echo round($kursus['rata_rata_skor']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-course" style="grid-column: 1 / -1;">
                        <h4>Belum ada kursus yang Anda selesaikan. Semangat!</h4>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer class="site-footer">
        </footer>
</body>
</html>