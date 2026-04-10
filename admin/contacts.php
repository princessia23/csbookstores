<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

// Hapus pesan
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    $success = "Pesan berhasil dihapus!";
}

// Tandai sebagai sudah dibaca
if (isset($_GET['read'])) {
    $stmt = $pdo->prepare("UPDATE contacts SET is_read = 1 WHERE id = ?");
    $stmt->execute([$_GET['read']]);
}

// Kirim balasan
if (isset($_POST['send_reply'])) {
    $reply = $_POST['reply'];
    $contact_id = $_POST['contact_id'];
    $stmt = $pdo->prepare("UPDATE contacts SET reply = ?, reply_at = NOW(), replied = 1 WHERE id = ?");
    if ($stmt->execute([$reply, $contact_id])) {
        $success_reply = "Balasan berhasil dikirim! User bisa melihatnya di halaman kontak.";
    } else {
        $error_reply = "Gagal mengirim balasan.";
    }
}

$stmt = $pdo->query("SELECT * FROM contacts ORDER BY id DESC");
$contacts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesan Masuk - Admin Chibi's Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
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
        .main-content {
            margin-left: 280px;
            padding: 24px 32px;
            min-height: 100vh;
        }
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
        .content-card {
            background: white;
            border-radius: 24px;
            padding: 24px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        .table th, .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }
        .table th {
            background: #F5F0F9;
            color: #6B3FA0;
            font-weight: 600;
        }
        .badge-new {
            background: #e74c3c;
            color: white;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 10px;
            margin-left: 5px;
        }
        .reply-box {
            background: #F5F0F9;
            padding: 10px;
            border-radius: 10px;
            margin-top: 10px;
        }
        .reply-text {
            font-size: 12px;
            color: #27ae60;
            margin-bottom: 5px;
        }
        .btn-primary {
            background: #6B3FA0;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            border: none;
            cursor: pointer;
            display: inline-block;
        }
        .btn-danger {
            background: #e74c3c;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
        }
        .btn-warning {
            background: #D4AF37;
            color: #6B3FA0;
            padding: 5px 10px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 12px;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: #fff;
            margin: 50px auto;
            padding: 0;
            border-radius: 16px;
            width: 90%;
            max-width: 500px;
        }
        .modal-header {
            padding: 20px;
            background: #6B3FA0;
            color: white;
            border-radius: 16px 16px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .close-modal {
            background: none;
            border: none;
            color: white;
            font-size: 28px;
            cursor: pointer;
        }
        .modal-body {
            padding: 20px;
        }
        .modal-body textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            min-height: 150px;
            font-family: inherit;
        }
        .modal-footer {
            padding: 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .btn-secondary {
            background: #95a5a6;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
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
        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
            }
            .menu-toggle {
                display: block;
            }
        }
        @media (max-width: 768px) {
            .table {
                font-size: 12px;
            }
            .btn-warning, .btn-primary, .btn-danger {
                font-size: 10px;
                padding: 3px 6px;
            }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>  <!-- PERBAIKAN: cukup sidebar.php saja karena sudah di folder admin -->

<div class="main-content">
    <div class="top-bar">
        <div class="page-title">
            <h2><i class="fas fa-envelope me-2" style="color: #D4AF37;"></i> Pesan Masuk</h2>
            <p>Semua pesan yang dikirim customer melalui form kontak</p>
        </div>
        <button class="menu-toggle" id="menuToggle">☰</button>
    </div>

    <?php if(isset($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if(isset($success_reply)): ?>
        <div class="alert alert-success"><?= $success_reply ?></div>
    <?php endif; ?>
    <?php if(isset($error_reply)): ?>
        <div class="alert alert-danger"><?= $error_reply ?></div>
    <?php endif; ?>

    <div class="content-card">
        <?php if(count($contacts) == 0): ?>
            <p class="text-muted">📭 Belum ada pesan masuk</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pengirim</th>
                            <th>Email</th>
                            <th>Pesan</th>
                            <th>Balasan Admin</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($contacts as $msg): ?>
                        <tr>
                            <td>#<?= $msg['id'] ?></td>
                            <td>
                                <?= htmlspecialchars($msg['name']) ?>
                                <?php if($msg['is_read'] == 0): ?>
                                    <span class="badge-new">Baru</span>
                                <?php endif; ?>
                             </td>
                            <td><?= htmlspecialchars($msg['email']) ?></td>
                            <td>
                                <strong>Pesan:</strong><br>
                                <?= nl2br(htmlspecialchars($msg['message'])) ?>
                             </td>
                            <td>
                                <?php if(!empty($msg['reply'])): ?>
                                    <div class="reply-box">
                                        <div class="reply-text"><i class="fas fa-reply"></i> Balasan:</div>
                                        <?= nl2br(htmlspecialchars($msg['reply'])) ?><br>
                                        <small><?= date('d/m/Y H:i', strtotime($msg['reply_at'])) ?></small>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">Belum dibalas</span>
                                <?php endif; ?>
                              </td>
                            <td><?= date('d/m/Y H:i', strtotime($msg['created_at'])) ?></td>
                            <td>
                                <button class="btn-warning" onclick="openReplyModal(<?= $msg['id'] ?>, '<?= addslashes(htmlspecialchars($msg['name'])) ?>')">
                                    <i class="fas fa-reply"></i> Balas
                                </button>
                                <a href="?read=<?= $msg['id'] ?>" class="btn-primary"><i class="fas fa-check"></i> Baca</a>
                                <a href="?delete=<?= $msg['id'] ?>" class="btn-danger" onclick="return confirm('Yakin ingin menghapus pesan ini?')"><i class="fas fa-trash"></i> Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Balas -->
<div id="replyModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h5><i class="fas fa-reply"></i> Balas Pesan</h5>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <p>Balasan untuk: <strong id="replyName"></strong></p>
                <input type="hidden" name="contact_id" id="contactId">
                <textarea name="reply" id="replyText" placeholder="Tulis balasan Anda di sini..." required></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
                <button type="submit" name="send_reply" class="btn-warning"><i class="fas fa-paper-plane"></i> Kirim Balasan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openReplyModal(id, name) {
        document.getElementById('contactId').value = id;
        document.getElementById('replyName').innerHTML = name;
        document.getElementById('replyModal').style.display = 'block';
    }
    
    function closeModal() {
        document.getElementById('replyModal').style.display = 'none';
    }
    
    window.onclick = function(event) {
        if (event.target == document.getElementById('replyModal')) {
            closeModal();
        }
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