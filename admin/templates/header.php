<?php
// Ambil nama file saat ini untuk menandai link aktif di sidebar
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Admin Panel'; ?> - KelasKita</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* === 1. PENGATURAN DASAR & LAYOUT UTAMA === */
        :root {
            --primary: #4F46E5; --primary-hover: #4338CA; --accent: #facc15;
            --bg-light: #f8fafc; --bg-dark: #1f2937; --border-color: #e5e7eb;
            --text-dark: #111827; --text-light: #6b7280;
            --success-bg: #f0fdf4; --success-text: #15803d; --success-border: #4ade80;
            --error-bg: #fef2f2; --error-text: #b91c1c; --error-border: #f87171;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Poppins', sans-serif; background-color: var(--bg-light);
            color: var(--text-dark); font-weight: 400;
        }
        h1, h2, h3, h4, h5, h6 { font-weight: 600; }
        .admin-wrapper { display: flex; }
        .admin-main-content { flex-grow: 1; margin-left: 250px; transition: margin-left 0.3s ease; }
        .admin-container { padding: 30px; }
        .content-card { 
            background: white; padding: 30px; border-radius: 12px; 
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px -1px rgba(0, 0, 0, 0.1);
        }
        .content-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .content-header h1 { font-size: 22px; font-weight: 600; }
        .message {
            position: relative; padding: 15px 50px 15px 20px; border-radius: 8px;
            margin-bottom: 20px; font-size: 15px; font-weight: 500; border-left: 5px solid;
        }
        .message.success { background-color: var(--success-bg); color: var(--success-text); border-color: var(--success-border); }
        .message.error { background-color: var(--error-bg); color: var(--error-text); border-color: var(--error-border); }
        .close-alert {
            position: absolute; top: 50%; right: 20px; transform: translateY(-50%);
            background: none; border: none; font-size: 24px; color: inherit;
            cursor: pointer; opacity: 0.7; transition: opacity 0.2s;
        }
        .close-alert:hover { opacity: 1; }
        .dashboard-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: linear-gradient(135deg, #4F46E5, #3730A3); color: white; padding: 25px; border-radius: 12px; display: flex; align-items: center; gap: 20px; transition: transform 0.3s ease; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card .icon { font-size: 36px; opacity: 0.8; }
        .stat-card .info .number { font-size: 32px; font-weight: 700; }
        .stat-card .info .label { font-size: 16px; opacity: 0.9; }
        .dashboard-charts { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 30px; }
        .chart-container { position: relative; height: 350px; width: 100%; margin-top: 20px; }
        .admin-sidebar {
            width: 250px; background: var(--bg-dark); color: #9ca3af; min-height: 100vh;
            display: flex; flex-direction: column; transition: margin-left 0.3s ease;
            position: fixed; top: 0; left: 0; z-index: 1000;
        }
        .sidebar-header { padding: 20px; text-align: center; border-bottom: 1px solid #374151; }
        .sidebar-header a { color: white; text-decoration: none; font-weight: 500; font-size: 20px; }
        .sidebar-nav { list-style: none; padding: 20px 0; margin: 0; flex-grow: 1; }
        .sidebar-nav a { display: flex; align-items: center; gap: 15px; padding: 12px 25px; color: #d1d5db; text-decoration: none; font-weight: 500; border-left: 3px solid transparent; transition: all 0.2s ease-in-out; }
        .sidebar-nav a i { width: 20px; text-align: center; }
        .sidebar-nav a:hover { background: #374151; color: white; }
        .sidebar-nav li.active > a { color: white; border-left-color: var(--primary); }
        .sidebar-footer a { display: flex; align-items: center; justify-content: center; gap: 10px; padding: 10px; border-radius: 8px; color: var(--accent); text-decoration: none; font-weight: 500; transition: background-color 0.2s ease; }
        .sidebar-footer a:hover { background-color: #374151; }
        .admin-topbar { background: white; padding: 15px 30px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        .sidebar-toggle { background: none; border: none; font-size: 20px; cursor: pointer; color: #374151; }
        body.sidebar-collapsed .admin-sidebar { margin-left: -250px; }
        body.sidebar-collapsed .admin-main-content { margin-left: 0; }
        
        /* === STYLE UNTUK SEMUA JENIS TOMBOL === */
        .btn-add { background-color: var(--primary); border: 1px solid var(--primary); color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: all 0.2s ease; }
        .btn-add:hover { background-color: var(--primary-hover); border-color: var(--primary-hover); }
        .btn-filter { padding: 10px 25px; border: none; border-radius: 8px; background: #eab308; color: white; font-size: 15px; font-weight: 600; cursor: pointer; transition: background-color 0.2s; }
        .btn-filter:hover { background-color: #ca8a04; }
        .btn-primary-action { background: var(--primary); color: white; padding: 12px 25px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 16px; border: none; cursor: pointer; transition: all 0.3s ease; }
        .btn-primary-action:hover { background: var(--primary-hover); }

        /* === STYLE UNTUK SEMUA JENIS FORM === */
        .search-filter-bar { display: flex; gap: 15px; align-items: center; margin-bottom: 25px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 500; margin-bottom: 8px; color: var(--text-dark); }
        
        /* ATURAN UMUM YANG MENCAKUP SEMUA INPUT */
        input[type="text"], 
        input[type="number"], 
        input[type="file"], 
        input[type="password"], /* <-- PERBAIKANNYA DI SINI */
        textarea, 
        select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 15px;
            font-family: 'Poppins', sans-serif;
            background-color: #f9fafb;
            transition: all 0.2s;
        }
        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: var(--primary);
            background-color: white;
            box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.2);
        }
        
        /* Pengaturan spesifik untuk search & filter bar */
        .search-filter-bar input, .search-filter-bar .select-wrapper, .search-filter-bar button { height: 48px; }
        .search-filter-bar input { flex-grow: 1; }
        .search-filter-bar .select-wrapper { flex-basis: 250px; flex-shrink: 0; }
        .search-filter-bar button { flex-shrink: 0; }
        
        /* Pengaturan untuk custom dropdown & password */
        .select-wrapper { position: relative; }
        select { -webkit-appearance: none; -moz-appearance: none; appearance: none; padding-right: 40px !important; }
        .select-wrapper::after { content: '\f078'; font-family: 'Font Awesome 6 Free'; font-weight: 900; position: absolute; top: 50%; right: 15px; transform: translateY(-50%); color: #9ca3af; pointer-events: none; }
        .password-wrapper { position: relative; }
        .password-wrapper input { padding-right: 45px !important; }
        .toggle-password { position: absolute; top: 50%; right: 15px; transform: translateY(-50%); cursor: pointer; color: #9CA3AF; }

        .form-group small { display: block; margin-top: 5px; font-size: 13px; color: var(--text-light); }
        .form-group textarea { height: auto !important; resize: vertical; min-height: 120px; }
        .form-action { text-align: right; margin-top: 30px; }

        /* === 5. TABEL & PAGINATION === */
        .admin-table { width: 100%; border-collapse: separate; border-spacing: 0 5px;}
        .admin-table th, .admin-table td { padding: 15px; text-align: left; vertical-align: middle; }
        .admin-table th { background-color: #f9fafb; font-size: 12px; text-transform: uppercase; color: var(--text-light); font-weight: 600; border-bottom: 2px solid var(--border-color); }
        .admin-table td { background-color: white; }
        .admin-table tr td:first-child { border-top-left-radius: 8px; border-bottom-left-radius: 8px; }
        .admin-table tr td:last-child { border-top-right-radius: 8px; border-bottom-right-radius: 8px; }
        .admin-table .actions { display: flex; gap: 10px; }
        .admin-table .actions a { display: inline-flex; align-items: center; justify-content: center; width: 35px; height: 35px; border-radius: 8px; text-decoration: none; transition: all 0.2s ease; }
        .admin-table .actions a.edit { background-color: #eef2ff; color: #4338ca; }
        .admin-table .actions a.edit:hover { background-color: #c7d2fe; color: #3730a3; }
        .admin-table .actions a.delete { background-color: #fee2e2; color: #b91c1c; }
        .admin-table .actions a.delete:hover { background-color: #fecaca; color: #991b1b; }
        .role-badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .role-badge.admin { background-color: #eef2ff; color: #4338ca; }
        .role-badge.siswa { background-color: #f0fdf4; color: #16a34a; }
        .pagination { display: flex; justify-content: flex-end; align-items: center; gap: 8px; margin-top: 30px; }
        .pagination a, .pagination span { text-decoration: none; padding: 8px 15px; border: 1px solid #d1d5db; border-radius: 8px; color: #4b5563; font-weight: 500; transition: all 0.2s ease; background-color: white; }
        .pagination a:hover { background-color: #f3f4f6; border-color: #9ca3af; }
        .pagination span.active { background-color: var(--primary); color: white; border-color: var(--primary); font-weight: 700; box-shadow: 0 1px 3px rgba(79, 70, 229, 0.3); }
        .pagination span.disabled { color: #9ca3af; background-color: #f3f4f6; cursor: not-allowed; }
    </style>
</head>
<body class="admin-body">
    <div class="admin-wrapper" id="admin-wrapper">