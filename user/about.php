<?php 
session_start(); 
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}
$username = $_SESSION['username'] ?? 'Member';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami | Chibi's Store</title>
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
            font-weight: 500;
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

        .hero-about {
            position: relative;
            padding: 80px 0;
            text-align: center;
            color: white;
            margin-bottom: 50px;
            overflow: hidden;
            border-radius: 28px;
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
        }
        .hero-about::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: url('background.jpeg') center/cover no-repeat;
            opacity: 0.15;
            z-index: 0;
        }
        .hero-about .container {
            position: relative;
            z-index: 2;
        }
        .hero-about .badge-premium {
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
        .hero-about h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 20px;
        }
        .hero-about p {
            font-size: 1.1rem;
            max-width: 700px;
            margin: 0 auto;
            opacity: 0.9;
        }

        .story-section {
            background: white;
            border-radius: 28px;
            padding: 50px;
            margin-bottom: 50px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        }
        .story-icon {
            width: 80px;
            height: 80px;
            background: rgba(212, 175, 55, 0.1);
            border-radius: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: var(--book-gold-dark);
            margin-bottom: 20px;
        }
        .story-image-box {
            background: linear-gradient(135deg, var(--book-purple-light) 0%, var(--book-navy) 100%);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            min-height: 300px;
        }
        .story-image-box img {
            width: 100%;
            height: 100%;
            min-height: 300px;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        .story-image-box:hover img {
            transform: scale(1.05);
        }
        
        .vision-card, .mission-card {
            background: white;
            border-radius: 24px;
            padding: 35px;
            height: 100%;
            transition: var(--transition);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        .vision-card:hover, .mission-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        .vision-icon, .mission-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: var(--book-gold);
            margin-bottom: 25px;
        }
        
        .values-section {
            background: white;
            border-radius: 28px;
            padding: 50px;
            margin: 50px 0;
        }
        .value-item {
            text-align: center;
            padding: 30px 20px;
            transition: var(--transition);
            border-radius: 20px;
        }
        .value-item:hover {
            background: var(--book-light-bg);
            transform: translateY(-5px);
        }
        .value-icon {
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
        
        .testimoni-section {
            background: white;
            border-radius: 28px;
            padding: 50px;
            margin: 50px 0;
        }
        .testimoni-card {
            background: var(--book-light-bg);
            border-radius: 20px;
            padding: 30px;
            transition: var(--transition);
            height: 100%;
        }
        .testimoni-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        .testimoni-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(120deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            border-radius: 30%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--book-gold);
            margin-bottom: 15px;
        }
        .testimoni-text {
            font-style: italic;
            color: var(--book-text);
            line-height: 1.7;
            margin-bottom: 15px;
        }
        .testimoni-name {
            font-weight: 700;
            color: var(--book-navy);
            margin-bottom: 5px;
        }
        .testimoni-rating {
            color: var(--book-gold);
            font-size: 0.8rem;
        }
        
        .stats-about {
            background: linear-gradient(80deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            border-radius: 28px;
            padding: 40px 40px;
            margin: 50px 0;
            color: white;
        }
        .stat-number-about {
            font-size: 3rem;
            font-weight: 500;
            color: var(--book-gold);
            margin-bottom: 10px;
        }
        
        .pill-tag {
            background: #FEF5E6;
            color: var(--book-gold-dark);
            font-size: 0.75rem;
            padding: 6px 14px;
            border-radius: 40px;
            font-weight: 700;
            display: inline-block;
        }
        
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
            .hero-about { padding: 50px 0; }
            .hero-about h1 { font-size: 1.8rem; }
            .hero-about p { font-size: 0.9rem; }
            .story-section { padding: 30px; }
            .values-section { padding: 30px; }
            .testimoni-section { padding: 30px; }
            .stats-about { padding: 40px 20px; }
            .stat-number-about { font-size: 2rem; }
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
                    <a class="nav-link active" href="about.php"><i class="fas fa-info-circle me-1"></i> Tentang</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="contact.php"><i class="fas fa-envelope me-1"></i> Kontak</a>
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

<!-- HERO SECTION dengan BACKGROUND FOTO -->
<section class="hero-about">
    <div class="container">
        <div class="badge-premium">✨ TENTANG KAMI</div>
        <h1>Lebih Dari Sekadar<br>Toko Buku</h1>
        <p>Chibi's Store hadir sebagai jembatan antara pembaca dan pengetahuan, menyediakan ribuan buku berkualitas dengan pengalaman berbelanja terbaik.</p>
    </div>
</section>

<div class="container">
    <!-- Story Section dengan FOTO SENDIRI -->
    <div class="story-section">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="story-icon">
                    <i class="fas fa-book-reader"></i>
                </div>
                <h2 class="mb-3 fw-bold" style="color: var(--book-navy);">Cerita Chibi's Store</h2>
                <div style="width: 60px; height: 3px; background: var(--book-gold); margin-bottom: 20px;"></div>
                <p class="mb-3" style="line-height: 1.8;">Chibi's Store didirikan pada tahun 2024 dengan misi sederhana: membuat buku berkualitas lebih mudah diakses oleh masyarakat Indonesia. Bermula dari toko kecil di Jakarta, kini kami telah melayani ribuan pelanggan setia di seluruh Indonesia.</p>
                <p style="line-height: 1.8;">Kami percaya bahwa membaca adalah kunci untuk membuka pintu masa depan. Setiap buku yang kami jual dipilih dengan teliti untuk memastikan kualitas dan manfaatnya bagi pembaca.</p>
            </div>
            <div class="col-lg-6">
                <div class="story-image-box">
                    <img src="logo.png" alt="Toko Chibi's Store">
                </div>
            </div>
        </div>
    </div>
    
    <!-- Vision & Mission -->
    <div class="row g-4 mb-5">
        <div class="col-md-6">
            <div class="vision-card">
                <div class="vision-icon">
                    <i class="fas fa-eye"></i>
                </div>
                <h3 class="fw-bold mb-3" style="color: var(--book-navy);">Visi</h3>
                <p class="text-muted" style="line-height: 1.7;">Menjadi platform buku online terdepan di Indonesia yang memberdayakan masyarakat melalui pengetahuan dan literasi.</p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mission-card">
                <div class="mission-icon">
                    <i class="fas fa-bullseye"></i>
                </div>
                <h3 class="fw-bold mb-3" style="color: var(--book-navy);">Misi</h3>
                <ul class="text-muted" style="line-height: 1.8; padding-left: 20px;">
                    <li>Menyediakan koleksi buku berkualitas dari berbagai genre</li>
                    <li>Memberikan pengalaman berbelanja yang mudah dan menyenangkan</li>
                    <li>Mendukung program literasi nasional melalui berbagai inisiatif</li>
                    <li>Menjalin kemitraan dengan penerbit dan penulis lokal</li>
                </ul>
            </div>
        </div>
    </div>
    
    <!-- Stats Section -->
    <div class="stats-about">
        <div class="row text-center g-4">
            <div class="col-md-3 col-6">
                <div class="stat-number-about">100+</div>
                <p class="mb-0 opacity-75">Koleksi Buku</p>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-number-about">100+</div>
                <p class="mb-0 opacity-75">Penerbit Mitra</p>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-number-about">1,5k+</div>
                <p class="mb-0 opacity-75">Pelanggan Puas</p>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-number-about">24/7</div>
                <p class="mb-0 opacity-75">Layanan Pelanggan</p>
            </div>
        </div>
    </div>
    
    <!-- Values Section -->
    <div class="values-section">
        <div class="text-center mb-5">
            <span class="pill-tag d-inline-block mb-3">💎 Nilai Kami</span>
            <h2 class="fw-bold" style="color: var(--book-navy);">Prinsip Yang Kami Pegang</h2>
            <div class="mx-auto my-3" style="width: 80px; height: 4px; background: var(--book-gold); border-radius: 4px;"></div>
            <p class="text-muted col-lg-7 mx-auto">Nilai-nilai ini menjadi fondasi dalam setiap langkah kami melayani pelanggan.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-3 col-sm-6">
                <div class="value-item">
                    <div class="value-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h6 class="fw-bold mb-2">Terpercaya</h6>
                    <small class="text-muted">Buku original 100%</small>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="value-item">
                    <div class="value-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h6 class="fw-bold mb-2">Pelayanan Prima</h6>
                    <small class="text-muted">Customer first</small>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="value-item">
                    <div class="value-icon">
                        <i class="fas fa-leaf"></i>
                    </div>
                    <h6 class="fw-bold mb-2">Ramah Lingkungan</h6>
                    <small class="text-muted">Kemasan ramah lingkungan</small>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="value-item">
                    <div class="value-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h6 class="fw-bold mb-2">Inovasi</h6>
                    <small class="text-muted">Terus berkembang</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- PRESTASI SECTION - Pengganti Testimoni -->
<div class="testimoni-section">
    <div class="text-center mb-5">
        <span class="pill-tag d-inline-block mb-3">🏆 PRESTASI</span>
        <h2 class="fw-bold" style="color: var(--book-navy);">Penghargaan Yang Kami Raih</h2>
        <div class="mx-auto my-3" style="width: 80px; height: 4px; background: var(--book-gold); border-radius: 4px;"></div>
        <p class="text-muted col-lg-7 mx-auto">Dedikasi kami dalam literasi mendapat apresiasi dari berbagai pihak</p>
    </div>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="testimoni-card">
                <div class="testimoni-avatar">
                    <i class="fas fa-trophy"></i>
                </div>
                <h5 class="fw-bold mt-2" style="color: var(--book-gold-dark);">Best Online Bookstore 2024</h5>
                <p class="testimoni-text">Penghargaan dari Indonesian E-commerce Award sebagai toko buku online terbaik tahun 2024.</p>
                <div class="testimoni-name">Indonesian E-commerce Award</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="testimoni-card">
                <div class="testimoni-avatar">
                    <i class="fas fa-medal"></i>
                </div>
                <h5 class="fw-bold mt-2" style="color: var(--book-gold-dark);">Top Innovation 2024</h5>
                <p class="testimoni-text">Inovasi dalam pelayanan dan kemudahan berbelanja buku online mendapatkan apresiasi tinggi.</p>
                <div class="testimoni-name">Digital Innovation Summit</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="testimoni-card">
                <div class="testimoni-avatar">
                    <i class="fas fa-star"></i>
                </div>
                <h5 class="fw-bold mt-2" style="color: var(--book-gold-dark);">Best Customer Service</h5>
                <p class="testimoni-text">Penghargaan untuk layanan pelanggan terbaik dalam kategori e-commerce buku.</p>
                <div class="testimoni-name">Customer Service Award 2024</div>
            </div>
        </div>
    </div>
</div>
</div>

<!-- FOOTER -->
<?php include 'footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>