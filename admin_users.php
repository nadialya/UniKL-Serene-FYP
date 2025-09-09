<?php
// Include the admin header (includes topnav and sidebar)
include 'admin_header.php';

// Initialize variables
$message = '';
$message_class = '';
$edit_user = null;

// Handle user actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];

    // Delete user
    if ($action === 'delete' && isset($_GET['id'])) {
        $user_id = $_GET['id'];

        // Start a transaction to ensure all deletions happen successfully or not at all
        $conn->begin_transaction();

        try {
            // First handle comment replies - delete all replies to user's comments
            // This fixes the foreign key constraint issue
            $comment_ids_query = "SELECT comment_id FROM comments WHERE user_id = ?";
            $comment_ids_stmt = $conn->prepare($comment_ids_query);
            $comment_ids_stmt->bind_param("i", $user_id);
            $comment_ids_stmt->execute();
            $comment_ids_result = $comment_ids_stmt->get_result();

            // If user has comments with replies, delete those replies first
            if ($comment_ids_result->num_rows > 0) {
                $comment_ids = [];
                while ($row = $comment_ids_result->fetch_assoc()) {
                    $comment_ids[] = $row['comment_id'];
                }

                if (!empty($comment_ids)) {
                    $placeholders = str_repeat('?,', count($comment_ids) - 1) . '?';
                    $delete_replies_query = "DELETE FROM comment_replies WHERE comment_id IN ($placeholders)";
                    $delete_replies_stmt = $conn->prepare($delete_replies_query);

                    // Create the type string for bind_param (all integers)
                    $types = str_repeat('i', count($comment_ids));

                    // Use call_user_func_array to bind the parameters dynamically
                    $bind_params = array_merge([$delete_replies_stmt, $types], $comment_ids);
                    call_user_func_array('mysqli_stmt_bind_param', $bind_params);

                    $delete_replies_stmt->execute();
                    $delete_replies_stmt->close();
                }
            }
            $comment_ids_stmt->close();

            // Also delete the user's own replies to other comments
            $user_replies_query = "DELETE FROM comment_replies WHERE user_id = ?";
            $user_replies_stmt = $conn->prepare($user_replies_query);
            $user_replies_stmt->bind_param("i", $user_id);
            $user_replies_stmt->execute();
            $user_replies_stmt->close();

            // Handle reports
            $reports_query = "DELETE FROM reports WHERE reporter_id = ?";
            $reports_stmt = $conn->prepare($reports_query);
            $reports_stmt->bind_param("i", $user_id);
            $reports_stmt->execute();
            $reports_stmt->close();

            $reported_query = "DELETE FROM reports WHERE reported_user_id = ?";
            $reported_stmt = $conn->prepare($reported_query);
            $reported_stmt->bind_param("i", $user_id);
            $reported_stmt->execute();
            $reported_stmt->close();

            // Delete from tables that directly use user_id
            $user_tables = [
                'comments',
                'notifications',
                'sell_form',
                'buy_form',
                'exchange_form',
                'housing_form',
                'lost_items'
            ];

            // Note: comment_replies already handled above

            foreach ($user_tables as $table) {
                $delete_query = "DELETE FROM $table WHERE user_id = ?";
                $delete_stmt = $conn->prepare($delete_query);
                $delete_stmt->bind_param("i", $user_id);
                $delete_stmt->execute();
                $delete_stmt->close();
            }

            // Finally delete the user account
            $delete_user_query = "DELETE FROM users WHERE user_id = ?";
            $delete_user_stmt = $conn->prepare($delete_user_query);
            $delete_user_stmt->bind_param("i", $user_id);
            $delete_user_stmt->execute();
            $delete_user_stmt->close();

            // If everything went well, commit the transaction
            $conn->commit();

            $message = "User deleted successfully!";
            $message_class = "success";
        } catch (Exception $e) {
            // Something went wrong, rollback the transaction
            $conn->rollback();
            $message = "Error deleting user: " . $e->getMessage();
            $message_class = "error";
        }
    }

    // Edit user - load user data
    if ($action === 'edit' && isset($_GET['id'])) {
        $user_id = $_GET['id'];
        $edit_query = "SELECT * FROM users WHERE user_id = ?";
        $edit_stmt = $conn->prepare($edit_query);
        $edit_stmt->bind_param('i', $user_id);
        $edit_stmt->execute();
        $result = $edit_stmt->get_result();

        if ($result->num_rows === 1) {
            $edit_user = $result->fetch_assoc();
        }
    }

    // Change user status
    if (($action === 'suspend' || $action === 'activate' || $action === 'ban') && isset($_GET['id'])) {
        $user_id = $_GET['id'];
        $new_status = $action === 'activate' ? 'active' : ($action === 'ban' ? 'banned' : 'suspended');

        $status_query = "UPDATE users SET status = ? WHERE user_id = ?";
        $status_stmt = $conn->prepare($status_query);
        $status_stmt->bind_param('si', $new_status, $user_id);

        if ($status_stmt->execute()) {
            $message = "User status updated to " . ucfirst($new_status) . " successfully!";
            $message_class = "success";
        } else {
            $message = "Error updating user status: " . $conn->error;
            $message_class = "error";
        }
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update user
    if (isset($_POST['update_user'])) {
        $user_id = $_POST['user_id'];
        $user_name = $_POST['user_name'];
        $email = $_POST['email'];
        $role = $_POST['role'];
        $status = $_POST['status'];

        $update_query = "UPDATE users SET user_name = ?, email = ?, role = ?, status = ? WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param('ssssi', $user_name, $email, $role, $status, $user_id);

        if ($update_stmt->execute()) {
            $message = "User updated successfully!";
            $message_class = "success";
            // Reset edit_user to null to close the edit form
            $edit_user = null;
        } else {
            $message = "Error updating user: " . $conn->error;
            $message_class = "error";
        }
    }

    // Add new user
    if (isset($_POST['add_user'])) {
        $user_name = $_POST['user_name'];
        $email = $_POST['email'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = $_POST['role'];
        $status = $_POST['status'];

        // Check if email already exists
        $check_query = "SELECT * FROM users WHERE email = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param('s', $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $message = "Email already exists!";
            $message_class = "error";
        } else {
            $add_query = "INSERT INTO users (user_name, email, password, role, status) VALUES (?, ?, ?, ?, ?)";
            $add_stmt = $conn->prepare($add_query);
            $add_stmt->bind_param('sssss', $user_name, $email, $password, $role, $status);

            if ($add_stmt->execute()) {
                $message = "User added successfully!";
                $message_class = "success";
            } else {
                $message = "Error adding user: " . $conn->error;
                $message_class = "error";
            }
        }
    }
}

