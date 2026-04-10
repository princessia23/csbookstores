<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

function resolveBookImagePath(?string $imageName): string {
    if (empty($imageName) || $imageName === 'default.jpg') {
        return 'https://placehold.co/600x800/F1F4FA/0A1A3A?text=No+Image';
    }

    $newPath = __DIR__ . '/../uploads/' . $imageName;
    if (file_exists($newPath)) {
        return '../uploads/' . $imageName;
    }

    $legacyPath = __DIR__ . '/../assets/uploads/' . $imageName;
    if (file_exists($legacyPath)) {
        return '../assets/uploads/' . $imageName;
    }

    return 'https://placehold.co/600x800/F1F4FA/0A1A3A?text=No+Image';
}

// Ambil semua kategori dari database
$stmt_cat = $pdo->prepare("SELECT id, name FROM categories ORDER BY name");
$stmt_cat->execute();
$all_categories = $stmt_cat->fetchAll();

// Filter berdasarkan kategori (pakai ID biar aman)
$category_id_filter = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$keyword = isset($_GET['search']) ? $_GET['search'] : '';

$sql = "SELECT b.*, c.name as category_name, c.id as category_id 
        FROM books b 
        LEFT JOIN categories c ON b.category_id = c.id 
        WHERE 1=1";
$params = [];

