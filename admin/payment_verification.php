<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

// Update status pembayaran
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $payment_status = $_POST['payment_status'];
    $notes = $_POST['notes'] ?? '';
    
    $stmt = $pdo->prepare("UPDATE orders SET payment_status = ?, admin_notes = ? WHERE id = ?");
    if ($stmt->execute([$payment_status, $notes, $order_id])) {
        $success = "Status pembayaran berhasil diupdate!";
    } else {
        $error = "Gagal mengupdate status.";
    }
}

// Ambil semua pesanan yang sudah upload bukti atau statusnya pending
$stmt = $pdo->prepare("
    SELECT o.*, u.username 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    WHERE o.payment_proof IS NOT NULL OR o.payment_status != 'paid'
    ORDER BY o.created_at DESC
");
$stmt->execute();
$orders = $stmt->fetchAll();

$pageTitle = "Verifikasi Pembayaran";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Pembayaran - Admin Chibi's Store</title>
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
        .order-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #eee;
            transition: all 0.3s;
        }
        .order-card:hover {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }
        .proof-image {
            max-width: 150px;
            border-radius: 10px;
            cursor: pointer;
            border: 1px solid #ddd;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 700;
        }
        .status-pending {
            background: #FEF3C7;
            color: #92400E;
        }
        .status-pending_verification {
            background: #DBEAFE;
            color: #1E40AF;
        }
        .status-paid {
            background: #D1FAE5;
            color: #065F46;
        }
        .status-cancelled {
            background: #FEE2E2;
            color: #991B1B;
        }
        .btn-verify {
            background: #D4AF37;
            color: #6B3FA0;
            padding: 6px 15px;
            border-radius: 30px;
            border: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-verify:hover {
            background: #6B3FA0;
            color: white;
        }
        .modal-img {
            max-width: 100%;
            border-radius: 16px;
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

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="top-bar">
        <div class="page-title">
            <h2><i class="fas fa-credit-card me-2" style="color: #D4AF37;"></i> Verifikasi Pembayaran</h2>
            <p>Lihat dan verifikasi bukti pembayaran dari customer</p>
        </div>
        <button class="menu-toggle" id="menuToggle">☰</button>
    </div>

    <?php if(isset($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if(isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="content-card">
        <?php if(empty($orders)): ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-4x mb-3" style="color: #ccc;"></i>
                <p>Belum ada bukti pembayaran yang perlu diverifikasi</p>
            </div>
        <?php else: ?>
            <?php foreach($orders as $order): ?>
            <div class="order-card">
                <div class="row align-items-center">
                    <div class="col-md-3">
                        <h6 class="fw-bold mb-1"><?= htmlspecialchars($order['order_number']) ?></h6>
                        <p class="small text-muted mb-0">
                            <i class="fas fa-user me-1"></i> <?= htmlspecialchars($order['username']) ?>
                        </p>
                        <p class="small text-muted">
                            <i class="fas fa-calendar me-1"></i> <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?>
                        </p>
                    </div>
                    <div class="col-md-2">
                        <span class="fw-bold">Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></span>
                    </div>
                    <div class="col-md-2">
                        <?php
                        $status = $order['payment_status'] ?? 'pending';
                        $status_class = '';
                        $status_text = '';
                        switch($status) {
                            case 'paid':
                                $status_class = 'status-paid';
                                $status_text = '✅ Lunas';
                                break;
                            case 'pending_verification':
                                $status_class = 'status-pending_verification';
                                $status_text = '⏳ Menunggu Verifikasi';
                                break;
                            case 'cancelled':
                                $status_class = 'status-cancelled';
                                $status_text = '❌ Dibatalkan';
                                break;
                            default:
                                $status_class = 'status-pending';
                                $status_text = '⏳ Belum Dibayar';
                        }
                        ?>
                        <span class="status-badge <?= $status_class ?>"><?= $status_text ?></span>
                    </div>
                    <div class="col-md-3">
                        <?php if($order['payment_proof']): ?>
                            <a href="../uploads/payment_proofs/<?= $order['payment_proof'] ?>" target="_blank">
                                <img src="../uploads/payment_proofs/<?= $order['payment_proof'] ?>" class="proof-image" alt="Bukti Pembayaran">
                            </a>
                            <p class="small text-muted mt-1">Klik gambar untuk lihat</p>
                        <?php else: ?>
                            <span class="text-muted">Belum upload bukti</span>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-2">
                        <button class="btn-verify" onclick="openVerifyModal(<?= $order['id'] ?>, '<?= $order['payment_status'] ?>')">
                            <i class="fas fa-check-circle me-1"></i> Verifikasi
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Verifikasi -->
<div id="verifyModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: white; border-radius: 20px; max-width: 500px; width: 90%; padding: 25px;">
        <h4 class="mb-3" style="color: #6B3FA0;">Verifikasi Pembayaran</h4>
        <form method="POST">
            <input type="hidden" name="order_id" id="modalOrderId">
            <div class="mb-3">
                <label class="form-label fw-bold">Status Pembayaran</label>
                <select name="payment_status" id="modalStatus" class="form-select" style="border-radius: 12px;">
                    <option value="pending">⏳ Belum Dibayar</option>
                    <option value="pending_verification">⏳ Menunggu Verifikasi</option>
                    <option value="paid">✅ Lunas</option>
                    <option value="cancelled">❌ Dibatalkan</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Catatan (opsional)</label>
                <textarea name="notes" class="form-control" rows="3" placeholder="Catatan untuk customer..."></textarea>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" name="update_status" class="btn" style="background: #6B3FA0; color: white; padding: 10px 20px; border-radius: 40px;">Simpan</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal()" style="border-radius: 40px;">Batal</button>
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
    
    function openVerifyModal(orderId, currentStatus) {
        document.getElementById('modalOrderId').value = orderId;
        document.getElementById('modalStatus').value = currentStatus;
        document.getElementById('verifyModal').style.display = 'flex';
    }
    
    function closeModal() {
        document.getElementById('verifyModal').style.display = 'none';
    }
    
    window.onclick = function(event) {
        const modal = document.getElementById('verifyModal');
        if (event.target == modal) {
            closeModal();
        }
    }
</script>
</body>
</html>