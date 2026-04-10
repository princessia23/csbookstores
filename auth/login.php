<?php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Verifikasi password (support bcrypt dan MD5)
        $passwordValid = false;
        
        if (password_verify($password, $user['password'])) {
            $passwordValid = true;
        }
        elseif (strlen($user['password']) == 32 && md5($password) === $user['password']) {
            $passwordValid = true;
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $updateStmt->execute([$newHash, $user['id']]);
        }
        
        if ($passwordValid) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_time'] = time();
            
            // Redirect - user langsung ke index.php (halaman utama)
            if ($user['role'] == 'admin') {
                header('Location: ../admin/dashboard.php');
            } else {
                header('Location: ../user/index.php');
            }
            exit();
        } else {
            $error = "Username atau password salah!";
        }
    } else {
        $error = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | CSBookStore</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        /* Container utama */
        .login-container {
            background: white;
            border-radius: 32px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            display: flex;
            width: 100%;
            max-width: 1120px;
            overflow: hidden;
            min-height: 600px;
        }

        /* Sisi Kiri - Gambar Buku Full (Tanpa Overlay) */
        .login-left {
            flex: 1.2;
            position: relative;
            overflow: hidden;
        }

        .login-left img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            position: absolute;
            top: 0;
            left: 0;
        }

        /* HANYA teks doang yang pake background, gambar tetep full keliatan */
        .left-content {
            position: relative;
            z-index: 2;
            padding: 40px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: white;
        }

        /* Logo gambar */
        .logo-area {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        .logo-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 20px;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(8px);
            padding: 8px;
            margin-bottom: 10px;
        }

        .logo-area p {
            font-size: 14px;
            opacity: 0.9;
            margin-top: 8px;
            margin-left: 0px;
            background: rgba(0,0,0,0.3);
            display: inline-block;
            padding: 4px 16px;
            border-radius: 50px;
            backdrop-filter: blur(4px);
        }

        .hero-text {
            text-align: center;
            margin: 20px 0;
        }

        .hero-text h1 {
            font-size: 42px;
            font-weight: 800;
            margin-bottom: 0;
            line-height: 1.2;
            background: linear-gradient(135deg, #FFFFFF, #FFD700);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: none;
        }

        .quote-area {
            text-align: center;
            font-style: italic;
            font-size: 14px;
            background: rgba(0,0,0,0.35);
            padding: 12px 20px;
            border-radius: 50px;
            backdrop-filter: blur(8px);
            width: fit-content;
            margin: 0 auto;
        }

        .quote-area i {
            margin-right: 8px;
        }

        /* Sisi Kanan - Form */
        .login-right {
            flex: 1;
            padding: 48px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: white;
        }

        .form-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .form-header h3 {
            font-size: 28px;
            font-weight: 800;
            color: #1F2937;
            margin-bottom: 8px;
        }

        .form-header p {
            color: #6B7280;
            font-size: 14px;
        }

        /* Error message */
        .error-message {
            background: #FEF2F2;
            border: 1px solid #FEE2E2;
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #DC2626;
            font-size: 14px;
        }

        .error-message i {
            font-size: 18px;
        }

        /* Input fields */
        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i:first-child {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #9CA3AF;
            font-size: 18px;
        }

        .input-wrapper input {
            width: 100%;
            padding: 14px 16px 14px 48px;
            border: 1.5px solid #E5E7EB;
            border-radius: 14px;
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            transition: all 0.2s;
            background: #F9FAFB;
        }

        .input-wrapper input:focus {
            outline: none;
            border-color: #4F46E5;
            background: white;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .toggle-password {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #9CA3AF;
            font-size: 18px;
        }

        /* Options row */
        .options-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0 28px;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #4B5563;
            cursor: pointer;
        }

        .checkbox-label input {
            width: 16px;
            height: 16px;
            accent-color: #4F46E5;
            cursor: pointer;
        }

        .forgot-link {
            font-size: 14px;
            color: #4F46E5;
            text-decoration: none;
            font-weight: 600;
        }

        .forgot-link:hover {
            text-decoration: underline;
        }

        /* Button */
        .btn-login {
            width: 100%;
            padding: 14px;
            background: #9B6BC2;
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 24px;
        }

        .btn-login:hover {
            background: #6B3FA0;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(79, 70, 229, 0.3);
        }

        /* Register link */
        .register-text {
            text-align: center;
            font-size: 14px;
            color: #6B7280;
        }

        .register-text a {
            color: #6B3FA0;
            text-decoration: none;
            font-weight: 700;
        }

        .register-text a:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .login-left {
                display: none;
            }
            .login-right {
                padding: 32px 24px;
            }
            .login-container {
                max-width: 450px;
            }
        }
    </style>
</head>
<body>
<div class="login-container">
    <!-- Sisi Kiri: Gambar Buku FULL, tanpa overlay apapun -->
    <div class="login-left">
        <img src="../uploads/ilmu.png" alt="Book Collection" onerror="this.src='https://placehold.co/800x1000/4F46E5/white?text=CSBookStore'">
        <div class="left-content">
            <div class="logo-area">
                <img src="../uploads/logo.jpg" alt="Logo" class="logo-img" onerror="this.style.display='none'">
                <p>#TumbuhBersamaLiterasi</p>
            </div>
            <div class="quote-area">
                <i class="fas fa-quote-left"></i> Membaca adalah jendela dunia, dan buku adalah kuncinya.
            </div>
        </div>
    </div>

    <!-- Sisi Kanan: Form Login -->
    <div class="login-right">
        <div class="form-header">
            <h3>Masuk ke Akun</h3>
            <p>Isi data berikut untuk mengakses akunmu</p>
        </div>

        <?php if(isset($error)): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-circle"></i>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <label>Username / Email</label>
                <div class="input-wrapper">
                    <i class="fas fa-envelope"></i>
                    <input type="text" name="username" placeholder="Masukkan username atau email" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
                </div>
            </div>

            <div class="input-group">
                <label>Kata Sandi</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" id="password" placeholder="Masukkan kata sandi" required>
                    <i class="fas fa-eye-slash toggle-password" onclick="togglePassword()"></i>
                </div>
            </div>

            <div class="options-row">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember">
                    <span>Ingat saya</span>
                </label>
                <a href="#" class="forgot-link">Lupa kata sandi?</a>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt" style="margin-right: 8px;"></i> Masuk Sekarang
            </button>
        </form>

        <div class="register-text">
            Belum punya akun? <a href="register.php">Daftar Sekarang</a>
        </div>
    </div>
</div>

<script>
    function togglePassword() {
        const password = document.getElementById('password');
        const icon = event.target;
        if (password.type === 'password') {
            password.type = 'text';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        } else {
            password.type = 'password';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        }
    }

    // Remember me functionality
    if (localStorage.getItem('rememberedUser')) {
        document.querySelector('input[name="username"]').value = localStorage.getItem('rememberedUser');
        document.querySelector('input[name="remember"]').checked = true;
    }

    document.querySelector('input[name="remember"]').addEventListener('change', function(e) {
        if (e.target.checked) {
            localStorage.setItem('rememberedUser', document.querySelector('input[name="username"]').value);
        } else {
            localStorage.removeItem('rememberedUser');
        }
    });
</script>
</body>
</html>