if ($category_id_filter > 0) {
    $sql .= " AND b.category_id = ?";
    $params[] = $category_id_filter;
}
if ($keyword) {
    $sql .= " AND (b.title LIKE ? OR b.author LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}
$sql .= " ORDER BY b.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$username = $_SESSION['username'] ?? 'Member';

// Hitung total item di keranjang
$cart_count = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM carts WHERE user_id = ?");
$cart_count->execute([$_SESSION['user_id']]);
$total_cart_items = $cart_count->fetchColumn();

// Nama kategori yang dipilih untuk ditampilkan
$selected_category_name = '';
if ($category_id_filter > 0) {
    foreach ($all_categories as $cat) {
        if ($cat['id'] == $category_id_filter) {
            $selected_category_name = $cat['name'];
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chibi's Store | Temukan Buku Favoritmu</title>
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
        .nav-link:hover {
            color: var(--book-gold) !important;
        }
        
        /* Welcome Section */
        .welcome-section {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            border-radius: 28px;
            padding: 40px;
            margin: 30px 0;
            color: white;
            position: relative;
            overflow: hidden;
        }
        .welcome-section::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: url('https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?q=80&w=2070&auto=format&fit=crop') center/cover no-repeat;
            opacity: 0.15;
            z-index: 0;
        }
        .welcome-section > * {
            position: relative;
            z-index: 1;
        }
        .badge-premium {
            background: rgba(212, 175, 55, 0.2);
            backdrop-filter: blur(4px);
            padding: 8px 20px;
            border-radius: 60px;
            font-weight: 600;
            letter-spacing: 2px;
            font-size: 0.8rem;
            border-left: 2px solid var(--book-gold);
            display: inline-block;
            margin-bottom: 16px;
        }
        
        /* FILTER KATEGORI - dari DATABASE */
        .filter-section {
            background: white;
            border-radius: 20px;
            padding: 16px 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        }
        .category-list {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
        }
        .filter-category {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 20px;
            background: #f8f9fc;
            border: 1.5px solid #e9ecef;
            border-radius: 50px;
            text-decoration: none;
            color: #4a5568;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.25s ease;
        }
        .filter-category i {
            font-size: 0.85rem;
            color: #a0aec0;
        }
        .filter-category:hover {
            background: var(--book-gold);
            border-color: var(--book-gold);
            color: var(--book-navy);
            transform: translateY(-2px);
        }
        .filter-category.active {
            background: linear-gradient(135deg, var(--book-gold) 0%, var(--book-gold-dark) 100%);
            border-color: var(--book-gold);
            color: var(--book-navy);
        }
        .filter-reset {
            background: #fee2e2;
            border-color: #fecaca;
            color: #dc2626;
        }
        .filter-reset:hover {
            background: #dc2626;
            border-color: #dc2626;
            color: white;
        }
        
        /* Search Box */
        .search-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        }
        .search-input-group {
            display: flex;
            gap: 10px;
            max-width: 500px;
            margin: 0 auto;
        }
        .search-input-group input {
            flex: 1;
            padding: 12px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 50px;
            font-size: 14px;
            transition: all 0.3s;
        }
        .search-input-group input:focus {
            outline: none;
            border-color: var(--book-gold);
        }
        .search-input-group button {
            padding: 12px 30px;
            background: var(--book-gold);
            color: var(--book-navy);
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        .search-input-group button:hover {
            background: var(--book-gold-dark);
            transform: translateY(-2px);
        }
        
        /* Books Grid - UKURAN KECIL */
        .section-title {
            margin-bottom: 25px;
            text-align: center;
        }
        .section-title .d-flex {
            justify-content: center !important;
        }
        .section-title h4 {
            color: var(--book-navy);
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: white;
            padding: 10px 24px;
            border-radius: 50px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            margin: 0;
            font-size: 1.1rem;
        }
        .pill-tag {
            background: #FEF5E6;
            color: var(--book-gold-dark);
            font-size: 0.7rem;
            padding: 4px 12px;
            border-radius: 40px;
            font-weight: 700;
            display: inline-block;
        }
        
        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 50px;
        }
        
        .book-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .book-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.12);
        }
        
        .book-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: linear-gradient(135deg, var(--book-purple-light) 0%, var(--book-navy) 100%);
        }
        
        .book-info {
            padding: 14px;
        }
        
        .book-title {
            font-size: 15px;
            font-weight: 700;
            color: var(--book-navy);
            margin-bottom: 5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .book-author {
            font-size: 11px;
            color: var(--book-text-muted);
            margin-bottom: 8px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .book-category {
            font-size: 9px;
            color: var(--book-gold-dark);
            background: rgba(212, 175, 55, 0.1);
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            margin-bottom: 10px;
        }
        
        .book-price {
            font-size: 16px;
            font-weight: bold;
            color: var(--book-gold-dark);
            margin: 8px 0;
        }
        
        .book-stock {
            font-size: 10px;
            color: #27ae60;
            margin-bottom: 10px;
        }
        
        .btn-detail {
            background: #3498db;
            color: white;
            border: none;
            padding: 8px;
            width: 100%;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 12px;
            margin-bottom: 6px;
            transition: all 0.3s;
        }
        
        .btn-detail:hover {
            background: #2980b9;
        }
        
        .btn-cart {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            color: white;
            border: none;
            padding: 8px;
            width: 100%;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 12px;
            transition: all 0.3s;
        }
        
        .btn-cart:hover {
            background: var(--book-gold);
            color: var(--book-navy);
            transform: translateY(-2px);
        }
        
        .btn-cart:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        
        /* Info Cards */
        .info-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s;
            height: 100%;
            border: 1px solid #e0e0e0;
        }
        
        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .info-card i {
            font-size: 2.5rem;
            color: var(--book-gold);
            margin-bottom: 15px;
        }
        
        .info-card h6 {
            color: var(--book-navy);
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .info-card small {
            color: var(--book-text-muted);
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background: white;
            border-radius: 28px;
            max-width: 950px;
            width: 90%;
            max-height: 85%;
            overflow-y: auto;
            display: flex;
            flex-direction: row;
            padding: 30px;
            gap: 30px;
            position: relative;
        }
        
        .close-modal {
            position: absolute;
            top: 20px;
            right: 25px;
            font-size: 30px;
            cursor: pointer;
            color: #888;
            transition: all 0.3s;
        }
        
        .close-modal:hover {
            color: var(--book-gold);
        }
        
        .modal-image {
            flex: 1;
            text-align: center;
        }
        
        .modal-image img {
            width: 100%;
            max-width: 280px;
            border-radius: 20px;
            object-fit: cover;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }
        
        .modal-info {
            flex: 2;
        }
        
        .modal-info h2 {
            color: var(--book-navy);
            margin-bottom: 10px;
            font-weight: 700;
        }
        
        .modal-author {
            color: var(--book-text-muted);
            margin-bottom: 15px;
        }
        
        .modal-category {
            background: var(--book-gold);
            color: var(--book-navy);
            display: inline-block;
            padding: 5px 18px;
            border-radius: 30px;
            font-size: 12px;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .modal-price {
            font-size: 28px;
            font-weight: bold;
            color: var(--book-gold-dark);
            margin: 15px 0;
        }
        
        .modal-stock {
            color: #27ae60;
            margin-bottom: 15px;
        }
        
        .modal-synopsis {
            color: #555;
            line-height: 1.7;
            margin-bottom: 25px;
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
        
        @media (max-width: 768px) {
            .welcome-section {
                padding: 25px;
            }
            .search-input-group {
                flex-direction: column;
            }
            .modal-content {
                flex-direction: column;
            }
            .filter-category {
                padding: 6px 16px;
                font-size: 0.75rem;
            }
            .section-title h4 {
                font-size: 0.9rem;
                padding: 6px 16px;
            }
            .books-grid {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
                gap: 12px;
            }
            .book-image {
                height: 160px;
            }
            .book-title {
                font-size: 13px;
            }
            .book-price {
                font-size: 14px;
            }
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
                    <a class="nav-link" href="index.php"><i class="fas fa-home me-1"></i>Beranda</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="about.php"><i class="fas fa-book me-1"></i>Tentang</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="contact.php"><i class="fas fa-clock me-1"></i>Kontak</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="cart.php"><i class="fas fa-shopping-cart me-1"></i> Keranjang <span class="badge rounded-pill text-bg-warning text-dark ms-1" id="navCartCount"><?= (int) $total_cart_items ?></span></a>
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

<!-- MAIN CONTENT -->
<div class="container">
    
    <!-- Welcome Section -->
    <div class="welcome-section">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <div class="badge-premium">WELCOME TO CHIBI STORE</div>
                <h2 class="mb-2">Hello, <span style="color: var(--book-gold);"><?= htmlspecialchars($username) ?></span>!</h2>
                <p class="mb-0 opacity-75">Temukan berbagai koleksi buku terbaik dari penulis ternama<br>Nikmati pengalaman berbelanja buku yang menyenangkan.</p>
            </div>
            <div class="text-end">
                <div class="bg-white bg-opacity-10 rounded-3 p-3">
                    <i class="fas fa-shopping-cart fa-2x mb-2 d-block"></i>
                    <small class="fw-bold">
                        <span id="welcomeCartCount"><?= (int) $total_cart_items ?></span> item di keranjang
                    </small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- STATS SECTION - Dari gambar -->
    <div class="row g-3 mb-4">
        <div class="col-4">
            <div class="bg-white rounded-4 p-3 text-center shadow-sm">
                <h3 class="mb-0" style="color: var(--book-navy);">100+</h3>
                <small class="text-muted">Koleksi Buku</small>
            </div>
        </div>
        <div class="col-4">
            <div class="bg-white rounded-4 p-3 text-center shadow-sm">
                <h3 class="mb-0" style="color: var(--book-navy);">1.5k</h3>
                <small class="text-muted">Pembaca</small>
            </div>
        </div>
        <div class="col-4">
            <div class="bg-white rounded-4 p-3 text-center shadow-sm">
                <h3 class="mb-0" style="color: var(--book-navy);">100+</h3>
                <small class="text-muted">Authors</small>
            </div>
        </div>
    </div>
    
    <!-- FILTER KATEGORI - LANGSUNG DARI DATABASE (DITENGAHKAN) -->
    <div class="filter-section">
        <div class="category-list">
            <a href="index.php" class="filter-category <?= $category_id_filter == 0 ? 'active' : '' ?>">
                <i class="fas fa-th-large"></i>
                <span>Semua</span>
            </a>
            <?php foreach ($all_categories as $cat): ?>
            <a href="?category_id=<?= $cat['id'] ?><?= $keyword ? '&search='.urlencode($keyword) : '' ?>" 
               class="filter-category <?= $category_id_filter == $cat['id'] ? 'active' : '' ?>">
                <i class="fas fa-tag"></i>
                <span><?= htmlspecialchars($cat['name']) ?></span>
            </a>
            <?php endforeach; ?>
            
            <?php if($category_id_filter > 0 || $keyword): ?>
                <a href="index.php" class="filter-category filter-reset">
                    <i class="fas fa-times-circle"></i>
                    <span>Reset</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Search Box -->
    <div class="search-card">
        <form method="GET">
            <?php if ($category_id_filter > 0): ?>
                <input type="hidden" name="category_id" value="<?= $category_id_filter ?>">
            <?php endif; ?>
            <div class="search-input-group">
                <input type="text" name="search" placeholder="Cari buku atau penulis..." value="<?= htmlspecialchars($keyword) ?>">
                <button type="submit">
                    <i class="fas fa-search me-2"></i> Cari
                </button>
            </div>
        </form>
    </div>
    
    <div class="books-grid">
        <?php if (count($books) == 0): ?>
            <div style="text-align: center; grid-column: 1/-1; padding: 60px; background: white; border-radius: 20px;">
                <i class="fas fa-book-open fa-4x mb-3" style="color: #ccc;"></i>
                <p class="mb-2">😞 Buku tidak ditemukan.</p>
                <a href="index.php" style="color: var(--book-gold); text-decoration: none;">Lihat semua buku</a>
            </div>
        <?php endif; ?>
        
        <?php foreach ($books as $book): ?>
        <?php $bookImagePath = resolveBookImagePath($book['image'] ?? null); ?>
        <div class="book-card" onclick='showDetail(<?= $book['id'] ?>, <?= json_encode($book['title']) ?>, <?= json_encode($book['author']) ?>, <?= json_encode($book['category_name'] ?? 'Tanpa Kategori') ?>, <?= $book['price'] ?>, <?= $book['stock'] ?>, <?= json_encode($book['synopsis'] ?? 'Tidak ada sinopsis untuk buku ini.') ?>, <?= json_encode($bookImagePath) ?>)'>
            <img src="<?= htmlspecialchars($bookImagePath) ?>" 
                 class="book-image" 
                 alt="<?= htmlspecialchars($book['title']) ?>"
                 onerror="this.src='https://placehold.co/600x800/F1F4FA/0A1A3A?text=No+Image'">
            <div class="book-info">
                <div class="book-title"><?= htmlspecialchars($book['title']) ?></div>
                <div class="book-author"><i class="fas fa-user-edit me-1"></i> <?= htmlspecialchars($book['author']) ?></div>
                <div class="book-category"><i class="fas fa-tag me-1"></i> <?= htmlspecialchars($book['category_name'] ?? 'Tanpa Kategori') ?></div>
                <div class="book-price">Rp <?= number_format($book['price'], 0, ',', '.') ?></div>
                <div class="book-stock">
                    <i class="fas fa-boxes me-1"></i> Stok: <?= $book['stock'] ?>
                </div>
                <button class="btn-detail" onclick="event.stopPropagation(); showDetail(<?= $book['id'] ?>, <?= json_encode($book['title']) ?>, <?= json_encode($book['author']) ?>, <?= json_encode($book['category_name'] ?? 'Tanpa Kategori') ?>, <?= $book['price'] ?>, <?= $book['stock'] ?>, <?= json_encode($book['synopsis'] ?? 'Tidak ada sinopsis untuk buku ini.') ?>, <?= json_encode($bookImagePath) ?>)">
                    <i class="fas fa-eye me-2"></i> Lihat Detail
                </button>
                <button class="btn-cart" onclick="event.stopPropagation(); addToCart(<?= $book['id'] ?>, this)">
                    <i class="fas fa-cart-plus me-2"></i> Tambah ke Keranjang
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Info Cards -->
    <div class="row g-4 mt-2 mb-5">
        <div class="col-md-4">
            <div class="info-card">
                <i class="fas fa-truck-fast"></i>
                <h6>Gratis Ongkir</h6>
                <small>Minimal belanja Rp 100.000</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="info-card">
                <i class="fas fa-shield-alt"></i>
                <h6>Garansi 100%</h6>
                <small>Buku original & berkualitas</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="info-card">
                <i class="fas fa-undo-alt"></i>
                <h6>Retur 7 Hari</h6>
                <small>Jika produk rusak/cacat</small>
            </div>
        </div>
    </div>
</div>

<!-- MODAL DETAIL BUKU -->
<div id="bookModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        <div class="modal-image">
            <img id="modalImage" src="" alt="">
        </div>
        <div class="modal-info">
            <h2 id="modalTitle"></h2>
            <div class="modal-author" id="modalAuthor"></div>
            <div class="modal-category" id="modalCategory"></div>
            <div class="modal-price" id="modalPrice"></div>
            <div class="modal-stock" id="modalStock"></div>
            <div class="modal-synopsis" id="modalSynopsis"></div>
            <div class="modal-buttons">
                <button class="btn-cart" id="modalAddToCartBtn" style="width: auto; padding: 12px 30px;">
                    <i class="fas fa-cart-plus me-2"></i> Tambah ke Keranjang
                </button>
            </div>
        </div>
    </div>
</div>

<!-- FOOTER -->
<?php include 'footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let currentBookId = null;
    
    function showDetail(id, title, author, category, price, stock, synopsis, image) {
        currentBookId = id;
        document.getElementById('modalTitle').innerText = title;
        document.getElementById('modalAuthor').innerHTML = '<i class="fas fa-user-edit me-2"></i>' + author;
        document.getElementById('modalCategory').innerHTML = '<i class="fas fa-tag me-1"></i> ' + category;
        document.getElementById('modalPrice').innerHTML = '💰 Rp ' + new Intl.NumberFormat('id-ID').format(price);
        document.getElementById('modalStock').innerHTML = '<i class="fas fa-boxes me-2"></i>Stok: ' + stock;
        document.getElementById('modalSynopsis').innerHTML = synopsis;
        document.getElementById('modalImage').src = image;
        document.getElementById('modalImage').onerror = function() { 
            this.src = 'https://placehold.co/600x800/F1F4FA/0A1A3A?text=No+Image'; 
        };
        
        const modalAddBtn = document.getElementById('modalAddToCartBtn');
        modalAddBtn.onclick = function() {
            addToCart(currentBookId, modalAddBtn);
        };
        
        document.getElementById('bookModal').style.display = 'flex';
    }
    
    function closeModal() {
        document.getElementById('bookModal').style.display = 'none';
    }
    
    window.onclick = function(event) {
        const modal = document.getElementById('bookModal');
        if (event.target == modal) {
            closeModal();
        }
    }
    
    function showToast(message, type = 'success') {
        const old = document.getElementById('cartToast');
        if (old) old.remove();

        const toast = document.createElement('div');
        toast.id = 'cartToast';
        toast.style.cssText = 'position:fixed;top:90px;right:20px;z-index:9999;padding:12px 16px;border-radius:10px;font-weight:600;box-shadow:0 8px 24px rgba(0,0,0,.18);';
        toast.style.background = type === 'success' ? '#16a34a' : '#dc2626';
        toast.style.color = '#fff';
        toast.textContent = message;
        document.body.appendChild(toast);

        setTimeout(() => {
            toast.remove();
        }, 2200);
    }

    function updateCartCounters(count) {
        const navCount = document.getElementById('navCartCount');
        const welcomeCount = document.getElementById('welcomeCartCount');
        if (navCount) navCount.textContent = count;
        if (welcomeCount) welcomeCount.textContent = count;
    }

    function addToCart(bookId, triggerBtn = null) {
        if (triggerBtn && triggerBtn.dataset.loading === '1') return;

        let originalHtml = '';
        if (triggerBtn) {
            originalHtml = triggerBtn.innerHTML;
            triggerBtn.dataset.loading = '1';
            triggerBtn.disabled = true;
            triggerBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Menambahkan...';
        }

        fetch('../api/add_to_cart.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ book_id: bookId })
        })
        .then(async res => {
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || 'Request gagal');
            return data;
        })
        .then(data => {
            if (data.success) {
                const current = parseInt((document.getElementById('navCartCount') || {textContent: '0'}).textContent, 10) || 0;
                const nextCount = typeof data.cart_count !== 'undefined' ? parseInt(data.cart_count, 10) : current + 1;
                updateCartCounters(nextCount);
                showToast('Buku ditambahkan ke keranjang');
                if (triggerBtn) {
                    triggerBtn.innerHTML = '<i class="fas fa-check me-2"></i> Ditambahkan';
                    setTimeout(() => {
                        triggerBtn.innerHTML = originalHtml;
                    }, 900);
                }
                closeModal();
            } else {
                showToast(data.message || 'Gagal menambah keranjang', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast(error.message || 'Terjadi kesalahan, silakan coba lagi', 'error');
        })
        .finally(() => {
            if (triggerBtn) {
                triggerBtn.disabled = false;
                triggerBtn.dataset.loading = '0';
                if (triggerBtn.innerHTML.includes('Menambahkan...')) {
                    triggerBtn.innerHTML = originalHtml;
                }
            }
        });
    }
</script>
</body>
</html>