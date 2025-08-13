<?php
session_start();
require 'includes/koneksi.php';

$status_pendaftaran = [];
$rata_rata_skor = [];
if (isset($_SESSION['user_id'])) {
    $id_pengguna = $_SESSION['user_id'];
    $query_status = "SELECT id_kursus, status FROM pendaftaran WHERE id_pengguna = ?";
    $stmt_status = $conn->prepare($query_status);
    $stmt_status->bind_param("i", $id_pengguna);
    $stmt_status->execute();
    $result_status = $stmt_status->get_result();
    while ($row = $result_status->fetch_assoc()) { $status_pendaftaran[$row['id_kursus']] = $row['status']; }
    $stmt_status->close();
    $query_avg_skor = "SELECT k.id as id_kursus, AVG(hk.skor) as avg_skor FROM hasil_kuis hk JOIN modul m ON hk.id_modul = m.id JOIN kursus k ON m.id_kursus = k.id WHERE hk.id_pengguna = ? GROUP BY k.id";
    $stmt_avg = $conn->prepare($query_avg_skor);
    $stmt_avg->bind_param("i", $id_pengguna);
    $stmt_avg->execute();
    $result_avg = $stmt_avg->get_result();
    while ($row = $result_avg->fetch_assoc()){ $rata_rata_skor[$row['id_kursus']] = round($row['avg_skor']); }
    $stmt_avg->close();
}
$query_populer = "SELECT kursus.*, kategori.nama_kategori, pengguna.nama AS nama_pengguna FROM kursus JOIN kategori ON kursus.id_kategori = kategori.id JOIN pengguna ON kursus.dibuat_oleh = pengguna.id ORDER BY (SELECT COUNT(*) FROM pendaftaran WHERE id_kursus = kursus.id) DESC LIMIT 3";
$result_populer = mysqli_query($conn, $query_populer);
$query_kategori = "SELECT * FROM kategori LIMIT 3";
$result_kategori = mysqli_query($conn, $query_kategori);
$testimoni = null;
$result_testimoni_exist = mysqli_query($conn, "SELECT id FROM testimoni LIMIT 1");
if ($result_testimoni_exist && mysqli_num_rows($result_testimoni_exist) > 0) {
    $query_testimoni = "SELECT * FROM testimoni ORDER BY RAND() LIMIT 1";
    $result_testimoni = mysqli_query($conn, $query_testimoni);
    $testimoni = mysqli_fetch_assoc($result_testimoni);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>KelasKita - Belajar Online Terdepan</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .course-card { position: relative; display: flex; flex-direction: column; }
        .course-card-content { flex-grow: 1; }
        .status-badge { position: absolute; top: 10px; right: 10px; background-color: #10b981; color: white; padding: 5px 12px; font-size: 12px; font-weight: 600; border-radius: 20px; z-index: 5; }
        .score-info { display: flex; justify-content: space-between; align-items: center; padding: 10px 16px; border-top: 1px solid #f0f0f0; background: #fafafa; font-size: 14px; }
        .score-info .label { color: #555; }
        .score-info .value { font-weight: 700; color: var(--primary); font-size: 16px; }
        .section-title { text-align: center; margin-bottom: 50px; }
        .section-title h2 { font-size: 32px; font-weight: 700; margin-bottom: 10px; color: #1e293b; }
        .section-title p { font-size: 18px; color: #6b7280; max-width: 600px; margin: 0 auto; }
        .thumbnail-fallback { display: flex; align-items: center; justify-content: center; height: 160px; background: var(--primary); color: white; text-align: center; font-size: 20px; font-weight: 600; padding: 15px; }
        .category-section { padding: 80px 0; background: #f8fafc; }
        .category-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px; }
        .category-card { background: white; border-radius: 12px; padding: 30px; border: 1px solid #e5e7eb; transition: all 0.3s ease; display: flex; flex-direction: column; text-align: center; }
        .category-card:hover { transform: translateY(-8px); box-shadow: 0 10px 20px rgba(0,0,0,0.07); border-color: var(--primary); }
        .category-card .icon { font-size: 36px; color: var(--primary); margin-bottom: 20px; width: 70px; height: 70px; line-height: 70px; margin-left: auto; margin-right: auto; background-color: #eef2ff; border-radius: 50%; }
        .category-card h3 { font-size: 20px; margin-bottom: 10px; color: #1e293b; }
        .category-card p { color: #6b7280; font-size: 15px; flex-grow: 1; }
        .category-card .btn-category { margin-top: 20px; background: transparent; color: var(--primary); padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block; border: 1px solid #e5e7eb; transition: all 0.2s; }
        .category-card .btn-category:hover { background-color: var(--primary); color: white; }

        /* === PERBAIKAN CSS TESTIMONI & CTA === */
        .testimonial-section { padding: 80px 0; }
        .testimonial-card {
            background-color: var(--bg-dark); /* Kembali ke background gelap */
            color: #d1d5db;
            padding: 40px; border-radius: 12px; text-align: center;
            max-width: 900px; margin: 0 auto;
        }
        .testimonial-card img { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; margin-bottom: 25px; border: 4px solid var(--primary); }
        .testimonial-card .quote { font-size: 20px; font-weight: 400; font-style: italic; color: white; line-height: 1.7; margin: 0 auto 25px auto; }
        .testimonial-card .author { font-weight: 600; font-size: 16px; color: white; }
        .testimonial-card .role { color: #9ca3af; }
        
        .cta-section { padding: 80px 0; }
        .cta-box {
            background: linear-gradient(135deg, #2563eb, #1e3a8a); /* Background biru seperti hero section */
            color: white; text-align: center; padding: 60px 40px; border-radius: 20px;
        }
        .cta-box h2 { font-size: 36px; font-weight: 700; margin-bottom: 20px; }
        .cta-box p { font-size: 18px; max-width: 600px; margin: 0 auto 30px auto; opacity: 0.9; }
        .cta-box .btn-cta { /* Tombol baru yang lebih modern */
            background: var(--accent);
            color: #1e2937;
            /* color: #92400e; */
            padding: 16px 32px;
            font-size: 18px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 700;
            display: inline-block;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .cta-box .btn-cta:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.25);
        }
        /* ===================================== */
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
        <section class="hero">
            <div class="container">
                <div class="hero-text" data-aos="fade-right">
                    <h1>Belajar Online Lebih Mudah <br> dengan KelasKita</h1>
                    <p>Platform belajar online interaktif untuk semua usia.</p>
                    <div class="actions">
                        <a class="btn-start" href="auth/register.php">Mulai Belajar</a>
                        <a class="btn-class" href="kursus.php">Lihat Kursus</a>
                    </div>
                </div>
                <div class="hero-image" data-aos="fade-left">
                    <img src="assets/images/student.png" alt="Ilustrasi Siswa Belajar">
                </div>
            </div>
        </section>

        <!-- <section class="features" data-aos="fade-up"><div class="feature-box"><h3>📚</h3><p>Materi Terstruktur</p></div><div class="feature-box"><h3>👨‍🏫</h3><p>Mentor Berpengalaman</p></div><div class="feature-box"><h3>🕒</h3><p>Waktu Belajar Fleksibel</p></div></section> -->
        
        <section class="course-section section" data-aos="fade-up">
            <div class="container">
                <div class="section-title"><h2>Kursus Terpopuler</h2><p>Pilih dari kursus-kursus terbaik yang paling banyak diminati oleh siswa kami.</p></div>
                <div class="course-list">
                    <?php if ($result_populer && mysqli_num_rows($result_populer) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($result_populer)) : ?>
                        <div class="course-card">
                            <div class="course-card-content">
                                <?php if (isset($status_pendaftaran[$row['id']]) && $status_pendaftaran[$row['id']] == 'selesai'): ?><div class="status-badge">✓ Selesai</div><?php endif; ?>
                                <a href="detail_kursus.php?id=<?php echo $row['id']; ?>" style="text-decoration: none; color: inherit;">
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
                            <?php if(isset($rata_rata_skor[$row['id']])): ?><div class="score-info"><span class="label">Rata-rata Nilai:</span><span class="value"><?php echo $rata_rata_skor[$row['id']]; ?></span></div><?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                    <?php else: ?><p style="text-align:center;">Belum ada kursus yang bisa ditampilkan.</p><?php endif; ?>
                </div>
            </div>
        </section>

        <section class="category-section bg-light-gray" data-aos="fade-up">
            <div class="container">
                <div class="section-title"><h2>Jelajahi Berdasarkan Kategori</h2><p>Temukan jalur belajar yang paling sesuai dengan minat dan tujuan karir Anda.</p></div>
                <div class="category-grid">
                    <?php if ($result_kategori && mysqli_num_rows($result_kategori) > 0): ?>
                    <?php mysqli_data_seek($result_kategori, 0); ?>
                    <?php while ($kategori = mysqli_fetch_assoc($result_kategori)): ?>
                        <div class="category-card">
                            <a href="kursus.php?kategori=<?php echo $kategori['id']; ?>" style="text-decoration:none; color:inherit; display:flex; flex-direction:column; height:100%;">
                                <div class="icon"><i class="fa-solid fa-code"></i></div>
                                <h3><?php echo htmlspecialchars($kategori['nama_kategori']); ?></h3>
                                <p><?php echo htmlspecialchars($kategori['deskripsi']); ?></p>
                                <span class="btn-category">Lihat Kursus</span>
                            </a>
                        </div>
                    <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="testimonial-section" data-aos="fade-up">
            <div class="container">
                <div class="section-title"><h2>Apa Kata Mereka?</h2></div>
                <?php if ($testimoni): ?>
                <div class="testimonial-card">
                    <img src="<?php echo htmlspecialchars($testimoni['foto_url']); ?>" alt="Foto <?php echo htmlspecialchars($testimoni['nama_siswa']); ?>">
                    <p class="quote">"<?php echo htmlspecialchars($testimoni['kutipan']); ?>"</p>
                    <p class="author"><?php echo htmlspecialchars($testimoni['nama_siswa']); ?></p>
                    <p class="role"><?php echo htmlspecialchars($testimoni['jabatan']); ?></p>
                </div>
                <?php else: ?>
                <div style="text-align:center;"><p>Belum ada testimoni untuk ditampilkan.</p></div>
                <?php endif; ?>
            </div>
        </section>
        
        <section class="cta-section" data-aos="fade-up">
            <div class="container">
                <div class="cta-box">
                    <h2>Siap Mengubah Karir Anda?</h2>
                    <p>Jangan tunda lagi. Ribuan siswa telah membuktikan bahwa belajar skill baru adalah investasi terbaik. Daftar sekarang dan mulailah perjalanan Anda!</p>
                    <a href="auth/register.php" class="btn-cta">Daftar Gratis Sekarang</a>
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

    <script>
        AOS.init({
            duration: 800,
            once: true,
            offset: 100,
        });
    </script>
</body>
</body>
</html>