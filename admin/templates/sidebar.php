<aside class="admin-sidebar">
    <div class="sidebar-header">
        <a href="index.php">📘 KelasKita</a>
    </div>
    <ul class="sidebar-nav">
        <li class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
            <a href="index.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a>
        </li>
        <li
            class="<?php echo ($current_page == 'kelola_kursus.php' || $current_page == 'tambah_kursus.php' || $current_page == 'edit_kursus.php' || $current_page == 'detail_kursus.php' || $current_page == 'kelola_kuis.php' || $current_page == 'tambah_soal.php' || $current_page == 'edit_soal.php') ? 'active' : ''; ?>">
            <a href="kelola_kursus.php"><i class="fa-solid fa-book"></i> <span>Kelola Kursus</span></a>
        </li>
        <li
            class="<?php echo ($current_page == 'kelola_kategori.php' || $current_page == 'tambah_kategori.php' || $current_page == 'edit_kategori.php') ? 'active' : ''; ?>">
            <a href="kelola_kategori.php"><i class="fa-solid fa-tags"></i> <span>Kelola Kategori</span></a>
        </li>
        <li
            class="<?php echo ($current_page == 'kelola_pengguna.php' || $current_page == 'edit_pengguna.php') ? 'active' : ''; ?>">
            <a href="kelola_pengguna.php"><i class="fa-solid fa-users"></i> <span>Kelola Pengguna</span></a>
        </li>
    </ul>
    <div class="sidebar-footer">
        <a href="../auth/logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>
<main class="admin-main-content">
    <div class="admin-topbar">
        <button class="sidebar-toggle" id="sidebar-toggle">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="admin-info">
            <span>Selamat datang, <strong><?php echo htmlspecialchars($_SESSION['user_nama']); ?></strong>!</span>
        </div>
    </div>