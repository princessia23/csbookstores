<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

$error = null;
$success = null;

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($_POST['action'] == 'add') {
        $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$_POST['name']]);
        $success = "Kategori berhasil ditambahkan!";
        header('Location: kategori.php?success=1');
        exit();
    } 
    elseif ($_POST['action'] == 'edit') {
        $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?")->execute([$_POST['name'], $_POST['id']]);
        $success = "Kategori berhasil diupdate!";
        header('Location: kategori.php?success=1');
        exit();
    } 
    elseif ($_POST['action'] == 'delete') {
        $categoryId = (int) $_POST['id'];
        
        // CEK APAKAH MASIH ADA BUKU DI KATEGORI INI
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_books FROM books WHERE category_id = ?");
        $stmt->execute([$categoryId]);
        $result = $stmt->fetch();
        
        if ($result['total_books'] > 0) {
            // Masih ada buku, tidak bisa hapus
            $error = "Kategori tidak dapat dihapus karena masih terdapat " . $result['total_books'] . " buku di dalamnya. Hapus atau pindahkan buku terlebih dahulu.";
            header('Location: kategori.php?error=1&msg=' . urlencode($error));
            exit();
        } else {
            // Tidak ada buku, aman untuk dihapus
            $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$categoryId]);
            $success = "Kategori berhasil dihapus!";
            header('Location: kategori.php?success=1');
            exit();
        }
    }
}

