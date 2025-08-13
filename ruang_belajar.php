<?php
session_start();
require 'includes/koneksi.php';

// --- (Logika PHP Anda di bagian atas tetap sama, tidak perlu diubah) ---
if (!isset($_SESSION['user_id'])) { header("Location: auth/login.php?error=Anda harus login"); exit(); }
if (!isset($_GET['id_kursus']) || empty($_GET['id_kursus'])) { header('Location: kursus.php'); exit(); }
$id_kursus = intval($_GET['id_kursus']);
$id_pengguna = $_SESSION['user_id'];
$stmt_cek = $conn->prepare("SELECT id FROM pendaftaran WHERE id_pengguna = ? AND id_kursus = ?");
$stmt_cek->bind_param("ii", $id_pengguna, $id_kursus);
$stmt_cek->execute();
if ($stmt_cek->get_result()->num_rows === 0) { header("Location: detail_kursus.php?id=$id_kursus&pesan=Anda tidak terdaftar"); exit(); }
$stmt_cek->close();
$stmt_kursus = $conn->prepare("SELECT judul FROM kursus WHERE id = ?");
$stmt_kursus->bind_param("i", $id_kursus);
$stmt_kursus->execute();
$kursus = $stmt_kursus->get_result()->fetch_assoc();
$stmt_kursus->close();
$stmt_modul_list = $conn->prepare("SELECT id, judul, urutan FROM modul WHERE id_kursus = ? ORDER BY urutan ASC");
$stmt_modul_list->bind_param("i", $id_kursus);
$stmt_modul_list->execute();
$all_modules = $stmt_modul_list->get_result()->fetch_all(MYSQLI_ASSOC);
$id_modul_aktif = 0;
if (isset($_GET['id_modul']) && !empty($_GET['id_modul'])) { $id_modul_aktif = intval($_GET['id_modul']); }
elseif (!empty($all_modules)) { $id_modul_aktif = $all_modules[0]['id']; }
$konten_aktif = null;
if ($id_modul_aktif > 0) {
    $stmt_konten = $conn->prepare("SELECT * FROM modul WHERE id = ?");
    $stmt_konten->bind_param("i", $id_modul_aktif);
    $stmt_konten->execute();
    $konten_aktif = $stmt_konten->get_result()->fetch_assoc();
    $stmt_konten->close();
}
$quiz_questions = [];
$user_answers = [];
$quiz_result = null;
if($id_modul_aktif > 0) {
    $stmt_kuis = $conn->prepare("SELECT * FROM kuis WHERE id_modul = ?");
    $stmt_kuis->bind_param("i", $id_modul_aktif);
    $stmt_kuis->execute();
    $result_kuis = $stmt_kuis->get_result();
    if($result_kuis->num_rows > 0) {
        $quiz_questions = $result_kuis->fetch_all(MYSQLI_ASSOC);
        $id_kuis_list = array_column($quiz_questions, 'id');
        if (!empty($id_kuis_list)) {
            $placeholders = implode(',', array_fill(0, count($id_kuis_list), '?'));
            $types = str_repeat('i', count($id_kuis_list));
            $stmt_jawaban = $conn->prepare("SELECT id_kuis, jawaban_dipilih, benar FROM jawaban_kuis WHERE id_pengguna = ? AND id_kuis IN ($placeholders)");
            $stmt_jawaban->bind_param("i" . $types, $id_pengguna, ...$id_kuis_list);
            $stmt_jawaban->execute();
            $result_jawaban = $stmt_jawaban->get_result();
            while($row = $result_jawaban->fetch_assoc()) { $user_answers[$row['id_kuis']] = $row; }
            $stmt_jawaban->close();
            if(!empty($user_answers)){
                $stmt_hasil = $conn->prepare("SELECT skor, jumlah_benar, jumlah_soal FROM hasil_kuis WHERE id_pengguna = ? AND id_modul = ?");
                $stmt_hasil->bind_param("ii", $id_pengguna, $id_modul_aktif);
                $stmt_hasil->execute();
                $quiz_result = $stmt_hasil->get_result()->fetch_assoc();
                $stmt_hasil->close();
            }
        }
    }
    $stmt_kuis->close();
}
$prev_modul_id = null; $next_modul_id = null;
foreach ($all_modules as $index => $modul) {
    if ($modul['id'] == $id_modul_aktif) {
        if (isset($all_modules[$index - 1])) { $prev_modul_id = $all_modules[$index - 1]['id']; }
        if (isset($all_modules[$index + 1])) { $next_modul_id = $all_modules[$index + 1]['id']; }
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Belajar: <?php echo htmlspecialchars($kursus['judul']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --primary: #4F46E5; --primary-hover: #4338CA; --accent: #facc15;
            --bg-light: #f8fafc; --bg-dark: #1f2937; --border-color: #e5e7eb;
            --text-dark: #1f2937; --text-light: #6b7280;
            --success-bg: #f0fdf4; --success-text: #15803d; --success-border: #4ade80;
            --error-bg: #fef2f2; --error-text: #b91c1c; --error-border: #f87171;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { overflow: hidden; }
        body { font-family: 'Poppins', sans-serif; background-color: var(--bg-light); color: var(--text-dark); font-weight: 400; }
        h1, h2, h3 { font-weight: 600; }
        .learning-wrapper { display: flex; height: 100vh; }
        .sidebar {
            width: 250px; background: white; border-right: 1px solid var(--border-color);
            min-height: 100vh; display: flex; flex-direction: column;
            transition: margin-left 0.3s ease; position: fixed; top: 0; left: 0; z-index: 1000;
        }
        .main-content-wrapper { flex-grow: 1; margin-left: 250px; transition: margin-left 0.3s ease; max-height: 100vh; display: flex; flex-direction: column; }
        .main-content { flex-grow: 1; padding: 30px 40px; overflow-y: auto; }
        body.sidebar-collapsed .sidebar { margin-left: -250px; }
        body.sidebar-collapsed .main-content-wrapper { margin-left: 0; }
        .learning-topbar {
            background: white; padding: 15px 30px; border-bottom: 1px solid var(--border-color);
            display: flex; align-items: center; gap: 20px; flex-shrink: 0;
        }
        .sidebar-toggle { background: none; border: none; font-size: 20px; cursor: pointer; color: var(--text-light); }
        .topbar-title h1 { font-size: 20px; font-weight: 500; line-height: 1.2; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid var(--border-color); flex-shrink: 0; }
        .sidebar-header h3 { font-size: 16px; font-weight: 600; margin-bottom: 2px; color: var(--text-dark); }
        .sidebar-header a { font-size: 14px; text-decoration: none; color: var(--primary); }
        .module-list-container { flex-grow: 1; overflow-y: auto; }
        .module-list { list-style: none; padding: 10px 0; margin: 0; }
        .module-item a { display: flex; align-items: flex-start; padding: 12px 20px; text-decoration: none; color: var(--text-light); border-left: 4px solid transparent; transition: all 0.2s; }
        .module-item a:hover { background-color: #f9fafb; color: var(--primary); }
        .module-item.active a { background-color: #eef2ff; border-left-color: var(--primary); font-weight: 600; color: var(--primary-hover); }
        .module-index { font-size: 14px; color: #9ca3af; width: 30px; flex-shrink: 0; padding-top: 1px; }
        .module-title { flex-grow: 1; font-size: 15px; }
        .content-body {
            line-height: 1.8;
            color: #374151; /* PERBAIKAN 1: Warna teks dibuat lebih gelap agar mudah dibaca */
            margin-top: 20px;
        }
        .content-body h3 { margin-bottom: 15px; color: var(--text-dark); }
        .video-player { position: relative; padding-bottom: 56.25%; height: 0; background-color: #000; border-radius: 12px; overflow: hidden; }
        .video-player iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }
        .quiz-section { margin-top: 40px; padding-top: 30px; border-top: 1px solid var(--border-color); }
        .quiz-result-box { background: var(--bg-dark); color: white; padding: 30px; border-radius: 12px; text-align: center; margin-bottom: 30px; }
        .quiz-result-box h4 { font-size: 18px; font-weight: 500; color: #a0aec0; margin-bottom: 10px; }
        .quiz-result-box .score { font-size: 64px; font-weight: 700; color: var(--accent); line-height: 1; }
        .quiz-result-box .details { font-size: 16px; color: #cbd5e0; }
        .quiz-question {
            margin-bottom: 25px; /* PERBAIKAN 2: Memberi jarak antar soal kuis */
        }
        .quiz-question p { font-weight: 600; font-size: 18px; margin-bottom: 15px; }
        .quiz-options label { display: block; background: #fff; padding: 15px; border: 1px solid #dee2e6; border-radius: 8px; margin-bottom: 10px; cursor: pointer; transition: all 0.2s; }
        .quiz-options label:hover { background: #f1f3f5; }
        .quiz-options input { margin-right: 10px; }
        .btn-submit-quiz { background: var(--accent); color: #92400e; padding: 12px 25px; border: none; border-radius: 8px; font-weight: 600; font-size: 16px; cursor: pointer; margin-top: 20px; }
        .navigation-buttons { display: flex; justify-content: space-between; margin-top: 40px; padding-top: 20px; border-top: 1px solid var(--border-color); }
        .btn-nav { padding: 10px 20px; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.2s; }
        .btn-nav.disabled { background-color: #e9ecef; color: #adb5bd; cursor: not-allowed; pointer-events: none; }
        .btn-prev { background-color: #e9ecef; color: #495057; }
        .btn-next { background-color: var(--primary); color: white; }
        .notification { position: relative; padding: 15px 50px 15px 20px; border-radius: 8px; margin-bottom: 20px; font-size: 15px; font-weight: 500; border-left: 5px solid; background-color: var(--success-bg); color: var(--success-text); border-color: var(--success-border); }
        .close-alert { position: absolute; top: 50%; right: 20px; transform: translateY(-50%); background: none; border: none; font-size: 24px; color: inherit; cursor: pointer; opacity: 0.7; transition: opacity 0.2s; }
        .close-alert:hover { opacity: 1; }
        .quiz-options .correct { border-color: var(--success-border); background-color: var(--success-bg); }
        .quiz-options .incorrect { border-color: var(--error-border); background-color: var(--error-bg); }
        .quiz-options label.correct { font-weight: bold; }
        .quiz-options label.incorrect span { text-decoration: line-through; }
    </style>
</head>
<body id="learning-body">
    <div class="learning-wrapper">
        <aside class="sidebar"><div class="sidebar-header"><h3><?php echo htmlspecialchars($kursus['judul']); ?></h3><a href="detail_kursus.php?id=<?php echo $id_kursus; ?>">← Kembali ke Detail Kursus</a></div><nav class="module-list-container"><ul class="module-list"><?php foreach($all_modules as $modul): ?><li class="module-item <?php if($modul['id'] == $id_modul_aktif) echo 'active'; ?>"><a href="ruang_belajar.php?id_kursus=<?php echo $id_kursus; ?>&id_modul=<?php echo $modul['id']; ?>"><span class="module-index"><?php echo htmlspecialchars($modul['urutan']); ?>.</span><span class="module-title"><?php echo htmlspecialchars($modul['judul']); ?></span></a></li><?php endforeach; ?></ul></nav></aside>
        <div class="main-content-wrapper">
            <div class="learning-topbar"><button class="sidebar-toggle" id="sidebar-toggle"><i class="fa-solid fa-bars"></i></button><div class="topbar-title"><h1><?php echo htmlspecialchars($konten_aktif['judul'] ?? 'Selamat Datang'); ?></h1></div></div>
            <main class="main-content">
                <?php if(isset($_GET['pesan']) && $_GET['pesan'] == 'jawaban_terkirim'): ?><div class="notification">Jawaban kuis Anda berhasil dikirim!<button class="close-alert">×</button></div><?php endif; ?>
                <?php if ($konten_aktif): ?>
                    <?php if (!empty($konten_aktif['tautan_video'])): ?>
                        <div class="video-player"><iframe src="https://www.youtube.com/embed/<?php echo htmlspecialchars($konten_aktif['tautan_video']); ?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>
                    <?php endif; ?>
                    <div class="content-body">
                        <h3>Deskripsi Materi</h3>
                        <div><?php echo $konten_aktif['konten']; ?></div>
                    </div>
                    <?php if (!empty($quiz_questions)): ?>
                    <div class="quiz-section">
                        <?php if ($quiz_result): ?>
                        <div class="quiz-result-box"><h4>Hasil Kuis Modul Ini</h4><div class="score"><?php echo $quiz_result['skor']; ?></div><div class="details">Anda menjawab <?php echo $quiz_result['jumlah_benar']; ?> dari <?php echo $quiz_result['jumlah_soal']; ?> soal dengan benar.</div></div>
                        <?php endif; ?>
                        <h2>Kuis Modul</h2>
                        <form action="includes/proses_jawaban_kuis.php" method="POST" onsubmit="return validateQuizForm();">
                            <input type="hidden" name="id_modul" value="<?php echo $id_modul_aktif; ?>"><input type="hidden" name="id_kursus" value="<?php echo $id_kursus; ?>">
                            <?php foreach($quiz_questions as $index => $question): 
                                $has_answered = isset($user_answers[$question['id']]);
                                $user_choice = $has_answered ? $user_answers[$question['id']]['jawaban_dipilih'] : '';
                                $is_correct = $has_answered ? $user_answers[$question['id']]['benar'] : false;
                            ?>
                            <div class="quiz-question">
                                <p><?php echo ($index + 1) . ". " . htmlspecialchars($question['soal']); ?></p>
                                <div class="quiz-options">
                                    <?php foreach (['A', 'B', 'C', 'D'] as $option): 
                                        $class = '';
                                        if ($has_answered) {
                                            if ($option == $question['jawaban_benar']) { $class = 'correct'; } 
                                            elseif ($option == $user_choice && !$is_correct) { $class = 'incorrect'; }
                                        }
                                    ?>
                                    <label class="<?php echo $class; ?>">
                                        <input type="radio" name="jawaban[<?php echo $question['id']; ?>]" value="<?php echo $option; ?>" <?php if($has_answered) echo 'disabled'; if($user_choice == $option) echo ' checked'; ?>>
                                        <span><?php echo htmlspecialchars($question['pilihan_' . strtolower($option)]); ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php if(empty($user_answers)): ?>
                                <button type="submit" class="btn-submit-quiz">Kirim Jawaban</button>
                            <?php else: ?>
                                <button type="button" class="btn-submit-quiz" disabled>Kuis Selesai Dikerjakan</button>
                            <?php endif; ?>
                        </form>
                    </div>
                    <?php endif; ?>
                    <div class="navigation-buttons">
                        <?php if ($prev_modul_id): ?><a href="ruang_belajar.php?id_kursus=<?php echo $id_kursus; ?>&id_modul=<?php echo $prev_modul_id; ?>" class="btn-nav btn-prev">← Sebelumnya</a><?php else: ?><span class="btn-nav disabled">← Sebelumnya</span><?php endif; ?>
                        <?php $can_proceed = ( empty($quiz_questions) || !empty($user_answers) ); ?>
                        <?php if ($next_modul_id): ?>
                            <?php if ($can_proceed): ?><a href="ruang_belajar.php?id_kursus=<?php echo $id_kursus; ?>&id_modul=<?php echo $next_modul_id; ?>" class="btn-nav btn-next">Selanjutnya →</a><?php else: ?><span class="btn-nav disabled" title="Harap selesaikan kuis terlebih dahulu untuk melanjutkan">Selanjutnya →</span><?php endif; ?>
                        <?php else: ?>
                            <?php if ($can_proceed): ?><a href="includes/proses_selesaikan_kursus.php?id_kursus=<?php echo $id_kursus; ?>" class="btn-nav btn-next">Selesaikan Kursus →</a><?php else: ?><span class="btn-nav disabled" title="Harap selesaikan kuis terlebih dahulu">Selesaikan Kursus →</span><?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 50px;"><h2>Selamat Datang di Ruang Belajar!</h2><p>Silakan pilih modul di sebelah kiri untuk memulai pembelajaran Anda.</p></div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    <script>
        const sidebarToggle = document.getElementById('sidebar-toggle');
        const learningBody = document.getElementById('learning-body');
        sidebarToggle.addEventListener('click', () => {
            learningBody.classList.toggle('sidebar-collapsed');
            localStorage.setItem('learningSidebarState', learningBody.classList.contains('sidebar-collapsed') ? 'collapsed' : 'expanded');
        });
        document.addEventListener('DOMContentLoaded', () => {
            if (localStorage.getItem('learningSidebarState') === 'collapsed') {
                learningBody.classList.add('sidebar-collapsed');
            }
            const closeAlertButtons = document.querySelectorAll('.close-alert');
            closeAlertButtons.forEach(button => {
                button.addEventListener('click', function() {
                    this.parentElement.style.display = 'none';
                });
            });
        });
        function validateQuizForm() {
            const questions = document.querySelectorAll('.quiz-question');
            for (const question of questions) {
                const inputs = question.querySelectorAll('input[type="radio"]');
                if (!Array.from(inputs).some(i => i.checked)) {
                    alert('Harap jawab semua pertanyaan sebelum mengirim kuis.');
                    return false;
                }
            }
            return true;
        }
    </script>
</body>
</html>