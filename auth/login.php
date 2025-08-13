<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login - KelasKita</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        :root {
            --primary-color: #4F46E5; --primary-hover: #4338CA;
            --secondary-text: #6B7280; --border-color: #E5E7EB;
            --background-light: #F9FAFB; --text-dark: #111827;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif; background-color: #f8fafc;
            color: var(--text-dark); display: flex; justify-content: center;
            align-items: center; min-height: 100vh;
        }
        .login-container { display: flex; width: 100%; max-width: 1000px; min-height: 600px; margin: 20px; }
        .login-banner {
            flex: 1; background: url('https://images.unsplash.com/photo-1638443436690-db587cc66f12?q=80&w=1470&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D') no-repeat center center;
            background-size: cover; border-radius: 20px 0 0 20px; padding: 50px;
            display: flex; flex-direction: column; justify-content: space-between;
            color: white; position: relative;
        }
        .login-banner::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.7), rgba(0,0,0,0.1));
            border-radius: 20px 0 0 20px; z-index: 1;
        }
        .login-banner > * { position: relative; z-index: 2; }
        .logo { font-size: 24px; font-weight: 700; }
        .banner-text h1 { font-size: 36px; font-weight: 600; line-height: 1.3; }
        .login-form-wrapper {
            flex: 1; padding: 50px; background: #fff; border-radius: 0 20px 20px 0;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            display: flex; flex-direction: column; justify-content: space-between;
        }
        .form-header a {
            float: right; padding: 8px 20px; border: 1px solid var(--border-color);
            border-radius: 20px; text-decoration: none; color: var(--text-dark);
            font-weight: 500; font-size: 14px; transition: all 0.3s;
        }
        .form-header a:hover { background-color: var(--background-light); border-color: #ccc; }
        .form-content { width: 100%; max-width: 350px; margin: auto; }
        .form-content h2 { font-size: 24px; font-weight: 600; margin-bottom: 8px; color: var(--primary-color); }
        .form-content .subtitle { font-size: 14px; color: var(--secondary-text); margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px; }
        .form-group input {
            width: 100%; padding: 12px 15px; border: 1px solid var(--border-color);
            border-radius: 8px; font-size: 14px;
        }
        .form-group input:focus { outline: none; border-color: var(--primary-color); }
        
        /* === PERBAIKAN CSS FINAL === */
        .password-wrapper { position: relative; }
        .password-wrapper input#password { padding-right: 45px; } /* Beri ruang untuk ikon HANYA di input password */
        .toggle-password {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            cursor: pointer;
            color: #9CA3AF;
        }
        /* ============================ */

        .form-options { display: flex; justify-content: space-between; align-items: center; font-size: 12px; margin-bottom: 20px; }
        .form-options label { display: flex; align-items: center; }
        .form-options input { margin-right: 5px; }
        .form-options a { color: var(--primary-color); text-decoration: none; }
        .btn-login { width: 100%; padding: 12px; border: none; border-radius: 8px; background: var(--primary-color); color: white; font-size: 16px; font-weight: 600; cursor: pointer; transition: background 0.3s; }
        .btn-login:hover { background: var(--primary-hover); }
        .form-footer { text-align: center; font-size: 14px; color: var(--secondary-text); }
        .form-footer a { color: var(--primary-color); text-decoration: none; font-weight: 600; }
        .message { padding: 10px; border-radius: 8px; margin-bottom: 15px; text-align: center; font-size: 14px;}
        .error { background: #fee2e2; color: #dc2626; }
        .success { background: #dcfce7; color: #16a34a; }
        @media (max-width: 850px) { .login-container { flex-direction: column; max-width: 450px; } .login-banner { border-radius: 20px 20px 0 0; min-height: 250px; } .login-form-wrapper { border-radius: 0 0 20px 20px; } }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-banner"><div class="logo">📘 KelasKita</div><div class="banner-text"><h1>Buka Gerbang Pengetahuan Baru</h1><p>Mulai perjalanan belajarmu bersama kami.</p></div></div>
        <div class="login-form-wrapper">
            <div class="form-header"><a href="../index.php">Kembali ke Beranda</a></div>
            <div class="form-content">
                <h2>Selamat Datang!</h2>
                <p class="subtitle">Silakan masuk ke akun Anda.</p>
                <?php
                if (isset($_GET['error'])) { echo '<div class="message error">' . htmlspecialchars($_GET['error']) . '</div>'; }
                if (isset($_GET['success'])) { echo '<div class="message success">' . htmlspecialchars($_GET['success']) . '</div>'; }
                ?>
                <form action="../includes/proses_login.php" method="POST">
                    <div class="form-group"><label for="email">Alamat Email</label><input type="email" id="email" name="email" required></div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password" required>
                            <span class="toggle-password" onclick="togglePasswordVisibility()"><i class="fa-solid fa-eye" id="eye-icon"></i></span>
                        </div>
                    </div>
                    <div class="form-options"><label><input type="checkbox" name="remember"> Ingat saya</label><a href="#">Lupa Password?</a></div>
                    <button type="submit" class="btn-login">Login</button>
                </form>
            </div>
            <div class="form-footer"><p>Belum punya akun? <a href="register.php">Daftar sekarang</a></p></div>
        </div>
    </div>
    <script>
    function togglePasswordVisibility() {
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eye-icon');
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeIcon.classList.remove('fa-eye');
            eyeIcon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            eyeIcon.classList.remove('fa-eye-slash');
            eyeIcon.classList.add('fa-eye');
        }
    }
    </script>
</body>
</html>