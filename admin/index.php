<?php
session_start();
$page_title = "Dashboard";

if (!isset($_SESSION['user_id']) || $_SESSION['user_peran'] !== 'admin') {
    header("Location: ../auth/login.php?error=Akses ditolak");
    exit();
}

require '../includes/koneksi.php';

// --- DATA UNTUK KARTU STATISTIK ---
$total_pengguna = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengguna")->fetch_assoc()['total'];
$total_kursus = mysqli_query($conn, "SELECT COUNT(*) as total FROM kursus")->fetch_assoc()['total'];
$total_pendaftaran = mysqli_query($conn, "SELECT COUNT(*) as total FROM pendaftaran")->fetch_assoc()['total'];


// =========================================================================================
// === PERUBAHAN LOGIKA CHART 1: MEMBUAT TAHUN MENJADI DINAMIS ===
// =========================================================================================

// 1. Dapatkan tahun saat ini secara dinamis
$current_year = date('Y');

// 2. Siapkan label untuk 12 bulan di tahun saat ini
$user_chart_labels = [];
for ($m = 1; $m <= 12; $m++) {
    $user_chart_labels[] = date('M', mktime(0, 0, 0, $m, 1, (int)$current_year));
}

// 3. Siapkan array data dengan 12 nilai nol sebagai default
$user_chart_data = array_fill(0, 12, 0);

// 4. Query baru untuk mengambil data pendaftaran HANYA di tahun saat ini
$query_user_chart = "SELECT MONTH(created_at) as bulan, COUNT(*) as jumlah 
                     FROM pengguna 
                     WHERE YEAR(created_at) = ?
                     GROUP BY bulan 
                     ORDER BY bulan ASC";
$stmt_user_chart = $conn->prepare($query_user_chart);
$stmt_user_chart->bind_param("i", $current_year);
$stmt_user_chart->execute();
$result_user_chart = $stmt_user_chart->get_result();

// 5. Petakan hasil query ke dalam array data
if ($result_user_chart) {
    while($row = mysqli_fetch_assoc($result_user_chart)){
        $month_index = $row['bulan'] - 1;
        $user_chart_data[$month_index] = $row['jumlah'];
    }
}
$stmt_user_chart->close();


// --- DATA UNTUK CHART 2: PENDAFTARAN PER KURSUS (Tetap Sama) ---
$query_course_chart = "SELECT k.judul, COUNT(p.id) as jumlah_pendaftaran 
                       FROM pendaftaran p 
                       JOIN kursus k ON p.id_kursus = k.id 
                       GROUP BY k.id 
                       ORDER BY jumlah_pendaftaran DESC 
                       LIMIT 5";
$result_course_chart = mysqli_query($conn, $query_course_chart);

$course_chart_labels = [];
$course_chart_data = [];
while($row = mysqli_fetch_assoc($result_course_chart)){
    $course_chart_labels[] = $row['judul'];
    $course_chart_data[] = $row['jumlah_pendaftaran'];
}


require 'templates/header.php';
require 'templates/sidebar.php';
?>

<div class="admin-container">
    <div class="content-header">
        <h1>Dashboard Admin</h1>
    </div>

    <div class="dashboard-stats">
        <div class="stat-card"><div class="icon"><i class="fa-solid fa-users"></i></div><div class="info"><div class="number"><?php echo $total_pengguna; ?></div><div class="label">Total Pengguna</div></div></div>
        <div class="stat-card"><div class="icon"><i class="fa-solid fa-book-open"></i></div><div class="info"><div class="number"><?php echo $total_kursus; ?></div><div class="label">Total Kursus</div></div></div>
        <div class="stat-card"><div class="icon"><i class="fa-solid fa-right-to-bracket"></i></div><div class="info"><div class="number"><?php echo $total_pendaftaran; ?></div><div class="label">Total Pendaftaran Kursus</div></div></div>
    </div>

    <div class="dashboard-charts">
        <div class="content-card">
            <h2>Pendaftaran Pengguna Baru (Tahun <?php echo $current_year; ?>)</h2>
            <div class="chart-container">
                <canvas id="userRegistrationChart"></canvas>
            </div>
        </div>
        <div class="content-card">
            <h2>5 Kursus Terpopuler</h2>
            <div class="chart-container">
                <canvas id="popularCoursesChart"></canvas>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Chart 1: Pendaftaran Pengguna (Line Chart)
    const userCtx = document.getElementById('userRegistrationChart');
    new Chart(userCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($user_chart_labels); ?>,
            datasets: [{
                label: 'Pengguna Baru',
                data: <?php echo json_encode($user_chart_data); ?>,
                fill: true,
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                borderColor: 'rgba(79, 70, 229, 1)',
                tension: 0.3,
                pointBackgroundColor: 'rgba(79, 70, 229, 1)',
                pointRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } },
            plugins: { legend: { display: false } }
        }
    });

    // Chart 2: Kursus Populer (Bar Chart)
    const courseCtx = document.getElementById('popularCoursesChart');
    new Chart(courseCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($course_chart_labels); ?>,
            datasets: [{
                label: 'Jumlah Pendaftaran',
                data: <?php echo json_encode($course_chart_data); ?>,
                backgroundColor: ['rgba(37, 99, 235, 0.8)','rgba(219, 39, 119, 0.8)','rgba(245, 158, 11, 0.8)','rgba(16, 185, 129, 0.8)','rgba(107, 114, 128, 0.8)'],
                borderColor: ['rgba(37, 99, 235, 1)','rgba(219, 39, 119, 1)','rgba(245, 158, 11, 1)','rgba(16, 185, 129, 1)','rgba(107, 114, 128, 1)'],
                borderWidth: 1
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } },
            plugins: { legend: { display: false } }
        }
    });
});
</script>

<?php
require 'templates/footer.php';
?>