// Get all users for the table with report counts
$users_query = "SELECT u.*, 
                (SELECT COUNT(*) FROM reports WHERE reported_user_id = u.user_id) AS report_count 
                FROM users u ORDER BY u.user_id DESC";
$users_result = $conn->query($users_query);
?>

<style>
    .section-title {
        font-size: 24px;
        color: #00205b;
        margin-top: 36px;
        margin-bottom: 20px;
    }

    .message {
        padding: 10px 15px;
        border-radius: 5px;
        margin-bottom: 20px;
    }

    .success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .user-table {
        width: 100%;
        border-collapse: collapse;
        background-color: white;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
    }

    .user-table th,
    .user-table td {
        padding: 12px 15px;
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

    .action-link {
        margin-right: 10px;
        text-decoration: none;
    }

    .edit-link {
        color: #00205b;
    }

    .delete-link {
        color: #f44336;
    }

    .form-container {
        background-color: white;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        padding: 20px;
        margin-top: 20px;
        margin-bottom: 30px;
        width: 100%;
    }

    .form-title {
        font-size: 20px;
        color: #00205b;
        margin-bottom: 15px;
    }

    .form-group {
        margin-bottom: 15px;
    }

    .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: bold;
    }

    .form-group input,
    .form-group select {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        box-sizing: border-box;
    }

    .form-row {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
    }

    .form-row .form-group {
        flex: 1;
        min-width: 200px;
    }

    .btn {
        padding: 10px 15px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 16px;
        transition: background-color 0.3s;
    }

    .btn-primary {
        background-color: #00205b;
        color: white;
    }

    .btn-primary:hover {
        background-color: #f29900;
    }

    .btn-secondary {
        background-color: #6c757d;
        color: white;
    }

    .btn-secondary:hover {
        background-color: #5a6268;
    }

    .search-container {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
        width: 100%;
    }

    .search-input {
        flex: 1;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }

    .search-btn {
        padding: 10px 15px;
        background-color: #00205b;
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
    }

    .status-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: bold;
        text-align: center;
    }

    .status-active {
        background-color: #2ecc71;
        color: white;
    }

    .status-suspended {
        background-color: #f39c12;
        color: white;
    }

    .status-banned {
        background-color: #e74c3c;
        color: white;
    }

    .action-button {
        display: inline-block;
        padding: 5px 10px;
        margin-right: 5px;
        border-radius: 4px;
        font-size: 12px;
        text-decoration: none;
        color: white;
        cursor: pointer;
    }

    .action-edit {
        background-color: #00205b;
    }

    .action-delete {
        background-color: #e74c3c;
    }

    .action-suspend {
        background-color: #f39c12;
    }

    .action-activate {
        background-color: #2ecc71;
    }

    .action-ban {
        background-color: #c0392b;
    }

    .user-profile-image {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
    }

    .status-filter {
        display: flex;
        margin-bottom: 20px;
        gap: 10px;
    }

    .filter-button {
        padding: 8px 16px;
        background-color: #f1f1f1;
        border: none;
        border-radius: 4px;
        cursor: pointer;
    }

    .filter-button.active {
        background-color: #00205b;
        color: white;
    }

    .high-reports {
        color: #e74c3c;
        font-weight: bold;
    }

    .view-reports {
        color: #3498db;
        margin-left: 5px;
        text-decoration: none;
        font-size: 12px;
    }

    .view-reports:hover {
        text-decoration: underline;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .form-row {
            flex-direction: column;
        }

        .form-row .form-group {
            width: 100%;
        }
    }
