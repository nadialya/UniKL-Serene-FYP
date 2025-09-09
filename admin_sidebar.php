<style>
    /* Sidebar Navigation */
    .sidebar {
        width: 250px;
        background-color: #ffffff;
        position: fixed;
        top: 91px;
        bottom: 0;
        left: 0;
        overflow-y: auto;
        box-shadow: 2px 0 12px rgba(0, 0, 0, 0.1);
        display: flex;
        flex-direction: column;
        transition: transform 0.3s ease;
        z-index: 900;
    }

    .sidebar.hidden {
        transform: translateX(-250px);
    }

    .sidebar a {
        text-decoration: none;
        color: #333;
        padding: 15px 20px;
        font-weight: bold;
        display: block;
        transition: background-color 0.3s ease;
    }

    .sidebar a:hover {
        background-color: #e0f4f7;
        color: #006f80;
    }

    .sidebar .active {
        background-color: #00205b;
        color: white;
    }

    /* Logout Section */
    .logout-section {
        margin-top: auto;
        padding: 10px 20px;
    }

    .logout-link {
        display: flex;
        align-items: center;
        color: #f29900;
        font-size: 16px;
        text-decoration: none;
    }

    .logout-icon {
        width: 24px;
        height: 24px;
        margin-right: 10px;
        margin-bottom: -5px;
    }
</style>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <a href="admin_dashboard.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php') ? 'active' : ''; ?>">Dashboard</a>
    <a href="admin_users.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin_users.php') ? 'active' : ''; ?>">Manage Users</a>
    <a href="admin_reports.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin_reports.php') ? 'active' : ''; ?>">Reports</a>
    <a href="admin_content_tracking.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin_content_tracking.php') ? 'active' : ''; ?>">Content Tracking</a>
    <a href="admin_notifications.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin_notifications.php') ? 'active' : ''; ?>">
        Notifications
        <?php if (isset($unread_admin_notifications) && $unread_admin_notifications > 0): ?>
            <span style="background-color: #f29900; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; margin-left: 5px;"><?php echo $unread_admin_notifications; ?></span>
        <?php endif; ?>
    </a>
    <a href="admin_account.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin_account.php') ? 'active' : ''; ?>">Settings</a>

    <!-- Logout Button -->
    <div class="logout-section">
        <a href="admin_logout.php" class="logout-link">
            <img src="images/logout1.png" alt="Logout Icon" class="logout-icon">
            Logout
        </a>
    </div>
</div>
