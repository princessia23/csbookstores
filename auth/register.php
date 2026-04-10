<?php
session_start();
require_once '../config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Semua field harus diisi!';
    } elseif ($password !== $confirm_password) {
        $error = 'Password dan konfirmasi tidak cocok!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } else {
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Cek duplikat
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->fetch()) {
            $error = 'Username atau email sudah terdaftar!';
        } else {
            // Insert
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'user')");
            if ($stmt->execute([$username, $email, $hashedPassword])) {
                $success = 'Registrasi berhasil! Silakan login.';
                // Redirect after 2 seconds
                echo '<meta http-equiv="refresh" content="2;url=login.php">';
            } else {
                $error = 'Gagal registrasi. Coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar | Chibi's Store</title>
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
            background: linear-gradient(135deg, #6B3FA0 0%, #4A1D6D 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        /* Container utama */
        .register-container {
            background: white;
            border-radius: 32px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            display: flex;
            width: 100%;
            max-width: 1120px;
            overflow: hidden;
            min-height: 600px;
        }

        /* Sisi Kiri - Gambar */
        .register-left {
            flex: 1.2;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #6B3FA0 0%, #4A1D6D 100%);
        }

        .register-left img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            position: absolute;
            top: 0;
            left: 0;
            opacity: 0.7;
        }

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
            background: linear-gradient(135deg, #FFFFFF, #D4AF37);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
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
            color: #D4AF37;
        }

        /* Sisi Kanan - Form */
        .register-right {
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
            color: #6B3FA0;
            margin-bottom: 8px;
        }

        .form-header p {
            color: #7A5A9E;
            font-size: 14px;
        }

        /* Error & Success message */
        .error-message, .success-message {
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
        }

        .error-message {
            background: #FEF2F2;
            border: 1px solid #FEE2E2;
            color: #DC2626;
        }

        .success-message {
            background: #D1FAE5;
            border: 1px solid #A7F3D0;
            color: #065F46;
        }

        .error-message i, .success-message i {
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
            border-color: #6B3FA0;
            background: white;
            box-shadow: 0 0 0 3px rgba(107, 63, 160, 0.1);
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

        /* Button */
        .btn-register {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #6B3FA0 0%, #9B6BC2 100%);
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 24px;
        }

        .btn-register:hover {
            background: #D4AF37;
            color: #6B3FA0;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(212, 175, 55, 0.3);
        }

        /* Login link */
        .login-text {
            text-align: center;
            font-size: 14px;
            color: #6B7280;
        }

        .login-text a {
            color: #6B3FA0;
            text-decoration: none;
            font-weight: 700;
        }

        .login-text a:hover {
            text-decoration: underline;
            color: #D4AF37;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .register-left {
                display: none;
            }
            .register-right {
                padding: 32px 24px;
            }
            .register-container {
                max-width: 450px;
            }
        }
    </style>
</head>
<body>
<div class="register-container">
    <!-- Sisi Kiri: Gambar -->
    <div class="register-left">
        <img src="../uploads/depanlogin.png" alt="Book Collection" onerror="this.style.display='none'">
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

    <!-- Sisi Kanan: Form Register -->
    <div class="register-right">
        <div class="form-header">
            <h3>Daftar Akun Baru</h3>
            <p>Isi data berikut untuk mendaftar</p>
        </div>

        <?php if($error): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-circle"></i>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
        <?php endif; ?>

        <?php if($success): ?>
        <div class="success-message">
            <i class="fas fa-check-circle"></i>
            <span><?= $success ?> <i class="fas fa-spinner fa-spin"></i> Mengalihkan...</span>
        </div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <label>Username</label>
                <div class="input-wrapper">
                    <i class="fas fa-user"></i>
                    <input type="text" name="username" placeholder="Masukkan username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
                </div>
            </div>

            <div class="input-group">
                <label>Email</label>
                <div class="input-wrapper">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="Masukkan email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
            </div>

            <div class="input-group">
                <label>Password</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" id="password" placeholder="Minimal 6 karakter" required>
                    <i class="fas fa-eye-slash toggle-password" onclick="togglePassword('password')"></i>
                </div>
            </div>

            <div class="input-group">
                <label>Konfirmasi Password</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="confirm_password" id="confirm_password" placeholder="Ulangi password" required>
                    <i class="fas fa-eye-slash toggle-password" onclick="togglePassword('confirm_password')"></i>
                </div>
            </div>

            <button type="submit" class="btn-register">
                <i class="fas fa-user-plus" style="margin-right: 8px;"></i> Daftar Sekarang
            </button>
        </form>

        <div class="login-text">
            Sudah punya akun? <a href="login.php">Masuk Sekarang</a>
        </div>
    </div>
</div>

<script>
    function togglePassword(fieldId) {
        const password = document.getElementById(fieldId);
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
</script>
</body>
</html>