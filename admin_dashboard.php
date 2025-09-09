<?php
// Include the admin header (which now includes topnav and sidebar)
include 'admin_header.php';

// Database connection is already established in admin_header.php
// Get user stats
$user_count_query = "SELECT COUNT(*) as total_users FROM users WHERE role = 'user'";
$user_result = $conn->query($user_count_query);
$user_count = 0;
if ($user_result->num_rows > 0) {
    $user_count = $user_result->fetch_assoc()['total_users'];
}

// Get new users in the last 7 days
$new_users_query = "SELECT COUNT(*) as new_users FROM users WHERE last_login > DATE_SUB(NOW(), INTERVAL 7 DAY) AND role = 'user'";
$new_users_result = $conn->query($new_users_query);
$new_users = 0;
if ($new_users_result->num_rows > 0) {
    $new_users = $new_users_result->fetch_assoc()['new_users'];
}

// Get admin count
$admin_count_query = "SELECT COUNT(*) as total_admins FROM users WHERE role = 'admin'";
$admin_result = $conn->query($admin_count_query);
$admin_count = 0;
if ($admin_result->num_rows > 0) {
    $admin_count = $admin_result->fetch_assoc()['total_admins'];
}

// Get recent users
$recent_users_query = "SELECT user_id, user_name, email, last_login FROM users WHERE role = 'user' ORDER BY last_login DESC LIMIT 5";
$recent_users_result = $conn->query($recent_users_query);
?>

<style>
    .dashboard-cards {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 30px;
    }

    .card {
        flex: 1 1 250px;
        min-width: 250px;
        background-color: white;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        padding: 20px;
    }

    .card-title {
        font-size: 18px;
        color: #666;
        margin-bottom: 15px;
    }

    .card-value {
        font-size: 32px;
        font-weight: bold;
        color: #00205b;
    }

    .user-table {
        width: 100%;
        border-collapse: collapse;
        background-color: white;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .user-table th,
    .user-table td {
        padding: 15px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }

    .user-table th {
        background-color: #00205b;
        color: white;
    }

    .user-table tr:hover {
        background-color: #f5f5f5;
    }

    .welcome-section {
        background-color: white;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        padding: 20px;
        margin-top: 20px;
        ;
        margin-bottom: 20px;
    }

    .welcome-title {
        font-size: 24px;
        color: #00205b;
        margin-bottom: 10px;
    }

    .section-title {
        font-size: 22px;
        color: #333;
        margin: 30px 0 15px 0;
    }

    .quick-links {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-top: 20px;
    }

    .quick-link {
        background-color: #00205b;
        color: white;
        text-decoration: none;
        padding: 10px 15px;
        border-radius: 5px;
        transition: background-color 0.3s;
    }

    .quick-link:hover {
        background-color: #f29900;
    }
</style>

<!-- Dashboard content starts here -->
<div class="welcome-section">
    <h1 class="welcome-title">Welcome, <?php echo htmlspecialchars($admin_name); ?>!</h1>
    <p>Your centralized hub for managing users and monitoring system activity.</p>
    <p></p>
    <div class="quick-links">
        <a href="admin_users.php" class="quick-link">Manage Users</a>
        <a href="admin_reports.php" class="quick-link">View Reports</a>
        <a href="admin_account.php" class="quick-link">Settings</a>
    </div>
</div>

<div class="dashboard-cards">
    <div class="card">
        <div class="card-title">Total Users</div>
        <div class="card-value"><?php echo $user_count; ?></div>
    </div>
    <div class="card">
        <div class="card-title">New Users (7 days)</div>
        <div class="card-value"><?php echo $new_users; ?></div>
    </div>
    <div class="card">
        <div class="card-title">Admin Accounts</div>
        <div class="card-value"><?php echo $admin_count; ?></div>
    </div>
</div>

<h2 class="section-title">Recent Users</h2>
<table class="user-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Last Login</th>
            <!-- <th>Actions</th> -->
        </tr>
    </thead>
    <tbody>
        <?php if ($recent_users_result->num_rows > 0): ?>
            <?php while ($user = $recent_users_result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $user['user_id']; ?></td>
                    <td><?php echo htmlspecialchars($user['user_name']); ?></td>
                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                    <td><?php echo $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></td>
                    <!-- <td>
                        <a href="admin_users.php?action=edit&id=<?php echo $user['user_id']; ?>" style="color: #00205b; margin-right: 10px;">Edit</a>
                        <a href="admin_users.php?action=delete&id=<?php echo $user['user_id']; ?>" style="color: #f44336;" onclick="return confirm('Are you sure you want to delete this user?')">Delete</a>
                    </td> -->
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="5" style="text-align: center;">No users found</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php include 'admin_footer.php'; ?>