<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}
require_once '../config/database.php';

$order_id = $_GET['order_id'] ?? '';
$total = $_GET['total'] ?? 0;
$order_number = $_GET['order_number'] ?? '';

// Ambil detail order dari database
$order_details = null;
if ($order_id) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order_details = $stmt->fetch();
}

if (!$order_id || !$total) {
    header('Location: cart.php');
    exit();
}

$username = $_SESSION['username'] ?? 'Member';

// Proses upload bukti pembayaran
$upload_message = '';
$upload_error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['payment_proof'])) {
    $file = $_FILES['payment_proof'];
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $upload_error = 'Gagal upload file.';
    } elseif (!in_array($ext, $allowed)) {
        $upload_error = 'Format file tidak didukung. Gunakan JPG, PNG, GIF, WEBP, atau PDF.';
    } elseif ($file['size'] > 5 * 1024 * 1024) {
        $upload_error = 'Ukuran file terlalu besar (maks 5MB).';
    } else {
        // Buat folder bukti_pembayaran jika belum ada
        $upload_dir = __DIR__ . '/../uploads/payment_proofs/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $new_filename = 'payment_' . $order_id . '_' . time() . '.' . $ext;
        $target_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            // Update database dengan bukti pembayaran
            $stmt = $pdo->prepare("UPDATE orders SET payment_proof = ?, payment_status = 'pending_verification', payment_updated_at = NOW() WHERE id = ? AND user_id = ?");
            if ($stmt->execute([$new_filename, $order_id, $_SESSION['user_id']])) {
                $upload_message = 'Bukti pembayaran berhasil diupload! Admin akan segera memverifikasi.';
            } else {
                $upload_error = 'Gagal menyimpan data.';
            }
        } else {
            $upload_error = 'Gagal upload file.';
        }
    }
}

