<?php
session_start();
require 'includes/koneksi.php';

// 1. Cek apakah ada ID yang dikirim melalui URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: kursus.php');
    exit();
}

$id_kursus = intval($_GET['id']);

// 2. Query untuk mengambil detail kursus spesifik
$query_kursus = "SELECT kursus.*, kategori.nama_kategori, pengguna.nama AS nama_pengguna
                 FROM kursus
                 JOIN kategori ON kursus.id_kategori = kategori.id
                 JOIN pengguna ON kursus.dibuat_oleh = pengguna.id
                 WHERE kursus.id = ?";
$stmt_kursus = $conn->prepare($query_kursus);
$stmt_kursus->bind_param("i", $id_kursus);
$stmt_kursus->execute();
$result_kursus = $stmt_kursus->get_result();

if ($result_kursus->num_rows === 0) {
    header('Location: kursus.php');
    exit();
}
$kursus = $result_kursus->fetch_assoc();
$stmt_kursus->close();


// 3. Query untuk mengambil semua modul untuk kursus ini
$query_modul = "SELECT * FROM modul WHERE id_kursus = ? ORDER BY urutan ASC";
$stmt_modul = $conn->prepare($query_modul);
$stmt_modul->bind_param("i", $id_kursus);
$stmt_modul->execute();
$result_modul = $stmt_modul->get_result();


