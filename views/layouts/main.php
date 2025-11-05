<?php
/**
 * Layout Principal
 * Kylin Prime - Sistema de Controle de Gastos
 */

// Carrega temas
require_once __DIR__ . '/../../config/constants.php';
$currentTheme = $AVAILABLE_THEMES[$user['theme']] ?? $AVAILABLE_THEMES['sunset'];
?>
<!DOCTYPE html>
<html lang="<?php echo substr($user['language'], 0, 2); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? $config['app_name']; ?></title>
    <?php echo CSRF::metaTag(); ?>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
    
    <style>
        :root {
            --primary-color: <?php echo $currentTheme['primary']; ?>;
            --secondary-color: <?php echo $currentTheme['secondary']; ?>;
            --accent-color: <?php echo $currentTheme['accent']; ?>;
            --gradient: <?php echo $currentTheme['gradient']; ?>;
            --sidebar-width: 260px;
            --header-height: 70px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f7fa;
            color: #2d3748;
            overflow-x: hidden;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            z-index: 1000;
            transition: transform 0.3s ease;
            overflow-y: auto;
        }

        .sidebar.hidden {
            transform: translateX(-100%);
        }

        .sidebar-logo {
            padding: 25px 20px;
            background: var(--gradient);
            color: white;
            text-align: center;
        }

        .sidebar-logo h1 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .sidebar-logo p {
            font-size: 12px;
            opacity: 0.9;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #4a5568;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .menu-item:hover {
            background: #f7fafc;
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }

        .menu-item.active {
            background: #f7fafc;
            color: var(--primary-color);
            border-left-color: var(--primary-color);
            font-weight: 600;
        }

        .menu-item i {
            width: 24px;
            margin-right: 12px;
            font-size: 18px;
        }

        .menu-separator {
            margin: 15px 20px;
            border-top: 1px solid #e2e8f0;
        }

        .menu-label {
            padding: 10px 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            color: #a0aec0;
            letter-spacing: 0.5px;
        }

        /* Header */
        .header {
            position: fixed;
            left: var(--sidebar-width);
            top: 0;
            right: 0;
            height: var(--header-height);
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            z-index: 999;
            transition: left 0.3s ease;
        }

        .header.full-width {
            left: 0;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .menu-toggle {
            background: none;
            border: none;
            font-size: 24px;
            color: #4a5568;
            cursor: pointer;
            display: none;
        }

        .search-box {
            display: flex;
            align-items: center;
            background: #f7fafc;
            border-radius: 10px;
            padding: 10px 15px;
            min-width: 300px;
        }

        .search-box input {
            border: none;
            background: none;
            outline: none;
            flex: 1;
            font-size: 14px;
        }

        .search-box i {
            color: #a0aec0;
            margin-right: 10px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .header-icon {
            position: relative;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f7fafc;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .header-icon:hover {
            background: var(--gradient);
            color: white;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #e53e3e;
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            padding: 5px;
            border-radius: 10px;
            transition: background 0.3s ease;
        }

        .user-menu:hover {
            background: #f7fafc;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--gradient);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 16px;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-size: 14px;
            font-weight: 600;
            color: #2d3748;
        }

        .user-role {
            font-size: 12px;
            color: #718096;
        }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--header-height);
            padding: 30px;
            min-height: calc(100vh - var(--header-height));
            transition: margin-left 0.3s ease;
        }

        .main-content.full-width {
            margin-left: 0;
        }

        /* Dropdowns */
        .dropdown {
            position: relative;
        }

        .dropdown-menu {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            min-width: 250px;
            display: none;
            z-index: 1001;
            overflow: hidden;
        }

        .dropdown-menu.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #4a5568;
            text-decoration: none;
            transition: background 0.2s ease;
        }

        .dropdown-item:hover {
            background: #f7fafc;
        }

        .dropdown-item i {
            width: 24px;
            margin-right: 12px;
        }

        .dropdown-divider {
            height: 1px;
            background: #e2e8f0;
            margin: 5px 0;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            :root {
                --sidebar-width: 0px;
            }

            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .header {
                left: 0;
            }

            .main-content {
                margin-left: 0;
            }

            .menu-toggle {
                display: block;
            }

            .search-box {
                min-width: 200px;
            }
        }

        @media (max-width: 768px) {
            .search-box {
                display: none;
            }

            .user-info {
                display: none;
            }

            .header {
                padding: 0 15px;
            }

            .main-content {
                padding: 15px;
            }
        }

        /* Mobile Overlay */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: none;
            z-index: 999;
        }

        .sidebar-overlay.show {
            display: block;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-logo">
            <h1>🦁 Kylin Prime</h1>
            <p><?php echo $config['app_name']; ?></p>
        </div>

        <nav class="sidebar-menu">
            <a href="<?php echo Router::url('/dashboard'); ?>" class="menu-item <?php echo $currentPage == 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i>
                <span><?php echo $lang['menu_dashboard']; ?></span>
            </a>

            <a href="<?php echo Router::url('/expenses'); ?>" class="menu-item <?php echo $currentPage == 'expenses' ? 'active' : ''; ?>">
                <i class="fas fa-receipt"></i>
                <span><?php echo $lang['menu_expenses']; ?></span>
            </a>

            <?php if (Auth::can('create_recurring_expense')): ?>
                <a href="<?php echo Router::url('/recurring'); ?>" class="menu-item <?php echo $currentPage == 'recurring' ? 'active' : ''; ?>">
                    <i class="fas fa-sync-alt"></i>
                    <span>Recorrentes</span>
                </a>
            <?php endif; ?>

            <a href="<?php echo Router::url('/reports'); ?>" class="menu-item <?php echo $currentPage == 'reports' ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i>
                <span><?php echo $lang['menu_reports']; ?></span>
            </a>

            <div class="menu-separator"></div>

            <a href="<?php echo Router::url('/profile'); ?>" class="menu-item <?php echo $currentPage == 'profile' ? 'active' : ''; ?>">
                <i class="fas fa-user"></i>
                <span><?php echo $lang['menu_profile']; ?></span>
            </a>

            <?php if (Auth::can('manage_users')): ?>
                <div class="menu-separator"></div>
                <div class="menu-label"><?php echo $lang['menu_admin']; ?></div>

                <a href="<?php echo Router::url('/admin/users'); ?>" class="menu-item">
                    <i class="fas fa-users"></i>
                    <span><?php echo $lang['menu_users']; ?></span>
                </a>

                <a href="<?php echo Router::url('/admin/categories'); ?>" class="menu-item">
                    <i class="fas fa-tags"></i>
                    <span><?php echo $lang['menu_categories']; ?></span>
                </a>

                <a href="<?php echo Router::url('/admin/settings'); ?>" class="menu-item">
                    <i class="fas fa-cog"></i>
                    <span><?php echo $lang['menu_settings']; ?></span>
                </a>
            <?php endif; ?>
        </nav>
    </aside>

    <!-- Sidebar Overlay (Mobile) -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Header -->
    <header class="header" id="header">
        <div class="header-left">
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>

            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="<?php echo $lang['search']; ?>...">
            </div>
        </div>

        <div class="header-right">
            <!-- Notifications -->
            <div class="dropdown">
                <div class="header-icon" id="notificationBtn">
                    <i class="fas fa-bell"></i>
                    <?php if ($unreadCount ?? 0 > 0): ?>
                        <span class="notification-badge"><?php echo $unreadCount; ?></span>
                    <?php endif; ?>
                </div>

                <div class="dropdown-menu" id="notificationMenu">
                    <div class="dropdown-item" style="font-weight: 600; pointer-events: none;">
                        <?php echo $lang['notifications']; ?>
                    </div>
                    <div class="dropdown-divider"></div>
                    
                    <?php if (!empty($notifications ?? [])): ?>
                        <?php foreach ($notifications as $notif): ?>
                            <a href="<?php echo $notif['link'] ?? '#'; ?>" class="dropdown-item">
                                <i class="fas fa-info-circle"></i>
                                <div>
                                    <div style="font-weight: 500;"><?php echo htmlspecialchars($notif['title']); ?></div>
                                    <div style="font-size: 12px; color: #718096;"><?php echo htmlspecialchars($notif['message']); ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="dropdown-item" style="color: #a0aec0;">
                            <?php echo $lang['no_notifications']; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- User Menu -->
            <div class="dropdown">
                <div class="user-menu" id="userMenuBtn">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                    </div>
                    <div class="user-info">
                        <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
                        <div class="user-role">
                            <?php 
                            $types = [1 => $lang['seller'], 2 => $lang['manager'], 3 => $lang['admin']];
                            echo $types[$user['type']];
                            ?>
                        </div>
                    </div>
                    <i class="fas fa-chevron-down" style="color: #a0aec0;"></i>
                </div>

                <div class="dropdown-menu" id="userMenu">
                    <a href="<?php echo Router::url('/profile'); ?>" class="dropdown-item">
                        <i class="fas fa-user"></i>
                        <span><?php echo $lang['profile']; ?></span>
                    </a>
                    <a href="<?php echo Router::url('/settings'); ?>" class="dropdown-item">
                        <i class="fas fa-cog"></i>
                        <span><?php echo $lang['preferences']; ?></span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="dropdown-item">
                        <i class="fas fa-sign-out-alt"></i>
                        <span><?php echo $lang['logout']; ?></span>
                    </a>
                </div>
            </div>

            <form id="logout-form" action="<?php echo Router::url('/logout'); ?>" method="POST" style="display: none;">
                <?php echo CSRF::field(); ?>
            </form>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <?php 
        // Mensagens flash
        if (Session::has('success')): 
        ?>
            <div class="alert alert-success" style="margin-bottom: 20px; padding: 15px; background: #d4edda; color: #155724; border-radius: 10px; border-left: 4px solid #28a745;">
                <i class="fas fa-check-circle"></i> <?php echo Session::get('success'); Session::remove('success'); ?>
            </div>
        <?php endif; ?>

        <?php if (Session::has('error')): ?>
            <div class="alert alert-danger" style="margin-bottom: 20px; padding: 15px; background: #f8d7da; color: #721c24; border-radius: 10px; border-left: 4px solid #dc3545;">
                <i class="fas fa-exclamation-circle"></i> <?php echo Session::get('error'); Session::remove('error'); ?>
            </div>
        <?php endif; ?>

        <?php 
        // Conteúdo da página
        echo $content ?? '';
        ?>
    </main>

    <script>
        // Toggle Sidebar (Mobile)
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const header = document.getElementById('header');
        const mainContent = document.getElementById('mainContent');

        menuToggle?.addEventListener('click', () => {
            sidebar.classList.toggle('show');
            sidebarOverlay.classList.toggle('show');
        });

        sidebarOverlay?.addEventListener('click', () => {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
        });

        // Dropdown Menus
        function toggleDropdown(btnId, menuId) {
            const btn = document.getElementById(btnId);
            const menu = document.getElementById(menuId);

            btn?.addEventListener('click', (e) => {
                e.stopPropagation();
                menu.classList.toggle('show');
                
                // Fecha outros dropdowns
                document.querySelectorAll('.dropdown-menu').forEach(m => {
                    if (m !== menu) m.classList.remove('show');
                });
            });
        }

        toggleDropdown('notificationBtn', 'notificationMenu');
        toggleDropdown('userMenuBtn', 'userMenu');

        // Fecha dropdowns ao clicar fora
        document.addEventListener('click', () => {
            document.querySelectorAll('.dropdown-menu').forEach(m => {
                m.classList.remove('show');
            });
        });

        // Previne fechar ao clicar dentro do dropdown
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.addEventListener('click', (e) => {
                e.stopPropagation();
            });
        });

        // CSRF Token para AJAX
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

        // Helper para fetch com CSRF
        function fetchWithCSRF(url, options = {}) {
            options.headers = options.headers || {};
            options.headers['X-CSRF-TOKEN'] = csrfToken;
            return fetch(url, options);
        }
    </script>
</body>
</html>