// Cek apakah sudah upload bukti
$has_proof = false;
if ($order_id) {
    $stmt = $pdo->prepare("SELECT payment_proof, payment_status FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order_check = $stmt->fetch();
    $has_proof = !empty($order_check['payment_proof']);
    $payment_status = $order_check['payment_status'] ?? 'pending';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QRIS Payment | Chibi's Store</title>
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
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-deep) 100%);
            min-height: 100vh;
            font-family: 'Inter', 'Plus Jakarta Sans', sans-serif;
            padding: 40px 20px;
        }

        .payment-wrapper {
            max-width: 1100px;
            margin: 0 auto;
        }

        /* Two Columns Layout */
        .payment-row {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
        }

        .payment-col {
            flex: 1;
            min-width: 280px;
            background: white;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        /* Column Header */
        .col-header {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            padding: 20px 25px;
            color: white;
        }
        .col-header h3 {
            font-size: 1.3rem;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .col-header p {
            margin: 5px 0 0;
            font-size: 0.8rem;
            opacity: 0.9;
        }

        /* Column Body */
        .col-body {
            padding: 25px;
        }

        /* QR Code Section */
        .qr-code-box {
            text-align: center;
            padding: 20px;
            background: var(--book-light-bg);
            border-radius: 20px;
            margin-bottom: 20px;
        }
        .qr-code {
            background: white;
            padding: 15px;
            border-radius: 20px;
            display: inline-block;
            border: 2px dashed var(--book-gold);
        }
        .qr-code img {
            width: 200px;
            height: 200px;
        }
        .total-amount {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--book-gold-dark);
            margin-top: 15px;
        }

        /* Info Row */
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 600;
            color: var(--book-text-muted);
        }
        .info-value {
            font-weight: 700;
            color: var(--book-text);
        }
        .info-value.highlight {
            color: var(--book-gold-dark);
            font-size: 1.2rem;
        }

        /* Upload Form */
        .upload-area {
            border: 2px dashed var(--book-gold);
            border-radius: 20px;
            padding: 30px 20px;
            text-align: center;
            background: var(--book-light-bg);
            cursor: pointer;
            transition: var(--transition);
        }
        .upload-area:hover {
            background: rgba(212, 175, 55, 0.05);
        }
        .upload-area i {
            font-size: 3rem;
            color: var(--book-gold);
            margin-bottom: 15px;
        }
        .file-input {
            display: none;
        }
        .btn-upload {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            color: white;
            padding: 12px 25px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: var(--transition);
        }
        .btn-upload:hover {
            background: var(--book-gold);
            color: var(--book-navy);
            transform: translateY(-2px);
        }
        .btn-submit {
            background: linear-gradient(135deg, var(--book-navy) 0%, var(--book-purple-light) 100%);
            color: white;
            padding: 12px 25px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            width: 100%;
            transition: var(--transition);
        }
        .btn-submit:hover {
            background: var(--book-gold);
            color: var(--book-navy);
            transform: translateY(-2px);
        }
        .btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 30px;
            font-size: 0.75rem;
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

        .alert-custom {
            padding: 12px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .alert-success-custom {
            background: #D1FAE5;
            color: #065F46;
            border-left: 4px solid #10B981;
        }
        .alert-danger-custom {
            background: #FEE2E2;
            color: #991B1B;
            border-left: 4px solid #EF4444;
        }

        @media (max-width: 768px) {
            .payment-row {
                flex-direction: column;
            }
            .qr-code img {
                width: 160px;
                height: 160px;
            }
        }
    </style>
</head>
<body>
    <div class="payment-wrapper">
        <div class="payment-row">
            <!-- LEFT COLUMN - QRIS & Order Info -->
            <div class="payment-col">
                <div class="col-header">
                    <h3>
                        <i class="fas fa-qrcode"></i>
                        QRIS Payment
                    </h3>
                    <p>Scan QR code untuk membayar</p>
                </div>
                <div class="col-body">
                    <!-- QR Code -->
                    <div class="qr-code-box">
                        <div class="qr-code">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=QRIS-CHIBISTORE-<?= $order_id ?>-<?= $total ?>" alt="QRIS Code">
                        </div>
                        <div class="total-amount">Rp <?= number_format($total, 0, ',', '.') ?></div>
                        <p class="text-muted small mt-2">Scan menggunakan mobile banking atau e-wallet</p>
                    </div>
                    
                    <!-- Order Information -->
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-receipt me-2"></i> Order Number</span>
                        <span class="info-value">#<?= htmlspecialchars($order_number) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-user me-2"></i> Customer</span>
                        <span class="info-value"><?= htmlspecialchars($username) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-calendar me-2"></i> Order Date</span>
                        <span class="info-value"><?= date('d/m/Y H:i') ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-credit-card me-2"></i> Payment Method</span>
                        <span class="info-value"><i class="fas fa-qrcode me-1" style="color: var(--book-gold);"></i> QRIS</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label fw-bold"><i class="fas fa-money-bill-wave me-2"></i> Total Payment</span>
                        <span class="info-value highlight">Rp <?= number_format($total, 0, ',', '.') ?></span>
                    </div>
                    
                    <!-- Payment Status -->
                    <?php if (isset($payment_status)): ?>
                    <div class="info-row mt-3 pt-2" style="border-top: 2px solid var(--book-gold);">
                        <span class="info-label"><i class="fas fa-info-circle me-2"></i> Payment Status</span>
                        <span class="info-value">
                            <?php if ($payment_status == 'paid'): ?>
                                <span class="status-badge status-paid"><i class="fas fa-check-circle me-1"></i> Lunas</span>
                            <?php elseif ($payment_status == 'pending_verification'): ?>
                                <span class="status-badge status-pending_verification"><i class="fas fa-clock me-1"></i> Menunggu Verifikasi</span>
                            <?php else: ?>
                                <span class="status-badge status-pending"><i class="fas fa-hourglass-half me-1"></i> Belum Dibayar</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- RIGHT COLUMN - Upload Bukti Pembayaran -->
            <div class="payment-col">
                <div class="col-header">
                    <h3>
                        <i class="fas fa-upload"></i>
                        Upload Bukti Pembayaran
                    </h3>
                    <p>Upload screenshot/slip transfer setelah membayar</p>
                </div>
                <div class="col-body">
                    <?php if ($upload_message): ?>
                        <div class="alert-custom alert-success-custom">
                            <i class="fas fa-check-circle me-2"></i> <?= $upload_message ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($upload_error): ?>
                        <div class="alert-custom alert-danger-custom">
                            <i class="fas fa-exclamation-circle me-2"></i> <?= $upload_error ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($has_proof): ?>
                        <div class="alert-custom alert-success-custom">
                            <i class="fas fa-check-circle me-2"></i> 
                            Bukti pembayaran sudah diupload. Admin akan segera memverifikasi.
                        </div>
                        <a href="index.php" class="btn-submit" style="text-decoration: none; display: inline-block; text-align: center;">
                            <i class="fas fa-home me-2"></i> Kembali ke Beranda
                        </a>
                    <?php else: ?>
                        <form method="POST" enctype="multipart/form-data" id="uploadForm">
                            <div class="upload-area" id="uploadArea">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <h6 class="fw-bold">Klik atau drag file ke sini</h6>
                                <p class="small text-muted">Upload bukti pembayaran (JPG, PNG, GIF, PDF)</p>
                                <p class="small text-muted">Maksimal 5MB</p>
                            </div>
                            <input type="file" name="payment_proof" id="fileInput" class="file-input" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf">
                            
                            <div id="fileInfo" class="text-center mt-3" style="display: none;">
                                <i class="fas fa-file-image me-1" style="color: var(--book-gold);"></i>
                                <span id="fileName"></span>
                            </div>
                            
                            <button type="submit" class="btn-submit mt-4" id="submitBtn" disabled>
                                <i class="fas fa-paper-plane me-2"></i> Kirim Bukti Pembayaran
                            </button>
                        </form>
                        
                        <div class="text-center mt-4">
                            <a href="index.php" class="text-decoration-none" style="color: var(--book-text-muted);">
                                <i class="fas fa-arrow-left me-1"></i> Kembali ke Beranda
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <hr class="my-4">
                    
                    <div class="text-center">
                        <p class="small text-muted mb-0">
                            <i class="fas fa-clock me-1"></i> Selesaikan pembayaran dalam 24 jam
                        </p>
                        <p class="small text-muted">
                            <i class="fas fa-question-circle me-1"></i> Ada masalah? <a href="contact.php" style="color: var(--book-gold);">Hubungi CS</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');
        const submitBtn = document.getElementById('submitBtn');
        
        uploadArea.addEventListener('click', () => {
            fileInput.click();
        });
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.background = 'rgba(212, 175, 55, 0.1)';
            uploadArea.style.borderColor = '#D4AF37';
        });
        
        uploadArea.addEventListener('dragleave', (e) => {
            e.preventDefault();
            uploadArea.style.background = '';
            uploadArea.style.borderColor = '';
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.background = '';
            uploadArea.style.borderColor = '';
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                handleFileSelect(files[0]);
            }
        });
        
        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFileSelect(e.target.files[0]);
            }
        });
        
        function handleFileSelect(file) {
            const allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
            if (!allowed.includes(file.type)) {
                alert('Format file tidak didukung! Gunakan JPG, PNG, GIF, WEBP, atau PDF.');
                fileInput.value = '';
                fileInfo.style.display = 'none';
                submitBtn.disabled = true;
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                alert('Ukuran file terlalu besar! Maksimal 5MB.');
                fileInput.value = '';
                fileInfo.style.display = 'none';
                submitBtn.disabled = true;
                return;
            }
            fileName.innerText = file.name;
            fileInfo.style.display = 'block';
            submitBtn.disabled = false;
        }
    </script>
</body>
</html>