// Ambil data kategori beserta jumlah buku di dalamnya
$categories = $pdo->query("
    SELECT 
        c.*, 
        COUNT(b.id) as total_books 
    FROM categories c
    LEFT JOIN books b ON c.id = b.category_id
    GROUP BY c.id
    ORDER BY c.id DESC
")->fetchAll();

$admin_name = $_SESSION['username'] ?? 'Administrator';

// Set pesan dari redirect
if (isset($_GET['success'])) {
    $success = "Operasi berhasil dilakukan!";
}
if (isset($_GET['error']) && isset($_GET['msg'])) {
    $error = urldecode($_GET['msg']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - Chibi's Store Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #F5F0F9;
            overflow-x: hidden;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 280px;
            padding: 24px 32px;
            min-height: 100vh;
        }

        /* TOP BAR */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
        }

        .page-title h2 {
            font-size: 1.8rem;
            font-weight: 800;
            color: #6B3FA0;
            margin: 0;
        }

        .page-title p {
            color: #7A5A9E;
            margin: 6px 0 0;
            font-size: 0.85rem;
        }

        .menu-toggle {
            display: none;
            background: #D4AF37;
            color: #6B3FA0;
            border: none;
            padding: 10px 15px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 20px;
        }

        /* CONTENT CARD */
        .content-card {
            background: white;
            border-radius: 24px;
            padding: 24px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .btn-primary {
            background: linear-gradient(135deg, #6B3FA0 0%, #9B6BC2 100%);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            margin-bottom: 20px;
        }

        .btn-primary:hover {
            background: #D4AF37;
            color: #6B3FA0;
            transform: translateY(-2px);
        }

        .btn-success {
            background: #27ae60;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-success:hover {
            background: #219a52;
            transform: translateY(-2px);
        }

        .btn-warning {
            background: #f39c12;
            color: white;
            padding: 5px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-right: 5px;
            transition: all 0.3s;
        }

        .btn-warning:hover {
            background: #e67e22;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
            padding: 5px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .btn-danger:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .data-table th, .data-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .data-table th {
            background: #F5F0F9;
            color: #6B3FA0;
            font-weight: 600;
        }

        .data-table tr:hover {
            background: #f9f9f9;
        }

        .alert {
            padding: 12px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #D1FAE5;
            color: #065F46;
            border-left: 4px solid #10B981;
        }

        .alert-danger {
            background: #FEE2E2;
            color: #991B1B;
            border-left: 4px solid #EF4444;
        }

        .category-name {
            font-weight: 500;
            color: #3A1D5C;
        }

        .badge-book-count {
            background: #6B3FA0;
            color: white;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 8px;
        }

        .badge-warning {
            background: #f39c12;
            color: white;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 0.7rem;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
            }
            .menu-toggle {
                display: block;
            }
        }
    </style>
</head>
<body>

<?php include '<sidebar.php'; ?>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="top-bar">
        <div class="page-title">
            <h2><i class="fas fa-tags me-2" style="color: #D4AF37;"></i> Kelola Kategori</h2>
            <p>Tambah, edit, atau hapus kategori buku</p>
        </div>
        <button class="menu-toggle" id="menuToggle">☰</button>
    </div>

    <?php if($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="content-card">
        <button class="btn-primary" onclick="toggleForm()">
            <i class="fas fa-plus me-2"></i> Tambah Kategori
        </button>
        
        <div id="addForm" style="display: none; background: #F5F0F9; padding: 20px; border-radius: 16px; margin-bottom: 20px;">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="row g-3">
                    <div class="col-md-8">
                        <input type="text" name="name" class="form-control" placeholder="Nama Kategori" required style="border-radius: 12px; padding: 12px;">
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn-success"><i class="fas fa-save me-2"></i> Simpan</button>
                        <button type="button" onclick="toggleForm()" class="btn-secondary"><i class="fas fa-times me-2"></i> Batal</button>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th width="80">ID</th>
                        <th>Nama Kategori</th>
                        <th width="120">Jumlah Buku</th>
                        <th width="200">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($categories) > 0): ?>
                        <?php foreach($categories as $cat): ?>
                        <tr>
                            <td><span class="fw-bold"><?= $cat['id'] ?></span></td>
                            <td>
                                <span class="category-name"><?= htmlspecialchars($cat['name']) ?></span>
                                <?php if($cat['total_books'] > 0): ?>
                                    <span class="badge-book-count"><?= $cat['total_books'] ?> buku</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($cat['total_books'] > 0): ?>
                                    <span class="badge-warning">
                                        <i class="fas fa-book"></i> <?= $cat['total_books'] ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn-warning" onclick="editKategori(<?= $cat['id'] ?>, '<?= htmlspecialchars($cat['name']) ?>')">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <?php if($cat['total_books'] > 0): ?>
                                    <button class="btn-danger" disabled title="Tidak dapat dihapus karena masih ada <?= $cat['total_books'] ?> buku di kategori ini" onclick="showCannotDeleteAlert(<?= $cat['total_books'] ?>)">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                <?php else: ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin menghapus kategori <?= htmlspecialchars($cat['name']) ?>?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                        <button type="submit" class="btn-danger">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center py-5">
                                <i class="fas fa-folder-open fa-3x mb-3 text-muted"></i>
                                <p class="mb-0">Belum ada kategori. Silakan tambah kategori!</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('show');
        });
    }
    
    function toggleForm() {
        var form = document.getElementById('addForm');
        if (form.style.display === 'none' || form.style.display === '') {
            form.style.display = 'block';
        } else {
            form.style.display = 'none';
        }
    }
    
    function editKategori(id, name) {
        let newName = prompt('Edit nama kategori:', name);
        if(newName && newName !== name && newName.trim() !== '') {
            let form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            form.innerHTML = '<input type="hidden" name="action" value="edit">' +
                           '<input type="hidden" name="id" value="' + id + '">' +
                           '<input type="hidden" name="name" value="' + newName.trim() + '">';
            document.body.appendChild(form);
            form.submit();
        } else if(newName && newName.trim() === '') {
            alert('Nama kategori tidak boleh kosong!');
        }
    }
    
    function showCannotDeleteAlert(totalBooks) {
        alert('Kategori tidak dapat dihapus karena masih terdapat ' + totalBooks + ' buku di dalamnya.\n\nSilakan hapus atau pindahkan buku terlebih dahulu di menu "Kelola Buku".');
    }
    
    // Auto hide alert setelah 5 detik
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
</script>
</body>
</html>