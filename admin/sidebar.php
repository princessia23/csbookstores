<?php
// File: admin/sidebar.php
?>
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo">📚 <span>Chibi's Store</span></div>
        <div class="logo-small">Admin Panel</div>
    </div>
    
    <div class="sidebar-menu">
        <a href="index.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
            <span class="icon">🏠</span>
            <span class="text">Dashboard</span>
        </a>
        <a href="kategori.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'kategori.php' ? 'active' : '' ?>">
            <span class="icon">📁</span>
            <span class="text">Kategori</span>
        </a>
        <a href="buku.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'buku.php' ? 'active' : '' ?>">
            <span class="icon">📖</span>
            <span class="text">Buku</span>
        </a>
        <a href="users.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>">
            <span class="icon">👥</span>
            <span class="text">Users</span>
        </a>
        <a href="pesanan.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'pesanan.php' ? 'active' : '' ?>">
            <span class="icon">📦</span>
            <span class="text">Pesanan</span>
        </a>
        <a href="contacts.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'contacts.php' ? 'active' : '' ?>">
            <span class="icon">💬</span>
            <span class="text">Pesan Masuk</span>
        </a>
        <a href="payment_verification.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'payment_verification.php' ? 'active' : '' ?>">
    <span class="icon">💳</span>
    <span class="text">Verifikasi Pembayaran</span>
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
                <span>🚪</span> <span>Logout</span>
            </a>
        </div>
    </div>
</div>

<style>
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
        box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
    }
    
    .sidebar-header {
        padding: 25px 20px;
        border-bottom: 1px solid rgba(212, 175, 55, 0.3);
    }
    
    .logo {
        font-size: 22px;
        font-weight: bold;
    }
    
    .logo span {
        color: #D4AF37;
    }
    
    .logo-small {
        font-size: 11px;
        opacity: 0.7;
        margin-top: 5px;
    }
    
    .sidebar-menu {
        flex: 1;
        padding: 20px 15px;
    }
    
    .menu-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 15px;
        margin: 5px 0;
        border-radius: 10px;
        color: rgba(255, 255, 255, 0.8);
        text-decoration: none;
        transition: all 0.3s;
    }
    
    .menu-item:hover {
        background: rgba(212, 175, 55, 0.2);
        color: #D4AF37;
        transform: translateX(5px);
    }
    
    .menu-item.active {
        background: #D4AF37;
        color: #4A1D6D;
    }
    
    .menu-item .icon {
        font-size: 20px;
        width: 30px;
        text-align: center;
    }
    
    .menu-item .text {
        font-size: 14px;
        font-weight: 500;
    }
    
    .menu-divider {
        height: 1px;
        background: rgba(255, 255, 255, 0.1);
        margin: 15px 0;
    }
    
    .sidebar-footer {
        padding: 20px;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .user-info {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }
    
    .user-avatar {
        width: 40px;
        height: 40px;
        background: #D4AF37;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #4A1D6D;
        font-size: 18px;
    }
    
    .user-details {
        flex: 1;
    }
    
    .user-details .name {
        font-size: 14px;
        font-weight: 600;
    }
    
    .user-details .role {
        font-size: 11px;
        opacity: 0.7;
    }
    
    .logout-btn {
        display: flex;
        align-items: center;
        gap: 5px;
        background: rgba(220, 53, 69, 0.2);
        padding: 8px 12px;
        border-radius: 8px;
        color: #ff6b6b;
        text-decoration: none;
        font-size: 13px;
        transition: all 0.3s;
    }
    
    .logout-btn:hover {
        background: #dc3545;
        color: white;
    }
    
    @media (max-width: 992px) {
        .sidebar {
            left: -280px;
            transition: left 0.3s;
        }
        .sidebar.show {
            left: 0;
        }
    }
</style>