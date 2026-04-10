<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

function getBookImagePath(?string $imageName): string {
    if (empty($imageName) || $imageName === 'default.jpg') {
        return 'https://placehold.co/80x120/F5F7FB/0A1A3A?text=No+Image';
    }
    $filePath = __DIR__ . '/../uploads/' . $imageName;
    if (file_exists($filePath)) {
        return '../uploads/' . $imageName;
    }
    return 'https://placehold.co/80x120/F5F7FB/0A1A3A?text=No+Image';
}

$success = null;
$error = null;
$warning = null;

// UPDATE STOK (LANGSUNG SET)
if (isset($_POST['update_stock'])) {
    $stmt = $pdo->prepare("UPDATE books SET stock = ? WHERE id = ?");
    $stmt->execute([(int)$_POST['stock'], (int)$_POST['book_id']]);
    $success = "Stok diperbarui!";
}

// TAMBAH STOK SAJA (HANYA +)
if (isset($_POST['add_stock'])) {
    $stmt = $pdo->prepare("UPDATE books SET stock = stock + ? WHERE id = ?");
    $stmt->execute([(int)$_POST['add_qty'], (int)$_POST['book_id']]);
    $success = "Stok ditambah!";
}

// TAMBAH BUKU
if (isset($_POST['add_book'])) {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $price = (int)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $synopsis = trim($_POST['synopsis'] ?? '');
    $imageName = 'default.jpg';

    if ($title && $author && $price > 0 && $stock >= 0 && $categoryId > 0) {
        // Upload gambar
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0 && $_FILES['image']['size'] > 0) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp']) && $_FILES['image']['size'] <= 5*1024*1024) {
                $uploadDir = __DIR__ . '/../uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                $imageName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['image']['name']);
                move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName);
            } else {
                $warning = "Format/ukuran gambar salah. Pakai default.";
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO books (title, author, price, stock, category_id, image, synopsis) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$title, $author, $price, $stock, $categoryId, $imageName, $synopsis]);
        header('Location: buku.php?success=1');
        exit();
    } else {
        $error = "Data tidak lengkap!";
    }
}

// HAPUS BUKU (HANYA BISA HAPUS JIKA STOK = 0)
if (isset($_GET['delete'])) {
    $bookId = (int)$_GET['delete'];
    
    // Cek stok buku dulu
    $stmt = $pdo->prepare("SELECT title, stock, image FROM books WHERE id = ?");
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();
    
    if ($book) {
        if ($book['stock'] > 0) {
            // Stok masih ada, TIDAK BISA HAPUS
            $error = "Buku '" . htmlspecialchars($book['title']) . "' tidak dapat dihapus karena masih memiliki stok " . $book['stock'] . " buah!";
            header('Location: buku.php?error=1&msg=' . urlencode($error));
            exit();
        } else {
            // Stok habis, BISA HAPUS
            if ($book['image'] && $book['image'] != 'default.jpg') {
                @unlink(__DIR__ . '/../uploads/' . $book['image']);
            }
            $pdo->prepare("DELETE FROM books WHERE id = ?")->execute([$bookId]);
            header('Location: buku.php?deleted=1');
            exit();
        }
    } else {
        $error = "Buku tidak ditemukan!";
        header('Location: buku.php?error=1&msg=' . urlencode($error));
        exit();
    }
}