// 4. Cek apakah pengguna sudah terdaftar di kursus ini
$is_enrolled = false;
if (isset($_SESSION['user_id'])) {
    $id_pengguna = $_SESSION['user_id'];
    $query_cek_pendaftaran = "SELECT id FROM pendaftaran WHERE id_pengguna = ? AND id_kursus = ?";
    $stmt_cek = $conn->prepare($query_cek_pendaftaran);
    $stmt_cek->bind_param("ii", $id_pengguna, $id_kursus);
    $stmt_cek->execute();
    $result_cek = $stmt_cek->get_result();
    if ($result_cek->num_rows > 0) {
        $is_enrolled = true;
    }
    $stmt_cek->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($kursus['judul']); ?> - KelasKita</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .course-detail-header { background: var(--bg-dark); color: white; padding: 60px 20px; }
        .course-detail-header .container { display: flex; align-items: center; gap: 40px; }
        .course-thumbnail img { width: 350px; height: 200px; object-fit: cover; border-radius: 12px; box-shadow: 0 8px 20px rgba(0,0,0,0.2); }
        .course-header-info .category { background-color: var(--accent); color: #92400e; padding: 5px 12px; border-radius: 20px; font-size: 14px; font-weight: 600; display: inline-block; margin-bottom: 15px; }
        .course-header-info h1 { font-size: 36px; margin-bottom: 10px; }
        .course-header-info .author { font-size: 16px; color: #a0aec0; }
        .course-content-wrapper { display: flex; gap: 40px; padding: 60px 0; align-items: flex-start; }
        .main-content { flex: 3; }
        .main-content h2 { font-size: 24px; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #eee; }
        .main-content .description { line-height: 1.8; color: #333; }
        .module-list { list-style-type: none; padding-left: 0; }
        .module-list li { padding: 15px 20px; background: #fff; border: 1px solid #eee; border-radius: 8px; margin-bottom: 10px; font-size: 18px; display: flex; align-items: center; gap: 15px; }
        .sidebar { flex: 1; position: sticky; top: 120px; }
        .action-card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); text-align: center; }
        
        /* === Button Styling yang Diperbarui === */
        .btn-enroll {
            display: block; width: 100%; padding: 15px; font-size: 18px;
            font-weight: 700; text-decoration: none; color: white;
            background: var(--primary); border-radius: 8px; border: none;
            cursor: pointer; transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .btn-enroll:hover {
            background: var(--secondary);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.25);
        }
        
        .btn-start-learning { background: #10b981; }
        .btn-start-learning:hover { background: #059669; }

        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.6); display: flex; align-items: center; justify-content: center; z-index: 1000; opacity: 0; visibility: hidden; transition: opacity 0.3s ease, visibility 0.3s ease; }
        .modal-overlay.show { opacity: 1; visibility: visible; }
        .modal-content { background: white; padding: 30px; border-radius: 12px; width: 100%; max-width: 500px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); transform: translateY(-20px); transition: transform 0.3s ease; }
        .modal-overlay.show .modal-content { transform: translateY(0); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 15px; margin-bottom: 20px; }
        .modal-header h3 { font-size: 22px; color: var(--secondary); }
        .close-button { background: none; border: none; font-size: 24px; cursor: pointer; color: #888; }
        .modal-body .item { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 16px; }
        .modal-body .item-label { color: #555; }
        .modal-body .item-value { font-weight: 600; text-align: right; }
        .modal-footer { margin-top: 30px; display: flex; justify-content: flex-end; gap: 15px; }
        .btn-modal { padding: 10px 25px; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn-cancel { background: #eee; border: 1px solid #ddd; color: #333; }
        .btn-confirm { background: var(--primary); border: 1px solid var(--primary); color: white; }
        
        .price-display {
            font-size: 28px; /* Ukuran font lebih besar */
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }

        @media (max-width: 992px) { .course-content-wrapper { flex-direction: column; } .sidebar { position: static; margin-top: 40px; } }
        @media (max-width: 768px) { .course-detail-header .container { flex-direction: column; text-align: center; } .course-thumbnail img { width: 100%; max-width: 400px; } }
    </style>
    
    <script type="text/javascript" src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="YOUR_CLIENT_KEY"></script>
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
            <?php if (isset($_SESSION['user_id'])): ?>
                <span style="margin-right: 15px;">Halo, <strong><?php echo htmlspecialchars($_SESSION['user_nama']); ?></strong>!</span>
                <a class="btn-register" href="auth/logout.php">Logout</a>
            <?php else: ?>
                <a class="btn-login" href="auth/login.php">Login</a>
                <a class="btn-register" href="auth/register.php">Daftar</a>
            <?php endif; ?>
        </div>
    </header>

    <main>
        <section class="course-detail-header">
            <div class="container">
                <div class="course-thumbnail">
                    <?php if (!empty($kursus['gambar_thumbnail']) && file_exists('assets/images/' . $kursus['gambar_thumbnail'])): ?>
                        <img src="assets/images/<?php echo htmlspecialchars($kursus['gambar_thumbnail']); ?>" alt="<?php echo htmlspecialchars($kursus['judul']); ?>">
                    <?php else: ?>
                        <div class="thumbnail-fallback" style="width: 350px; height: 200px; display: flex; align-items: center; justify-content: center; background: #2563eb; color: white; border-radius: 12px; font-size: 20px;">
                            <span><?php echo htmlspecialchars($kursus['judul']); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="course-header-info">
                    <span class="category"><?php echo htmlspecialchars($kursus['nama_kategori']); ?></span>
                    <h1><?php echo htmlspecialchars($kursus['judul']); ?></h1>
                    <p class="author">Dibuat oleh: <?php echo htmlspecialchars($kursus['nama_pengguna']); ?></p>
                    <?php if (isset($_GET['pesan'])) : ?>
                        <div style="background-color: #dcfce7; color: #16a34a; padding: 15px; border-radius: 8px; margin-top: 20px; font-weight: 500;">
                            <?php echo htmlspecialchars($_GET['pesan']); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <div class="container course-content-wrapper">
            <div class="main-content">
                <h2>Deskripsi Kursus</h2>
                <div class="description">
                    <p><?php echo nl2br(htmlspecialchars($kursus['deskripsi'])); ?></p>
                </div>
                <h2 style="margin-top: 40px;">Materi Pembelajaran</h2>
                <ul class="module-list">
                    <?php if ($result_modul->num_rows > 0) : ?>
                        <?php while ($modul = $result_modul->fetch_assoc()) : ?>
                            <li>
                                <span>📘</span>
                                <?php echo htmlspecialchars($modul['judul']); ?>
                            </li>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <li>Belum ada modul untuk kursus ini.</li>
                    <?php endif; ?>
                </ul>
            </div>

            <aside class="sidebar">
                <div class="action-card">
                    <h4 class="price-display">
                        <?php echo ($kursus['harga'] > 0) ? 'Rp' . number_format($kursus['harga'], 0, ',', '.') : 'Gratis'; ?>
                    </h4>
                    <p style="color: #6b7280; font-size: 14px; margin-bottom: 20px;">Harga Kursus</p>

                    <?php if ($is_enrolled): ?>
                        <a href="ruang_belajar.php?id_kursus=<?php echo $id_kursus; ?>" class="btn-enroll btn-start-learning">✅ Mulai Belajar</a>
                    <?php elseif (!isset($_SESSION['user_id'])): ?>
                        <a href="auth/login.php?redirect=detail_kursus.php?id=<?php echo $id_kursus; ?>" class="btn-enroll">Login untuk Daftar</a>
                    <?php else: ?>
                        <button class="btn-enroll" onclick="showConfirmationModal()">
                            <?php echo ($kursus['harga'] > 0) ? 'Bayar Kursus Ini' : 'Daftar Kursus Ini'; ?>
                        </button>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </main>

    <footer class="site-footer">
    </footer>

    <?php if (isset($_SESSION['user_id']) && !$is_enrolled): ?>
    <div id="confirmationModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Konfirmasi Pendaftaran</h3>
                <button onclick="hideConfirmationModal()" class="close-button">&times;</button>
            </div>
            <div class="modal-body">
                <p>Anda akan mendaftar pada kursus berikut:</p><br>
                <div class="item">
                    <span class="item-label">Judul Kursus:</span>
                    <span class="item-value"><?php echo htmlspecialchars($kursus['judul']); ?></span>
                </div>
                <div class="item">
                    <span class="item-label">Harga:</span>
                    <span class="item-value">
                        <?php echo ($kursus['harga'] > 0) ? 'Rp' . number_format($kursus['harga'], 0, ',', '.') : 'Gratis'; ?>
                    </span>
                </div>
            </div>
            <div class="modal-footer">
                <button onclick="hideConfirmationModal()" class="btn-modal btn-cancel">Batal</button>
                <?php if ($kursus['harga'] > 0): ?>
                    <button class="btn-modal btn-confirm" id="pay-button">Bayar Sekarang</button>
                <?php else: ?>
                    <a href="includes/proses_pendaftaran.php?id_kursus=<?php echo $id_kursus; ?>" class="btn-modal btn-confirm">Konfirmasi & Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script>
        const modal = document.getElementById('confirmationModal');
        function showConfirmationModal() { modal.classList.add('show'); }
        function hideConfirmationModal() { modal.classList.remove('show'); }
        window.onclick = function(event) { if (event.target == modal) { hideConfirmationModal(); } }

        // Tangani klik tombol "Bayar Sekarang"
        if (document.getElementById('pay-button')) {
            document.getElementById('pay-button').onclick = function() {
                fetch('includes/proses_pembayaran.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'id_kursus=<?php echo $id_kursus; ?>'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.snap_token) {
                        snap.pay(data.snap_token, {
                            onSuccess: function(result){
                                alert("Pembayaran berhasil! Anda akan segera diarahkan ke halaman dashboard.");
                                window.location.href = 'dashboard.php?pesan=Pembayaran berhasil! Anda telah terdaftar di kursus ini.';
                            },
                            onPending: function(result){
                                alert("Menunggu pembayaran Anda.");
                                window.location.href = 'detail_kursus.php?id=<?php echo $id_kursus; ?>&pesan=Menunggu pembayaran.';
                            },
                            onError: function(result){
                                alert("Pembayaran gagal. Silakan coba lagi.");
                                window.location.href = 'detail_kursus.php?id=<?php echo $id_kursus; ?>&pesan=Pembayaran gagal.';
                            },
                            onClose: function(){
                                alert('Anda menutup pop-up pembayaran tanpa menyelesaikan transaksi.');
                            }
                        });
                    } else {
                        alert('Gagal memuat pembayaran: ' + data.error);
                    }
                })
                .catch(error => console.error('Error:', error));
            };
        }
    </script>
    <?php endif; ?>
</body>
</html>