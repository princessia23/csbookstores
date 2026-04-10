<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    header('Location: buku.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $imageName = $book['image'] ?? 'default.jpg';
    
    // Upload gambar baru (TANPA RESIZE - TANPA GD LIBRARY)
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0 && $_FILES['image']['size'] > 0) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($ext, $allowed)) {
            // Hapus gambar lama
            if ($imageName != 'default.jpg' && file_exists('../uploads/' . $imageName)) {
                unlink('../uploads/' . $imageName);
            }
            
            // Buat folder jika belum ada
            if (!is_dir('../uploads')) {
                mkdir('../uploads', 0777, true);
            }
            
            // Nama file baru
            $imageName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['image']['name']);
            $target = '../uploads/' . $imageName;
            
            // Upload langsung (tanpa resize)
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                $imageName = $book['image'] ?? 'default.jpg';
                $error = "Gagal upload gambar!";
            }
        } else {
            $error = "Format gambar tidak didukung!";
        }
    }
    
    // Update database
    $stmt = $pdo->prepare("UPDATE books SET title=?, author=?, price=?, stock=?, category_id=?, image=? WHERE id=?");
    $stmt->execute([
        $_POST['title'],
        $_POST['author'],
        (int)$_POST['price'],
        (int)$_POST['stock'],
        (int)$_POST['category_id'],
        $imageName,
        $id
    ]);
    
    header('Location: buku.php');
    exit();
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$pageTitle = "Edit Buku";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - Chibi's Store Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f5f0f9; font-family: 'Segoe UI', sans-serif; }
        
        /* Sidebar */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #6B3FA0 0%, #4A1D6D 100%);
            color: white;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            display: flex;
            flex-direction: column;
            z-index: 100;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            transition: left 0.3s;
        }
        .sidebar-header { padding: 25px 20px; border-bottom: 1px solid rgba(212,175,55,0.3); }
        .logo { font-size: 22px; font-weight: bold; }
        .logo span { color: #D4AF37; }
        .logo-small { font-size: 11px; opacity: 0.7; margin-top: 5px; }
        .sidebar-menu { flex: 1; padding: 20px 15px; }
        .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            margin: 5px 0;
            border-radius: 10px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
        }
        .menu-item:hover { background: rgba(212,175,55,0.2); color: #D4AF37; transform: translateX(5px); }
        .menu-item.active { background: #D4AF37; color: #4A1D6D; }
        .menu-item .icon { font-size: 20px; width: 30px; text-align: center; }
        .menu-item .text { font-size: 14px; font-weight: 500; }
        .menu-divider { height: 1px; background: rgba(255,255,255,0.1); margin: 15px 0; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .user-info { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .user-avatar {
            width: 40px; height: 40px;
            background: #D4AF37;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #4A1D6D;
            font-size: 18px;
        }
        .user-details { flex: 1; }
        .user-details .name { font-size: 14px; font-weight: 600; }
        .user-details .role { font-size: 11px; opacity: 0.7; }
        .logout-btn {
            display: flex;
            align-items: center;
            gap: 5px;
            background: rgba(220,53,69,0.2);
            padding: 8px 12px;
            border-radius: 8px;
            color: #ff6b6b;
            text-decoration: none;
            font-size: 13px;
            transition: all 0.3s;
        }
        .logout-btn:hover { background: #dc3545; color: white; }
        
        /* Main Content */
        .main-content { margin-left: 280px; padding: 24px 32px; min-height: 100vh; }
        .top-bar {
            background: white;
            border-radius: 20px;
            padding: 15px 25px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .page-title h2 { color: #4A1D6D; font-size: 22px; font-weight: 700; }
        .page-title p { color: #9B6BC2; font-size: 13px; margin-top: 5px; }
        .menu-toggle { display: none; background: #D4AF37; color: #4A1D6D; border: none; padding: 10px 15px; border-radius: 10px; cursor: pointer; font-size: 20px; }
        
        /* Content Card */
        .content-card { background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px rgba(74,29,109,0.08); }
        .form-label { color: #4A1D6D; font-weight: 600; margin-bottom: 8px; }
        .form-control, .form-select {
            border: 1.5px solid #e2d8f0;
            border-radius: 12px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus { border-color: #D4AF37; box-shadow: 0 0 0 3px rgba(212,175,55,0.2); outline: none; }
        .btn-save {
            background: linear-gradient(135deg, #6B3FA0 0%, #4A1D6D 100%);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-save:hover { background: linear-gradient(135deg, #7B4FB0 0%, #5A2D7D 100%); transform: translateY(-2px); }
        .btn-secondary {
            background: #95a5a6;
            border: none;
            padding: 10px 25px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            color: white;
            display: inline-block;
        }
        .btn-secondary:hover { background: #7f8c8d; transform: translateY(-2px); color: white; }
        .current-image {
            border-radius: 16px;
            border: 3px solid #D4AF37;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .current-image:hover { transform: scale(1.02); }
        .alert-danger { background: #fee2e2; border-left: 4px solid #dc2626; color: #991b1b; border-radius: 12px; }
        small.text-muted { color: #9B6BC2 !important; font-size: 11px; }
        
        @media (max-width: 992px) {
            .sidebar { left: -280px; }
            .sidebar.show { left: 0; }
            .main-content { margin-left: 0; }
            .menu-toggle { display: block; }
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo">📚 <span>Chibi's Store</span></div>
        <div class="logo-small">Admin Panel</div>
    </div>
    <div class="sidebar-menu">
        <a href="index.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
            <span class="icon">🏠</span><span class="text">Dashboard</span>
        </a>
        <a href="kategori.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'kategori.php' ? 'active' : '' ?>">
            <span class="icon">📁</span><span class="text">Kategori</span>
        </a>
        <a href="buku.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'buku.php' ? 'active' : '' ?>">
            <span class="icon">📖</span><span class="text">Buku</span>
        </a>
        <a href="users.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>">
            <span class="icon">👥</span><span class="text">Users</span>
        </a>
        <a href="pesanan.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'pesanan.php' ? 'active' : '' ?>">
            <span class="icon">📦</span><span class="text">Pesanan</span>
        </a>
        <a href="contacts.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'contacts.php' ? 'active' : '' ?>">
            <span class="icon">💬</span><span class="text">Pesan Masuk</span>
        </a>
        <a href="payment_verification.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'payment_verification.php' ? 'active' : '' ?>">
            <span class="icon">💳</span><span class="text">Verifikasi Pembayaran</span>
        </a>
        <div class="menu-divider"></div>
    </div>
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">👤</div>
            <div class="user-details">
                <div class="name"><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></div>
                <div class="role">Administrator</div>
            </div>
            <a href="../auth/logout.php" class="logout-btn">
                <span>🚪</span><span>Logout</span>
            </a>
        </div>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="top-bar">
        <div class="page-title">
            <h2><i class="fas fa-pen me-2" style="color: #D4AF37;"></i> Edit Buku</h2>
            <p>Ubah informasi buku yang sudah ada</p>
        </div>
        <button class="menu-toggle" id="menuToggle">☰</button>
    </div>

    <div class="content-card">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger mb-4"><i class="fas fa-exclamation-triangle me-2"></i><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-book me-2" style="color: #D4AF37;"></i>Judul Buku</label>
                <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($book['title']) ?>" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-user-edit me-2" style="color: #D4AF37;"></i>Penulis</label>
                <input type="text" name="author" class="form-control" value="<?= htmlspecialchars($book['author']) ?>" required>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label"><i class="fas fa-tag me-2" style="color: #D4AF37;"></i>Harga (Rp)</label>
                    <input type="number" name="price" class="form-control" value="<?= $book['price'] ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label"><i class="fas fa-boxes me-2" style="color: #D4AF37;"></i>Stok</label>
                    <input type="number" name="stock" class="form-control" value="<?= $book['stock'] ?>" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-folder me-2" style="color: #D4AF37;"></i>Kategori</label>
                <select name="category_id" class="form-select" required>
                    <?php foreach($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $book['category_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-image me-2" style="color: #D4AF37;"></i>Gambar Saat Ini</label><br>
                <?php 
                $img = $book['image'] ?? 'default.jpg';
                $src = (file_exists('../uploads/' . $img) && $img != 'default.jpg') ? '../uploads/' . $img : 'https://placehold.co/120x160/6B3FA0/white?text=No+Image';
                ?>
                <img src="<?= $src ?>" class="current-image" style="width: 100px; height: 130px; object-fit: cover;">
            </div>
            
            <div class="mb-4">
                <label class="form-label"><i class="fas fa-upload me-2" style="color: #D4AF37;"></i>Ganti Gambar (Opsional)</label>
                <input type="file" name="image" class="form-control" accept="image/*">
                <small class="text-muted">Format: JPG, PNG, GIF, WEBP (Max 5MB)</small>
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" class="btn-save"><i class="fas fa-save me-2"></i> Simpan Perubahan</button>
                <a href="buku.php" class="btn-secondary"><i class="fas fa-times me-2"></i> Batal</a>
            </div>
        </form>
    </div>
</div>

<script>
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('show');
        });
    }
</script>

</body>
</html>