$books = $pdo->query("SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id ORDER BY b.id DESC")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if (isset($_GET['success'])) $success = 'Buku berhasil ditambahkan!';
if (isset($_GET['deleted'])) $success = 'Buku berhasil dihapus!';
if (isset($_GET['error']) && isset($_GET['msg'])) {
    $error = urldecode($_GET['msg']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Buku</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f5f7fb; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 280px; padding: 24px 32px; }
        .content-card { background: white; border-radius: 20px; padding: 24px; }
        .add-form { display: none; background: #f8f9fa; border-radius: 14px; padding: 18px; margin-top: 15px; }
        .book-thumb { width: 56px; height: 80px; object-fit: cover; border-radius: 8px; }
        .stock-input { width: 80px; padding: 4px 8px; border-radius: 6px; border: 1px solid #ddd; }
        .btn-sm-custom { padding: 4px 10px; font-size: 12px; }
        .stock-action-form { display: inline-flex; gap: 5px; align-items: center; }
        .menu-toggle { display: none; background: #D4AF37; border: none; padding: 10px 15px; border-radius: 10px; }
        .btn-hapus-disabled {
            background: #95a5a6 !important;
            cursor: not-allowed !important;
            opacity: 0.6;
        }
        .btn-hapus-disabled:hover {
            background: #95a5a6 !important;
            transform: none !important;
        }
        @media (max-width: 992px) { .main-content { margin-left: 0; } .menu-toggle { display: block; } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h2><i class="fas fa-book me-2" style="color: #D4AF37;"></i> Kelola Buku</h2></div>
        <button class="menu-toggle" id="menuToggle">☰</button>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    <?php if ($warning): ?><div class="alert alert-warning"><?= $warning ?></div><?php endif; ?>

    <div class="content-card">
        <button class="btn btn-warning fw-bold" onclick="toggleForm()"><i class="fas fa-plus me-2"></i>Tambah Buku</button>

        <div id="addForm" class="add-form">
            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="fw-bold">Judul</label><input type="text" name="title" class="form-control" required></div>
                    <div class="col-md-6 mb-3"><label class="fw-bold">Penulis</label><input type="text" name="author" class="form-control" required></div>
                    <div class="col-md-4 mb-3"><label class="fw-bold">Harga</label><input type="number" name="price" class="form-control" required></div>
                    <div class="col-md-4 mb-3"><label class="fw-bold">Stok</label><input type="number" name="stock" class="form-control" required></div>
                    <div class="col-md-4 mb-3"><label class="fw-bold">Kategori</label>
                        <select name="category_id" class="form-control" required>
                            <option value="">Pilih</option>
                            <?php foreach($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= $cat['name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 mb-3"><label class="fw-bold">Sinopsis</label><textarea name="synopsis" rows="3" class="form-control"></textarea></div>
                    <div class="col-12 mb-3"><label class="fw-bold">Gambar</label><input type="file" name="image" class="form-control" accept="image/*"></div>
                </div>
                <button type="submit" name="add_book" class="btn btn-success">Simpan</button>
                <button type="button" class="btn btn-secondary" onclick="toggleForm()">Batal</button>
            </form>
        </div>

        <div class="table-responsive mt-4">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Cover</th>
                        <th>Judul</th>
                        <th>Penulis</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($books as $book): ?>
                    <tr>
                        <td>
                            <img src="<?= getBookImagePath($book['image'] ?? null) ?>" class="book-thumb" onerror="this.src='https://placehold.co/80x120'">
                        </td>
                        <td class="fw-semibold"><?= htmlspecialchars($book['title']) ?></td>
                        <td><?= htmlspecialchars($book['author']) ?></td>
                        <td><?= htmlspecialchars($book['category_name'] ?? '-') ?></td>
                        <td>Rp <?= number_format($book['price'], 0, ',', '.') ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge <?= $book['stock'] > 0 ? 'bg-success' : 'bg-danger' ?> px-3 py-2">
                                    <i class="fas fa-boxes me-1"></i> <?= $book['stock'] ?> tersisa
                                </span>
                                
                                <!-- HANYA TOMBOL TAMBAH STOK (+) -->
                                <form method="POST" class="stock-action-form">
                                    <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                                    <input type="number" name="add_qty" class="stock-input" placeholder="+" min="1" value="1" required>
                                    <button type="submit" name="add_stock" class="btn btn-sm btn-success btn-sm-custom" title="Tambah Stok">
                                        <i class="fas fa-plus"></i> Tambah
                                    </button>
                                </form>
                            </div>
                        </td>
                        <td>
                            <a href="buku_edit.php?id=<?= $book['id'] ?>" class="btn btn-sm btn-warning mb-1">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <?php if ($book['stock'] == 0): ?>
                                <!-- Stok habis, BISA hapus -->
                                <a href="?delete=<?= $book['id'] ?>" class="btn btn-sm btn-danger mb-1" onclick="return confirm('Yakin hapus buku ini?')">
                                    <i class="fas fa-trash"></i> Hapus
                                </a>
                            <?php else: ?>
                                <!-- Stok masih ada, TIDAK BISA hapus -->
                                <button class="btn btn-sm btn-danger mb-1 btn-hapus-disabled" disabled 
                                    title="Tidak bisa dihapus karena masih memiliki stok <?= $book['stock'] ?> buah">
                                    <i class="fas fa-trash"></i> Hapus
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function toggleForm() { 
        let f = document.getElementById('addForm'); 
        f.style.display = f.style.display === 'block' ? 'none' : 'block'; 
    }
    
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