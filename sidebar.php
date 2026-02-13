<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$current_page = basename($_SERVER['PHP_SELF']);
$user_role = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';
?>

<style>
    :root {
        --sb-width: 260px;
        --primary-blue: #0d6efd;
        --sidebar-bg: #1a1d20;
    }

    body {
        font-family: 'Inter', sans-serif !important;
        margin: 0 !important;
        background-color: #f8f9fa;
    }

    .sidebar { 
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        bottom: 0 !important;
        width: var(--sb-width) !important; 
        background-color: var(--sidebar-bg) !important;
        z-index: 9999 !important;
        padding: 20px 15px !important;
        display: flex !important;
        flex-direction: column !important;
        box-sizing: border-box !important;
    }

    .brand-section {
        padding: 0 10px 15px 10px !important;
        border-bottom: 1px solid #2d3238 !important;
        margin-bottom: 10px !important;
    }
    
    .brand-section h4 {
        font-size: 1.2rem !important;
        font-weight: 700 !important;
        color: white !important;
        margin: 0 !important;
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
    }

    .menu-header {
        color: #6c757d !important;
        font-size: 0.65rem !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 1px !important;
        margin: 12px 0 5px 12px !important;
    }

    .nav-link {
        display: flex !important;
        align-items: center !important;
        color: #adb5bd !important;
        padding: 8px 15px !important; /* Pinaliit ang padding */
        text-decoration: none !important;
        border-radius: 6px !important;
        margin-bottom: 2px !important;
        transition: all 0.2s ease !important;
        font-size: 0.85rem !important;
    }

    .nav-link i {
        width: 22px !important;
        font-size: 1rem !important;
        margin-right: 8px !important;
        text-align: center !important;
    }

    .nav-link:hover { background-color: rgba(255,255,255,0.05) !important; color: white !important; }
    
    .nav-link.active {
        background-color: var(--primary-blue) !important;
        color: white !important;
    }

    .user-footer { 
        margin-top: auto !important; 
        padding-top: 15px !important; 
        border-top: 1px solid #2d3238 !important; 
    }

    .user-name { color: white !important; font-size: 0.8rem !important; font-weight: 600 !important; }
    .logout-btn { color: #dc3545 !important; padding: 5px 15px !important; font-size: 0.8rem !important; }
</style>

<div class="sidebar">
    <div class="brand-section">
        <h4><i class="bi bi-cpu-fill text-primary"></i> ENSLP </h4>
    </div>
    
    <p class="menu-header">Main</p>
    <a href="index.php" class="nav-link <?= ($current_page == 'index.php') ? 'active' : '' ?>">
        <i class="bi bi-speedometer2"></i> Dashboard
    </a>
    <a href="employees.php" class="nav-link <?= ($current_page == 'employees.php') ? 'active' : '' ?>">
        <i class="bi bi-person-vcard"></i> HR Management
    </a>
    <a href="production_history.php" class="nav-link <?= ($current_page == 'production_history.php') ? 'active' : '' ?>">
        <i class="bi bi-cpu"></i> Production
    </a>
    <a href="inventory.php" class="nav-link <?= ($current_page == 'inventory.php') ? 'active' : '' ?>">
        <i class="bi bi-box-seam"></i> Inventory
    </a>

    <p class="menu-header">Operations</p>
    <a href="projects.php" class="nav-link <?= ($current_page == 'projects.php') ? 'active' : '' ?>">
        <i class="bi bi-kanban"></i> Projects
    </a>
    <a href="delivery.php" class="nav-link <?= ($current_page == 'delivery.php') ? 'active' : '' ?>">
        <i class="bi bi-truck"></i> Delivery
    </a>
    <a href="accounting.php" class="nav-link <?= ($current_page == 'accounting.php') ? 'active' : '' ?>">
        <i class="bi bi-calculator"></i> Accounting
    </a>

    <?php if ($user_role === 'admin'): ?>
        <p class="menu-header">Admin</p>
        <a href="users.php" class="nav-link <?= ($current_page == 'users.php') ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Users
        </a>
        <a href="logs.php" class="nav-link <?= ($current_page == 'logs.php') ? 'active' : '' ?>">
            <i class="bi bi-clock-history"></i> Logs
        </a>
    <?php endif; ?>

    <div class="user-footer">
        <div class="px-2 mb-2">
            <small class="text-muted d-block" style="font-size: 0.65rem;">User:</small>
            <span class="user-name"><?= htmlspecialchars($_SESSION['full_name'] ?? 'User') ?></span>
        </div>
        <a href="logout.php" class="nav-link logout-btn">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</div>