<?php
session_start();
require_once '../config/database.php';

// DEFINISI VARIABLE
$isLoggedIn = isset($_SESSION['user_id']);
$username = $_SESSION['username'] ?? 'Guest';

// Buat tabel contacts jika belum ada
$pdo->exec("CREATE TABLE IF NOT EXISTS contacts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    is_read INT DEFAULT 0,
    replied INT DEFAULT 0,
    reply TEXT NULL,
    reply_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $message = $_POST['message'];
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    
    $stmt = $pdo->prepare("INSERT INTO contacts (user_id, name, email, message) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$user_id, $name, $email, $message])) {
        $success = "✅ Pesan berhasil dikirim! Admin akan segera merespon.";
    } else {
        $error = "❌ Gagal mengirim pesan, silakan coba lagi.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hubungi Kami | Chibi's Store</title>
    <!-- Google Fonts & Bootstrap -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,600;14..32,700;14..32,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --book-deep: #4A1D6D;
            --book-navy: #6B3FA0;
            --book-purple-light: #9B6BC2;
            --book-purple-soft: #C9A8E8;
            --book-gold: #D4AF37;
            --book-gold-dark: #B88B2C;
            --book-light-bg: #F5F0F9;
            --book-gray: #EDE4F5;
            --book-text: #3A1D5C;
            --book-text-muted: #7A5A9E;
            --transition: all 0.25s cubic-bezier(0.2, 0.9, 0.4, 1.1);
        }

        body {
            font-family: 'Inter', 'Plus Jakarta Sans', sans-serif;
            background-color: var(--book-light-bg);
            color: var(--book-text);
            overflow-x: hidden;
        }

        h1, h2, h3, h4, .navbar-brand, .footer-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #e2d8f0;
        }
        ::-webkit-scrollbar-thumb {
            background: var(--book-purple-light);
            border-radius: 10px;
        }

        /* NAVBAR */
        .navbar {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.02), 0 1px 0 rgba(0, 0, 0, 0.05);
            padding: 12px 0;
        }
        .navbar-brand {
            font-size: 1.6rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent !important;
        }
        .navbar-brand i {
            background: none;
            color: var(--book-gold);
            font-size: 1.7rem;
            margin-right: 8px;
        }
        .nav-link {
            font-weight: 600;
            color: var(--book-navy) !important;
            margin: 0 6px;
            transition: var(--transition);
        }
        .nav-link:hover, .nav-link.active {
            color: var(--book-gold) !important;
        }
        
        /* User Dropdown */
        .user-dropdown {
            background: var(--book-navy);
            border-radius: 50px;
            padding: 5px 15px;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
        }
        .user-dropdown:hover {
            background: var(--book-gold);
            color: var(--book-navy);
        }
        .user-avatar-small {
            width: 32px;
            height: 32px;
            background: var(--book-gold);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--book-navy);
        }

        /* Hero Section */
        .hero-contact {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            padding: 60px 0;
            text-align: center;
            color: white;
            margin-bottom: 60px;
            border-radius: 28px;
        }
        .hero-contact .badge-premium {
            background: rgba(212, 175, 55, 0.2);
            backdrop-filter: blur(4px);
            padding: 8px 20px;
            border-radius: 60px;
            font-weight: 600;
            letter-spacing: 2px;
            font-size: 0.8rem;
            border-left: 2px solid var(--book-gold);
            display: inline-block;
            margin-bottom: 24px;
        }
        .hero-contact h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 20px;
        }
        .hero-contact p {
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
            opacity: 0.9;
        }

        /* Contact Info Cards */
        .contact-info-card {
            background: white;
            border-radius: 24px;
            padding: 30px;
            text-align: center;
            transition: var(--transition);
            height: 100%;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        .contact-info-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 35px -12px rgba(0, 0, 0, 0.1);
        }
        .contact-icon {
            width: 70px;
            height: 70px;
            background: rgba(212, 175, 55, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: var(--book-gold-dark);
            margin: 0 auto 20px;
        }
        .contact-info-card h5 {
            font-weight: 700;
            color: var(--book-navy);
            margin-bottom: 10px;
        }
        .contact-info-card p {
            color: var(--book-text-muted);
            margin-bottom: 5px;
        }
        .contact-info-card small {
            color: var(--book-text-muted);
        }

        /* Contact Form */
        .contact-form-card {
            background: white;
            border-radius: 28px;
            padding: 40px;
            box-shadow: 0 20px 35px -12px rgba(0, 0, 0, 0.05);
            margin-bottom: 60px;
        }
        .form-group {
            margin-bottom: 25px;
        }
        .form-group label {
            font-weight: 600;
            color: var(--book-navy);
            margin-bottom: 8px;
            display: block;
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #e0e0e0;
            border-radius: 16px;
            font-size: 14px;
            transition: var(--transition);
            font-family: inherit;
        }
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--book-gold);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }
        .btn-submit {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            color: white;
            border: none;
            padding: 14px 35px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
            transition: var(--transition);
            width: 100%;
        }
        .btn-submit:hover {
            background: var(--book-gold);
            color: var(--book-navy);
            transform: translateY(-3px);
        }
        
        /* Alert */
        .alert-custom {
            padding: 15px 20px;
            border-radius: 16px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-success-custom {
            background: #D1FAE5;
            color: #065F46;
            border-left: 4px solid #10B981;
        }
        .alert-error-custom {
            background: #FEE2E2;
            color: #991B1B;
            border-left: 4px solid #EF4444;
        }
        
        /* Pill Tag */
        .pill-tag {
            background: #FEF5E6;
            color: var(--book-gold-dark);
            font-size: 0.75rem;
            padding: 6px 14px;
            border-radius: 40px;
            font-weight: 700;
            display: inline-block;
        }
        
        /* Footer */
        footer {
            background: #3D1A6B;
            border-top: 1px solid rgba(212, 175, 55, 0.15);
            margin-top: 60px;
        }
        .footer-link {
            color: #D4C4E8;
            transition: 0.2s;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 12px;
            font-size: 0.9rem;
        }
        .footer-link:hover {
            color: var(--book-gold);
            transform: translateX(5px);
        }
        .social-icon {
            background: rgba(255,255,255,0.05);
            transition: 0.2s;
        }
        .social-icon:hover {
            background: var(--book-gold);
            color: #3D1A6B !important;
            transform: translateY(-4px);
        }
        
        @media (max-width: 768px) {
            .hero-contact h1 { font-size: 2rem; }
            .hero-contact { border-radius: 20px; }
            .contact-form-card { padding: 25px; }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-book-open"></i> Chibi's Store
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav ms-auto align-items-center gap-2">
                <li class="nav-item">
                    <a class="nav-link" href="index.php"><i class="fas fa-home me-1"></i> Beranda</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="about.php"><i class="fas fa-info-circle me-1"></i> Tentang</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="contact.php"><i class="fas fa-envelope me-1"></i> Kontak</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="cart.php"><i class="fas fa-shopping-cart me-1"></i> Keranjang</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="user-dropdown dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <div class="user-avatar-small">
                            <i class="fas fa-user fa-sm"></i>
                        </div>
                        <span><?= htmlspecialchars($username) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="orders.php"><i class="fas fa-box me-2"></i> Pesanan Saya</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- HERO SECTION -->
<section class="hero-contact">
    <div class="container">
        <div class="badge-premium">📞 HUBUNGI KAMI</div>
        <h1>Kami Siap Membantu Anda</h1>
        <p>Punya pertanyaan, saran, atau membutuhkan bantuan? Tim kami siap melayani Anda dengan senang hati.</p>
    </div>
</section>

<div class="container">
    <!-- Contact Info Cards -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="contact-info-card">
                <div class="contact-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <h5>Alamat Kami</h5>
                <p>Jl. iskandarsyah No. 107</p>
                <p>Jakarta Selatan, 12345</p>
                <small>Indonesia</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="contact-info-card">
                <div class="contact-icon">
                    <i class="fas fa-phone-alt"></i>
                </div>
                <h5>Telepon & WhatsApp</h5>
                <p>+62 877 3923 8614</p>
                <p>+62 877 3923 8614</p>
                <small>Senin-Minggu, 08:00-20:00</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="contact-info-card">
                <div class="contact-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <h5>Email & Sosial Media</h5>
                <p>cs@chibistore.com</p>
                <p>@chibistore.indonesia</p>
                <small>Balas dalam 1x24 jam</small>
            </div>
        </div>
    </div>
    
    <div class="row g-5">
        <!-- Contact Form -->
        <div class="col-lg-7">
            <div class="contact-form-card">
                <div class="text-center mb-4">
                    <span class="pill-tag d-inline-block mb-3">📝 Kirim Pesan</span>
                    <h3 class="fw-bold" style="color: var(--book-navy);">Kirim Pesan ke Admin</h3>
                    <div class="mx-auto my-3" style="width: 60px; height: 3px; background: var(--book-gold); border-radius: 4px;"></div>
                    <p class="text-muted">Isi formulir di bawah ini, tim kami akan segera merespon pesan Anda.</p>
                </div>
                
                <?php if(isset($success)): ?>
                    <div class="alert-custom alert-success-custom">
                        <i class="fas fa-check-circle fa-lg"></i>
                        <div><?= $success ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if(isset($error)): ?>
                    <div class="alert-custom alert-error-custom">
                        <i class="fas fa-exclamation-circle fa-lg"></i>
                        <div><?= $error ?></div>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label><i class="fas fa-user me-2"></i>Nama Lengkap</label>
                        <input type="text" name="name" placeholder="Masukkan nama lengkap Anda" required value="<?= $isLoggedIn ? htmlspecialchars($username) : '' ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope me-2"></i>Alamat Email</label>
                        <input type="email" name="email" placeholder="Masukkan email aktif Anda" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-comment-dots me-2"></i>Pesan</label>
                        <textarea name="message" rows="5" placeholder="Tulis pesan, pertanyaan, atau saran Anda di sini..." required></textarea>
                    </div>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane me-2"></i> Kirim Pesan
                    </button>
                </form>
            </div>
        </div>
        
        <!-- FAQ / Info Side -->
        <div class="col-lg-5">
            <div class="contact-form-card">
                <div class="text-center mb-4">
                    <div class="contact-icon" style="margin: 0 auto 20px;">
                        <i class="fas fa-question-circle"></i>
                    </div>
                    <h5 class="fw-bold" style="color: var(--book-navy);">Pertanyaan Umum</h5>
                    <div class="mx-auto my-3" style="width: 50px; height: 2px; background: var(--book-gold); border-radius: 4px;"></div>
                </div>
                
                <div class="mb-4">
                    <h6 class="fw-bold mb-2"><i class="fas fa-truck me-2" style="color: var(--book-gold);"></i> Berapa lama pengiriman?</h6>
                    <p class="small text-muted">Pengiriman dalam kota 1-2 hari, luar kota 3-5 hari kerja.</p>
                </div>
                
                <div class="mb-4">
                    <h6 class="fw-bold mb-2"><i class="fas fa-credit-card me-2" style="color: var(--book-gold);"></i> Metode pembayaran apa saja?</h6>
                    <p class="small text-muted">Transfer bank QRIS, dan COD tersedia.</p>
                </div>
                
                <div class="mb-4">
                    <h6 class="fw-bold mb-2"><i class="fas fa-undo-alt me-2" style="color: var(--book-gold);"></i> Bisa retur buku?</h6>
                    <p class="small text-muted">Bisa. Retur dalam 7 hari jika buku cacat atau salah kirim.</p>
                </div>
                
                <div>
                    <h6 class="fw-bold mb-2"><i class="fas fa-gem me-2" style="color: var(--book-gold);"></i> Ada program member?</h6>
                    <p class="small text-muted">Ya, daftar gratis dan dapatkan poin setiap belanja yang bisa ditukar diskon.</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Riwayat Pesan dan Balasan -->
    <?php if($isLoggedIn): ?>
    <?php
    $user_id = $_SESSION['user_id'];
    $stmt_history = $pdo->prepare("SELECT * FROM contacts WHERE user_id = ? ORDER BY id DESC");
    $stmt_history->execute([$user_id]);
    $user_messages = $stmt_history->fetchAll();
    ?>
    <?php if(count($user_messages) > 0): ?>
    <div class="contact-form-card mt-5">
        <div class="text-center mb-4">
            <span class="pill-tag d-inline-block mb-3">📋 Riwayat Pesan</span>
            <h3 class="fw-bold" style="color: var(--book-navy);">Pesan & Balasan Anda</h3>
            <div class="mx-auto my-3" style="width: 60px; height: 3px; background: var(--book-gold); border-radius: 4px;"></div>
        </div>
        <?php foreach($user_messages as $user_msg): ?>
        <div class="card mb-3 p-3" style="border-radius: 16px; border: 1px solid #eee;">
            <div class="d-flex justify-content-between">
                <strong style="color: var(--book-navy);">Pesan Anda (<?= date('d/m/Y H:i', strtotime($user_msg['created_at'])) ?>)</strong>
                <?php if($user_msg['replied'] == 1): ?>
                    <span style="background: #27ae60; color: white; padding: 2px 8px; border-radius: 20px; font-size: 10px;">✓ Terbalas</span>
                <?php else: ?>
                    <span style="background: #D4AF37; color: #6B3FA0; padding: 2px 8px; border-radius: 20px; font-size: 10px;">⏳ Menunggu</span>
                <?php endif; ?>
            </div>
            <p class="mt-2"><?= nl2br(htmlspecialchars($user_msg['message'])) ?></p>
            
            <?php if(!empty($user_msg['reply'])): ?>
                <div style="background: #F5F0F9; padding: 15px; border-radius: 12px; margin-top: 10px;">
                    <strong style="color: #6B3FA0;"><i class="fas fa-reply"></i> Balasan Admin:</strong>
                    <p class="mt-2 mb-0"><?= nl2br(htmlspecialchars($user_msg['reply'])) ?></p>
                    <small class="text-muted"><?= date('d/m/Y H:i', strtotime($user_msg['reply_at'])) ?></small>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<!-- FOOTER -->
<?php include 'footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>