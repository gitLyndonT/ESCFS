<?php
require_once __DIR__ . '/config.php';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-circle">E</div>
        <div>
            <strong style="display: block; font-size: 1.2rem; color: var(--primary-color);">DICT</strong>
            <span style="font-size: 0.6rem; color: var(--text-muted);">ESCFS v1.0</span>
        </div>
    </div>
    <div class="nav-links">
        <a href="<?php echo url('dashboard.php'); ?>" class="nav-item <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <span>Monitor Overview</span>
        </a>
        <a href="<?php echo url('remote_sessions/sessions.php'); ?>" class="nav-item <?php echo ($current_page == 'sessions.php') ? 'active' : ''; ?>">
            <span>Remote Sessions</span>
        </a>
        <a href="<?php echo url('threat_db/threats.php'); ?>" class="nav-item <?php echo ($current_page == 'threats.php') ? 'active' : ''; ?>">
            <span>Threat Database</span>
        </a>
        <a href="<?php echo url('reports/reports.php'); ?>" class="nav-item <?php echo ($current_page == 'reports.php') ? 'active' : ''; ?>">
            <span>Logs & Reports</span>
        </a>
        <a href="<?php echo url('inventory/assets.php'); ?>" class="nav-item <?php echo ($current_page == 'assets.php') ? 'active' : ''; ?>">
            <span>Asset Inventory</span>
        </a>

        <a href="<?php echo url('settings/blocking.php'); ?>" class="nav-item <?php echo ($current_page == 'blocking.php') ? 'active' : ''; ?>">
            <span>Policy Enforcement</span>
        </a>
        <a href="<?php echo url('help/index.php'); ?>" class="nav-item <?php echo ($current_page == 'index.php' && strpos($_SERVER['PHP_SELF'], '/help/') !== false) ? 'active' : ''; ?>">
            <span>Help & Deployment</span>
        </a>
        <a href="<?php echo url('settings/settings.php'); ?>" class="nav-item <?php echo ($current_page == 'settings.php' && strpos($_SERVER['PHP_SELF'], '/settings/') !== false) ? 'active' : ''; ?>">
            <span>System Settings</span>
        </a>
    </div>
    <div style="padding: 2rem;">
        <a href="<?php echo url('logout.php'); ?>" class="logout-link">Secure Terminate</a>
    </div>
</nav>
