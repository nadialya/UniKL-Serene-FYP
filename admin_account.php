<?php
// Include the admin header (includes topnav and sidebar)
include 'admin_header.php';

// Function to fetch admin data
function fetchAdminData($conn, $admin_id)
{
    $sql = "SELECT user_name, email, password, last_login, profile_picture FROM users WHERE user_id = ? AND role = 'admin'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Load admin info
$admin_id = $_SESSION['admin_id'];
$admin = fetchAdminData($conn, $admin_id);
$last_login = !empty($admin['last_login']) ? date("F j, Y, g:i a", strtotime($admin['last_login'])) : 'No login record available';

// Initialize message variables
$message = '';
$message_class = '';

require 'cloudinary_config.php';

use Cloudinary\Api\Upload\UploadApi;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Profile picture upload
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        try {
            $file_temp_path = $_FILES['profile_picture']['tmp_name'];
            $uploadApi = new UploadApi();
            $upload_result = $uploadApi->upload($file_temp_path, [
                'folder' => 'unikl_admin_pictures'
            ]);

            if (isset($upload_result['secure_url'])) {
                $image_url = $upload_result['secure_url'];

                $update_sql = "UPDATE users SET profile_picture = ? WHERE user_id = ?";
                $stmt = $conn->prepare($update_sql);
                $stmt->bind_param("si", $image_url, $admin_id);
                $stmt->execute();

                $message = "Profile picture updated successfully!";
                $message_class = "success";
                $admin['profile_picture'] = $image_url;
            }
        } catch (Exception $e) {
            $message = "Upload failed: " . $e->getMessage();
            $message_class = "error";
        }
    }

    // Remove profile photo
    if (isset($_POST['remove_photo'])) {
        $default_picture = null;
        $update_picture_sql = "UPDATE users SET profile_picture = ? WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_picture_sql);
        $update_stmt->bind_param("si", $default_picture, $admin_id);
        if ($update_stmt->execute()) {
            $message = "Profile picture removed successfully!";
            $message_class = "success";
            $admin['profile_picture'] = null;
        } else {
            $message = "Failed to remove profile picture.";
            $message_class = "error";
        }
    }

    // Update username
    if (isset($_POST['update_username']) && !empty($_POST['user_name'])) {
        $new_user_name = $_POST['user_name'];
        $update_sql = "UPDATE users SET user_name = ? WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $new_user_name, $admin_id);
        if ($update_stmt->execute()) {
            $_SESSION['admin_name'] = $new_user_name;
            $message = "Username updated successfully!";
            $message_class = "success";
            $admin['user_name'] = $new_user_name;
        } else {
            $message = "Failed to update username.";
            $message_class = "error";
        }
    }

    // Update email
    if (isset($_POST['update_email']) && !empty($_POST['email'])) {
        $new_email = $_POST['email'];
        $update_sql = "UPDATE users SET email = ? WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $new_email, $admin_id);
        if ($update_stmt->execute()) {
            $message = "Email updated successfully!";
            $message_class = "success";
            $admin['email'] = $new_email;
        } else {
            $message = "Failed to update email.";
            $message_class = "error";
        }
    }

    // Update password
    if (isset($_POST['update_password']) && !empty($_POST['current_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $current_incorrect = !password_verify($current_password, $admin['password']);
        $passwords_mismatch = ($new_password !== $confirm_password);

        if ($current_incorrect && $passwords_mismatch) {
            $message = 'Current password is incorrect and new and confirmation password do not match.';
            $message_class = "error";
        } elseif ($current_incorrect) {
            $message = 'Current password is incorrect.';
            $message_class = "error";
        } elseif ($passwords_mismatch) {
            $message = 'New password and confirmation do not match.';
            $message_class = "error";
        } elseif (empty($new_password)) {
            $message = 'New password cannot be empty.';
            $message_class = "error";
        } else {
            $hashed_new_password = password_hash($new_password, PASSWORD_BCRYPT);
            $update_sql = "UPDATE users SET password = ? WHERE user_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("si", $hashed_new_password, $admin_id);
            if ($update_stmt->execute()) {
                $message = 'Password updated successfully!';
                $message_class = "success";
            } else {
                $message = 'Failed to update password.';
                $message_class = "error";
            }
        }
    }
}
?>

<style>
    .section-title {
        font-size: 24px;
        color: #00205b;
        margin-top: 20px;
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

    .form-container {
        background-color: white;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        padding: 20px;
        margin: 60px auto;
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

    .btn-danger {
        background-color: #dc3545;
        color: white;
    }

    .btn-danger:hover {
        background-color: #bd2130;
    }

    .profile-picture-container {
        text-align: center;
        margin-bottom: 20px;
    }

    .profile-picture {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #f0f0f0;
        margin-bottom: 15px;
    }

    .profile-actions {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin-top: 10px;
    }

    .toggle-password {
        position: absolute;
        right: 10px;
        top: 38px;
        cursor: pointer;
        color: #555;
    }

    .password-field {
        position: relative;
    }

    .modal-overlay {
        display: none;
        position: fixed;
        z-index: 999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        justify-content: center;
        align-items: center;
    }

    .modal-content {
        background: #fff;
        padding: 20px 30px;
        border-radius: 8px;
        text-align: center;
        width: 350px;
    }

    .modal-content h3 {
        color: #00205b;
        margin-bottom: 15px;
    }

    .modal-content button {
        margin: 8px 0;
        padding: 10px 15px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        width: 100%;
        font-size: 14px;
    }

    .modal-content button:hover {
        opacity: 0.9;
    }

    @media (max-width: 768px) {
        .form-row {
            flex-direction: column;
        }

        .form-row .form-group {
            width: 100%;
        }
    }
</style>

<h1 class="section-title">Account Settings</h1>

<?php if (!empty($message)): ?>
    <div class="message <?php echo $message_class; ?>">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- Profile Picture Section -->
<div class="form-container">
    <h2 class="form-title">Profile Picture</h2>

    <div class="profile-picture-container">
        <?php
        $profile_picture_url = !empty($admin['profile_picture']) ? $admin['profile_picture'] : 'images/admin_profile.png';
        ?>
        <img src="<?php echo htmlspecialchars($profile_picture_url); ?>" alt="Admin Profile" class="profile-picture">

        <div class="profile-actions">
            <button type="button" class="btn btn-primary" onclick="showProfileOptions()">Change Photo</button>
        </div>
    </div>

    <!-- Modal for photo options -->
    <form id="profile-picture-form" method="POST" enctype="multipart/form-data">
        <input type="file" id="profile-picture" name="profile_picture" accept="image/*" style="display:none;" onchange="document.getElementById('profile-picture-form').submit();">

        <div id="profile-options-modal" class="modal-overlay">
            <div class="modal-content">
                <h3>Change Profile Picture</h3>
                <button type="button" onclick="triggerFileInput()">Choose from Library</button>
                <button type="submit" name="remove_photo" style="background-color: #dc3545; color: white;">Remove Current Photo</button>
                <button type="button" onclick="hideProfileOptions()">Cancel</button>
            </div>
        </div>
    </form>
</div>

<!-- Username Section -->
<div class="form-container">
    <h2 class="form-title">Username</h2>
    <form action="admin_account.php" method="post">
        <div class="form-group">
            <label for="user_name">Username</label>
            <input type="text" id="user_name" name="user_name" value="<?php echo htmlspecialchars($admin['user_name']); ?>" required>
        </div>
        <button type="submit" name="update_username" class="btn btn-primary">Update Username</button>
    </form>
</div>

<!-- Email Section -->
<div class="form-container">
    <h2 class="form-title">Email Address</h2>
    <form action="admin_account.php" method="post">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($admin['email']); ?>" required>
        </div>
        <button type="submit" name="update_email" class="btn btn-primary">Update Email</button>
    </form>
</div>

<!-- Password Section -->
<div class="form-container">
    <h2 class="form-title">Change Password</h2>
    <form action="admin_account.php" method="post">
        <div class="form-group password-field">
            <label for="current_password">Current Password</label>
            <input type="password" id="current_password" name="current_password" required>
            <i class="fa-solid fa-eye-slash toggle-password" data-target="current_password"></i>
        </div>
        <div class="form-row">
            <div class="form-group password-field">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" required>
                <i class="fa-solid fa-eye-slash toggle-password" data-target="new_password"></i>
            </div>
            <div class="form-group password-field">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
                <i class="fa-solid fa-eye-slash toggle-password" data-target="confirm_password"></i>
            </div>
        </div>
        <button type="submit" name="update_password" class="btn btn-primary">Update Password</button>
    </form>
</div>

<!-- Last Login Information -->
<div class="form-container">
    <h2 class="form-title">Account Information</h2>
    <p><strong>Last Login:</strong> <?php echo htmlspecialchars($last_login); ?></p>
</div>

<!-- Delete Account Section -->
<div class="form-container">
    <h2 class="form-title">Delete Account</h2>
    <p>Once you delete your account, there is no going back. Please be certain.</p>
    <button type="button" onclick="showDeleteConfirmation()" class="btn btn-danger">Delete Account</button>

    <!-- Delete confirmation modal -->
    <div id="delete-modal" class="modal-overlay">
        <div class="modal-content">
            <h3>Delete Account</h3>
            <p>Are you sure you want to delete your account? This action cannot be undone.</p>
            <form action="admin_account.php" method="post">
                <button type="submit" name="delete_account" style="background-color: #dc3545; color: white;">Yes, Delete</button>
                <button type="button" onclick="hideDeleteModal()" style="background-color: #f5f5f5; color: #333;">Cancel</button>
            </form>
        </div>
    </div>
</div>

<script>
    // Profile picture functions
    function showProfileOptions() {
        document.getElementById("profile-options-modal").style.display = "flex";
    }

    function hideProfileOptions() {
        document.getElementById("profile-options-modal").style.display = "none";
    }

    function triggerFileInput() {
        hideProfileOptions();
        const input = document.getElementById("profile-picture");
        input.removeAttribute("capture");
        input.click();
    }

    function triggerCamera() {
        hideProfileOptions();
        const input = document.getElementById("profile-picture");
        input.setAttribute("capture", "environment");
        input.click();
    }

    // Delete account modal
    function showDeleteConfirmation() {
        document.getElementById("delete-modal").style.display = "flex";
    }

    function hideDeleteModal() {
        document.getElementById("delete-modal").style.display = "none";
    }

    // Toggle password visibility
    document.addEventListener('DOMContentLoaded', function() {
        const toggleButtons = document.querySelectorAll('.toggle-password');
        toggleButtons.forEach(button => {
            button.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const passwordInput = document.getElementById(targetId);

                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    this.classList.remove('fa-eye-slash');
                    this.classList.add('fa-eye');
                } else {
                    passwordInput.type = 'password';
                    this.classList.remove('fa-eye');
                    this.classList.add('fa-eye-slash');
                }
            });
        });
    });
</script>

<?php include 'admin_footer.php'; ?>