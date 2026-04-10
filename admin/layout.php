<?php
if (!isset($pageTitle)) $pageTitle = "Admin Panel";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - BookStore</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', 'Poppins', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            overflow-x: hidden;
        }

        /* SIDEBAR STYLES */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100%;
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header .logo {
            font-size: 24px;
            font-weight: bold;
            color: white;
        }

        .sidebar-header .logo span {
            color: #e94560;
        }

        .sidebar-header .logo-small {
            font-size: 12px;
            color: #888;
            margin-top: 5px;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-item {
            padding: 12px 25px;
            margin: 5px 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            color: #ccc;
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .menu-item:hover {
            background: rgba(233, 69, 96, 0.2);
            color: white;
            transform: translateX(5px);
        }

        .menu-item.active {
            background: #e94560;
            color: white;
            box-shadow: 0 5px 15px rgba(233, 69, 96, 0.3);
        }

        .menu-item .icon {
            font-size: 22px;
            width: 30px;
            text-align: center;
        }

        .menu-item .text {
            font-size: 15px;
            font-weight: 500;
        }

        .menu-divider {
            height: 1px;
            background: rgba(255, 255, 255, 0.1);
            margin: 15px 25px;
        }

        .sidebar-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            background: #e94560;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .user-details {
            flex: 1;
        }

        .user-details .name {
            color: white;
            font-weight: 600;
            font-size: 14px;
        }

        .user-details .role {
            color: #e94560;
            font-size: 11px;
        }

        .logout-btn {
            background: rgba(233, 69, 96, 0.2);
            color: #e94560;
            padding: 8px 12px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: #e94560;
            color: white;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 280px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .top-bar {
            background: white;
            border-radius: 15px;
            padding: 15px 25px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .page-title h2 {
            color: #1a1a2e;
            font-size: 22px;
        }

        .page-title p {
            color: #888;
            font-size: 13px;
            margin-top: 5px;
        }

        .menu-toggle {
            display: none;
            background: #e94560;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 20px;
        }

        /* Content Card */
        .content-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .content-card h2 {
            color: #1a1a2e;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e94560;
            display: inline-block;
        }

        /* Table Styles */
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
            background: #f8f9fa;
            color: #1a1a2e;
            font-weight: 600;
        }

        .data-table tr:hover {
            background: #f9f9f9;
        }

        .btn-primary {
            background: #e94560;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-success {
            background: #27ae60;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            cursor: pointer;
        }

        .btn-warning {
            background: #f39c12;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                width: 80px;
            }
            .sidebar .text,
            .sidebar .logo-small,
            .sidebar .user-details,
            .sidebar .logout-btn span {
                display: none;
            }
            .sidebar .menu-item {
                justify-content: center;
                padding: 12px;
            }
            .sidebar .user-info {
                justify-content: center;
            }
            .main-content {
                margin-left: 80px;
            }
            .menu-toggle {
                display: block;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo">📚 <span>BookStore</span></div>
            <div class="logo-small">Admin Panel</div>
        </div>
        
        <div class="sidebar-menu">
            <a href="index.php" class="menu-item">
                <span class="icon">🏠</span>
                <span class="text">Dashboard</span>
            </a>
            <a href="kategori.php" class="menu-item">
                <span class="icon">📁</span>
                <span class="text">Kategori</span>
            </a>
            <a href="buku.php" class="menu-item">
                <span class="icon">📖</span>
                <span class="text">Buku</span>
            </a>
            <a href="users.php" class="menu-item">
                <span class="icon">👥</span>
                <span class="text">Users</span>
            </a>
            <a href="pesanan.php" class="menu-item">
                <span class="icon">📦</span>
                <span class="text">Pesanan</span>
            </a>
            <a href="contacts.php" class="menu-item">
                <span class="icon">💬</span>
                <span class="text">Pesan Masuk</span>
            </a>
            
            <div class="menu-divider"></div>
        </div>
        
        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar">👤</div>
                <div class="user-details">
                    <div class="name"><?= $_SESSION['username'] ?></div>
                    <div class="role">Administrator</div>
                </div>
                <a href="../auth/logout.php" class="logout-btn">
                    <span>🚪</span> <span>Logout</span>
                </a>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h2><?= $pageTitle ?></h2>
                <p><?= $pageSubtitle ?? '' ?></p>
            </div>
            <button class="menu-toggle" id="menuToggle">☰</button>
        </div>

        <div class="content-card">
            <?= $content ?>
        </div>
    </div>

    <script>
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('open');
        });
        
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                    sidebar.classList.remove('open');
                }
            }
        });
        
        // Highlight active menu
        const currentPage = window.location.pathname.split('/').pop();
        const menuItems = document.querySelectorAll('.menu-item');
        menuItems.forEach(item => {
            const href = item.getAttribute('href');
            if (href === currentPage) {
                item.classList.add('active');
            }
        });
    </script>
</body>
</html>