</style>

<h1 class="section-title">Manage Users</h1>

<?php if (!empty($message)): ?>
    <div class="message <?php echo $message_class; ?>">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- Add User Form -->
<div class="form-container">
    <h2 class="form-title">Add New User</h2>
    <form action="admin_users.php" method="post">
        <div class="form-row">
            <div class="form-group">
                <label for="user_name">Name</label>
                <input type="text" id="user_name" name="user_name" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="role">Role</label>
                <select id="role" name="role">
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active">Active</option>
                    <option value="suspended">Suspended</option>
                    <option value="banned">Banned</option>
                </select>
            </div>
        </div>
        <button type="submit" name="add_user" class="btn btn-primary">Add User</button>
    </form>
</div>

<!-- Edit User Form (displays only when editing) -->
<?php if ($edit_user): ?>
    <div class="form-container">
        <h2 class="form-title">Edit User</h2>
        <form action="admin_users.php" method="post">
            <input type="hidden" name="user_id" value="<?php echo $edit_user['user_id']; ?>">
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_user_name">Name</label>
                    <input type="text" id="edit_user_name" name="user_name" value="<?php echo htmlspecialchars($edit_user['user_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="edit_email">Email</label>
                    <input type="email" id="edit_email" name="email" value="<?php echo htmlspecialchars($edit_user['email']); ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_role">Role</label>
                    <select id="edit_role" name="role">
                        <option value="user" <?php echo ($edit_user['role'] === 'user') ? 'selected' : ''; ?>>User</option>
                        <option value="admin" <?php echo ($edit_user['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_status">Status</label>
                    <select id="edit_status" name="status">
                        <option value="active" <?php echo ($edit_user['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="suspended" <?php echo ($edit_user['status'] === 'suspended') ? 'selected' : ''; ?>>Suspended</option>
                        <option value="banned" <?php echo ($edit_user['status'] === 'banned') ? 'selected' : ''; ?>>Banned</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <p><strong>Last Login:</strong> <?php echo $edit_user['last_login'] ? date('M d, Y H:i', strtotime($edit_user['last_login'])) : 'Never'; ?></p>
            </div>
            <div class="form-row">
                <button type="submit" name="update_user" class="btn btn-primary">Update User</button>
                <a href="admin_users.php" class="btn btn-secondary" style="display: inline-block; text-decoration: none; text-align: center;">Cancel</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- Search Bar -->
<div class="search-container">
    <input type="text" id="searchInput" class="search-input" placeholder="Search by name or email...">
    <button onclick="searchUsers()" class="search-btn">Search</button>
</div>

<!-- Status Filter -->
<div class="status-filter">
    <button class="filter-button active" onclick="filterUsers('all')">All</button>
    <button class="filter-button" onclick="filterUsers('active')">Active</button>
    <button class="filter-button" onclick="filterUsers('suspended')">Suspended</button>
    <button class="filter-button" onclick="filterUsers('banned')">Banned</button>
</div>

<!-- Users Table -->
<table class="user-table" id="userTable">
    <thead>
        <tr>
            <th>ID</th>
            <th>Profile</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Reports</th>
            <th>Last Login</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($users_result->num_rows > 0): ?>
            <?php while ($user = $users_result->fetch_assoc()): ?>
                <tr data-status="<?php echo $user['status']; ?>">
                    <td><?php echo $user['user_id']; ?></td>
                    <td>
                        <?php
                        $profile_pic = !empty($user['profile_picture']) ? $user['profile_picture'] : 'images/default-profile.png';
                        echo '<img src="' . htmlspecialchars($profile_pic) . '" alt="Profile" class="user-profile-image">';
                        ?>
                    </td>
                    <td><?php echo htmlspecialchars($user['user_name']); ?></td>
                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                    <td><?php echo htmlspecialchars($user['role'] ?? 'user'); ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $user['status']; ?>">
                            <?php echo ucfirst($user['status']); ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($user['report_count'] > 0): ?>
                            <span class="<?php echo $user['report_count'] > 2 ? 'high-reports' : ''; ?>">
                                <?php echo $user['report_count']; ?> report(s)
                                <!-- <?php if ($user['report_count'] > 0): ?>
                                    <a href="admin_reports.php?user_id=<?php echo $user['user_id']; ?>" class="view-reports">View</a>
                                <?php endif; ?> -->
                            </span>
                        <?php else: ?>
                            <span>0 reports</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></td>
                    <td>
                        <a href="admin_users.php?action=edit&id=<?php echo $user['user_id']; ?>" class="action-button action-edit">Edit</a>

                        <?php if ($user['status'] === 'active'): ?>
                            <a href="admin_users.php?action=suspend&id=<?php echo $user['user_id']; ?>" class="action-button action-suspend" onclick="return confirm('Are you sure you want to suspend this user?')">Suspend</a>
                        <?php elseif ($user['status'] === 'suspended'): ?>
                            <a href="admin_users.php?action=activate&id=<?php echo $user['user_id']; ?>" class="action-button action-activate">Activate</a>
                            <a href="admin_users.php?action=ban&id=<?php echo $user['user_id']; ?>" class="action-button action-ban" onclick="return confirm('Are you sure you want to ban this user?')">Ban</a>
                        <?php elseif ($user['status'] === 'banned'): ?>
                            <a href="admin_users.php?action=activate&id=<?php echo $user['user_id']; ?>" class="action-button action-activate">Activate</a>
                        <?php endif; ?>

                        <a href="admin_users.php?action=delete&id=<?php echo $user['user_id']; ?>" class="action-button action-delete" onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="8" style="text-align: center;">No users found</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<script>
    function searchUsers() {
        const input = document.getElementById('searchInput');
        const filter = input.value.toUpperCase();
        const table = document.getElementById('userTable');
        const tr = table.getElementsByTagName('tr');

        for (let i = 1; i < tr.length; i++) { // Start from 1 to skip the header
            const tdName = tr[i].getElementsByTagName('td')[2]; // Index 2 is the Name column
            const tdEmail = tr[i].getElementsByTagName('td')[3]; // Index 3 is the Email column

            if (tdName && tdEmail) {
                const nameValue = tdName.textContent || tdName.innerText;
                const emailValue = tdEmail.textContent || tdEmail.innerText;

                if (nameValue.toUpperCase().indexOf(filter) > -1 || emailValue.toUpperCase().indexOf(filter) > -1) {
                    tr[i].style.display = '';
                } else {
                    tr[i].style.display = 'none';
                }
            }
        }
    }

    function filterUsers(status) {
        const table = document.getElementById('userTable');
        const tr = table.getElementsByTagName('tr');

        // Update active button
        const buttons = document.querySelectorAll('.filter-button');
        buttons.forEach(button => {
            button.classList.remove('active');
            if (button.textContent.toLowerCase() === status || (status === 'all' && button.textContent === 'All')) {
                button.classList.add('active');
            }
        });

        // Filter rows
        for (let i = 1; i < tr.length; i++) { // Start from 1 to skip the header
            if (status === 'all') {
                tr[i].style.display = '';
            } else {
                const userStatus = tr[i].getAttribute('data-status');
                if (userStatus === status) {
                    tr[i].style.display = '';
                } else {
                    tr[i].style.display = 'none';
                }
            }
        }
    }
</script>

<?php include 'admin_footer.php'; ?>