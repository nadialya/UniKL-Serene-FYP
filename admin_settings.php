<?php
ob_start();  // start output buffering to allow header redirects after includes

// Include admin header which handles authentication and session
include 'admin_header.php';

// Function to fetch admin data
function fetchAdminData($conn, $admin_id) {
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

                $_SESSION['popup_message'] = "Profile picture updated successfully!";
                header("Location: admin_account.php");
                exit();
            }
        } catch (Exception $e) {
            $_SESSION['popup_message'] = "Upload failed: " . $e->getMessage();
            header("Location: admin_account.php");
            exit();
        }
    }

    // Remove profile photo
    if (isset($_POST['remove_photo'])) {
        $default_picture = null;
        $update_picture_sql = "UPDATE users SET profile_picture = ? WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_picture_sql);
        $update_stmt->bind_param("si", $default_picture, $admin_id);
        $update_stmt->execute();

        $_SESSION['popup_message'] = "Profile picture removed successfully!";
        header("Location: admin_account.php");
        exit();
    }

    // Update username
    if (isset($_POST['user_name']) && !empty($_POST['user_name'])) {
        $new_user_name = $_POST['user_name'];
        $update_sql = "UPDATE users SET user_name = ? WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $new_user_name, $admin_id);
        $update_stmt->execute();

        $_SESSION['admin_name'] = $new_user_name;
        $_SESSION['popup_message'] = "Username updated successfully!";
        header("Location: admin_account.php");
        exit();
    }

    // Update email
    if (isset($_POST['email']) && !empty($_POST['email'])) {
        $new_email = $_POST['email'];
        $update_sql = "UPDATE users SET email = ? WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $new_email, $admin_id);
        $update_stmt->execute();

        $_SESSION['popup_message'] = "Email updated successfully!";
        header("Location: admin_account.php");
        exit();
    }

    // Update password
    if (isset($_POST['current_password']) && !empty($_POST['current_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $current_incorrect = !password_verify($current_password, $admin['password']);
        $passwords_mismatch = ($new_password !== $confirm_password);

        if ($current_incorrect && $passwords_mismatch) {
            $_SESSION['popup_message'] = 'Current password is incorrect and new and confirmation password do not match.';
        } elseif ($current_incorrect) {
            $_SESSION['popup_message'] = 'Current password is incorrect.';
        } elseif ($passwords_mismatch) {
            $_SESSION['popup_message'] = 'New password and confirmation do not match.';
        } elseif (empty($new_password)) {
            $_SESSION['popup_message'] = 'New password cannot be empty.';
        } else {
            $hashed_new_password = password_hash($new_password, PASSWORD_BCRYPT);
            $update_sql = "UPDATE users SET password = ? WHERE user_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("si", $hashed_new_password, $admin_id);
            if ($update_stmt->execute()) {
                $_SESSION['popup_message'] = 'Password updated successfully!';
            } else {
                $_SESSION['popup_message'] = 'Failed to update password.';
            }
        }
        header("Location: ings.php");
        exit();
    }
}
?>

<?php if (isset($_SESSION['popup_message'])): ?>
    <script>
        alert("<?php echo addslashes($_SESSION['popup_message']); ?>");
    </script>
    <?php unset($_SESSION['popup_message']); ?>
<?php endif; ?>

<style>
    .settings-container {
        width: 100%;
        max-width: 800px;
        margin: 0 auto;
        background-color: #fff;
        border-radius: 12px;
        box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
        padding: 30px;
    }

    .section-title {
        font-size: 24px;
        color: rgb(79, 144, 214);
        margin-bottom: 20px;
    }

    .profile-section {
        margin-bottom: 20px;
    }

    .profile-item {
        margin-bottom: 15px;
    }

    .profile-item label {
        font-weight: bold;
        display: block;
        margin-bottom: 5px;
        color: #555;
    }

    .profile-item span,
    .profile-item input {
        display: block;
        width: 590px;
        max-width: 100%;
        padding: 10px;
        font-size: 16px;
        border: 1px solid #ccc;
        border-radius: 6px;
        background-color: #f9f9f9;
    }

    .hide-input {
        display: none !important;
    }

    .button-group {
        display: flex;
        justify-content: space-between;
        margin-top: 10px;
    }

    .button-group button {
        padding: 10px 20px;
        font-size: 14px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        background-color: rgb(236, 240, 245);
        color: #0056b3;
    }

    .button-group button:hover {
        background-color: rgb(188, 188, 189);
    }

    .profile-picture-container {
        text-align: center;
        margin-bottom: 25px;
    }

    .profile-picture {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #ccc;
        margin-bottom: 15px;
    }

    .change-photo-btn {
        padding: 10px 20px;
        font-size: 14px;
        border: none;
        margin-left: 30px;
        margin-bottom: 20px;
        border-radius: 5px;
        cursor: pointer;
        background-color: #007BFF;
        color: #fff;
        transition: background-color 0.3s ease;
    }

    .change-photo-btn:hover {
        background-color: #0056b3;
    }

    .delete-btn {
        margin-top: 20px;
        text-align: center;
    }

    .delete-btn button {
        padding: 10px 20px;
        font-size: 14px;
        border: none;
        margin-bottom: 20px;
        border-radius: 5px;
        cursor: pointer;
        background-color: rgb(212, 44, 44);
        color: #fff;
    }

    .delete-btn button:hover {
        background-color: rgb(117, 31, 28);
    }

    .input-boxes {
        margin-top: 10px;
    }

    .input-boxes label {
        display: block;
        margin-bottom: 5px;
    }

    .password-wrapper {
        position: relative;
        display: flex;
        align-items: center;
        margin-bottom: 15px;
    }

    .password-wrapper input {
        width: 100%;
        padding: 10px;
        padding-right: 40px;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 16px;
        background-color: #f9f9f9;
    }

    .toggle-password {
        position: absolute;
        right: 10px;
        cursor: pointer;
        color: #555;
        font-size: 16px;
    }

    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
        padding: 10px;
        border-radius: 5px;
        margin-bottom: 15px;
        font-weight: 600;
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
</style>

<h1 class="section-title">Details Account</h1>

<div class="settings-container">
    <!-- Profile Picture Section -->
    <form id="profile-picture-form" method="POST" enctype="multipart/form-data">
        <div class="profile-picture-container">
            <?php
            $profile_picture_url = !empty($admin['profile_picture']) ? $admin['profile_picture'] : 'images/admin_profile.png';
            ?>
            <img src="<?php echo htmlspecialchars($profile_picture_url); ?>" alt="Admin Profile" class="profile-picture">
            <input type="file" id="profile-picture" name="profile_picture" accept="image/*" style="display:none;" onchange="document.getElementById('profile-picture-form').submit();">
            <button type="button" class="change-photo-btn" onclick="showProfileOptions()">Change Photo</button>
            <div id="profile-options-modal" class="modal-overlay">
                <div class="modal-content">
                    <h3>Change Profile Picture</h3><br>
                    <button type="button" onclick="triggerFileInput()">Choose from Library</button>
                    <button type="button" onclick="triggerCamera()">Take Photo</button>
                    <button type="submit" name="remove_photo" style="background-color: red; color: white;">Remove Current Photo</button>
                    <button type="button" onclick="hideProfileOptions()">Cancel</button>
                </div>
            </div>
        </div>
    </form>

    <!-- Username Section -->
    <form id="user-name-form" method="POST">
        <div class="profile-section">
            <div class="profile-item">
                <label for="user-name">User Name</label>
                <span id="user-name-span"><?php echo htmlspecialchars($admin['user_name']); ?></span>
                <input id="user-name-input" name="user_name" type="text" value="<?php echo htmlspecialchars($admin['user_name']); ?>" class="hide-input">
            </div>
            <div class="button-group">
                <button id="user-name-edit-btn" onclick="toggleEdit('user-name')" type="button">Edit</button>
                <button id="user-name-save-btn" onclick="saveChanges('user-name', 'user-name-form')" type="button" style="display:none;">Save</button>
                <button id="user-name-cancel-btn" onclick="cancelEdit('user-name')" type="button" style="display:none;">Cancel</button>
            </div>
        </div>
    </form>

    <!-- Email Section -->
    <form id="email-form" method="POST">
        <div class="profile-section">
            <div class="profile-item">
                <label for="email">Email</label>
                <span id="email-span"><?php echo htmlspecialchars($admin['email']); ?></span>
                <input id="email-input" name="email" type="email" value="<?php echo htmlspecialchars($admin['email']); ?>" class="hide-input">
            </div>
            <div class="button-group">
                <button id="email-edit-btn" onclick="toggleEdit('email')" type="button">Edit</button>
                <button id="email-save-btn" onclick="saveChanges('email', 'email-form')" type="button" style="display:none;">Save</button>
                <button id="email-cancel-btn" onclick="cancelEdit('email')" type="button" style="display:none;">Cancel</button>
            </div>
        </div>
    </form>

    <!-- Password Section -->
    <form id="password-form" method="POST">
        <div class="profile-section">
            <div class="profile-item">
                <label for="password">Password</label>
                <span id="password-span">*******</span>
                <div class="input-boxes" style="display: none; margin-top: 10px;">
                    <label for="current-password">Current Password</label>
                    <div class="password-wrapper">
                        <input id="current-password" name="current_password" type="password" placeholder="Enter current password" required>
                        <i class="fa-solid fa-eye-slash toggle-password" data-target="current-password"></i>
                    </div>
                    <label for="new-password">New Password</label>
                    <div class="password-wrapper">
                        <input id="new-password" name="new_password" type="password" placeholder="Enter new password" required>
                        <i class="fa-solid fa-eye-slash toggle-password" data-target="new-password"></i>
                    </div>
                    <label for="confirm-password">Confirm Password</label>
                    <div class="password-wrapper">
                        <input id="confirm-password" name="confirm_password" type="password" placeholder="Confirm new password" required>
                        <i class="fa-solid fa-eye-slash toggle-password" data-target="confirm-password"></i>
                    </div>
                </div>
            </div>
            <div class="button-group">
                <button id="password-edit-btn" onclick="toggleEditPassword()" type="button">Edit</button>
                <button id="password-save-btn" onclick="saveChanges('password', 'password-form')" type="button" style="display: none;">Save</button>
                <button id="password-cancel-btn" onclick="cancelEditPassword()" type="button" style="display: none;">Cancel</button>
            </div>
        </div>
    </form>

    <!-- Last Login Section -->
    <div class="profile-section">
        <div class="profile-item">
            <label>Last Login</label>
            <span><?php echo htmlspecialchars($last_login); ?></span>
        </div>
    </div>

    <!-- Delete Account Section -->
    <form id="delete-account-form" method="POST">
        <div class="delete-btn">
            <button type="button" onclick="showDeleteConfirmation()">Delete Account</button>
        </div>
    </form>
    <div id="delete-modal" class="modal-overlay">
        <div class="modal-content">
            <p>Are you sure you want to delete your account? This action cannot be undone.</p>
            <div style="display: flex; justify-content: space-around; gap: 10px;">
                <button onclick="confirmDelete()" style="background-color: #d9534f; color: #fff;">Yes, Delete</button>
                <button onclick="closeModal()" style="background-color: #f5f5f5; color: #333;">Cancel</button>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleEdit(section) {
        const input = document.getElementById(section + '-input');
        const span = document.getElementById(section + '-span');
        const editBtn = document.getElementById(section + '-edit-btn');
        const saveBtn = document.getElementById(section + '-save-btn');
        const cancelBtn = document.getElementById(section + '-cancel-btn');

        input.classList.remove('hide-input');
        span.style.display = 'none';
        editBtn.style.display = 'none';
        saveBtn.style.display = 'inline-block';
        cancelBtn.style.display = 'inline-block';
    }

    function cancelEdit(section) {
        const input = document.getElementById(section + '-input');
        const span = document.getElementById(section + '-span');
        const editBtn = document.getElementById(section + '-edit-btn');
        const saveBtn = document.getElementById(section + '-save-btn');
        const cancelBtn = document.getElementById(section + '-cancel-btn');

        input.classList.add('hide-input');
        span.style.display = 'block';
        editBtn.style.display = 'inline-block';
        saveBtn.style.display = 'none';
        cancelBtn.style.display = 'none';
    }

    function toggleEditPassword() {
        document.querySelector('.input-boxes').style.display = 'block';
        document.getElementById('password-edit-btn').style.display = 'none';
        document.getElementById('password-save-btn').style.display = 'inline-block';
        document.getElementById('password-cancel-btn').style.display = 'inline-block';
    }

    function cancelEditPassword() {
        document.querySelector('.input-boxes').style.display = 'none';
        document.getElementById('current-password').value = '';
        document.getElementById('new-password').value = '';
        document.getElementById('confirm-password').value = '';
        document.getElementById('password-edit-btn').style.display = 'inline-block';
        document.getElementById('password-save-btn').style.display = 'none';
        document.getElementById('password-cancel-btn').style.display = 'none';
    }

    // Toggle password visibility
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.toggle-password').forEach(icon => {
            icon.addEventListener('click', () => {
                const inputId = icon.getAttribute('data-target');
                const input = document.getElementById(inputId);

                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                }
            });
        });
    });

    function saveChanges(section, formId) {
        if (section === 'password') {
            const currentPassword = document.getElementById('current-password').value.trim();
            const newPassword = document.getElementById('new-password').value.trim();
            const confirmPassword = document.getElementById('confirm-password').value.trim();

            if (!currentPassword || !newPassword || !confirmPassword) {
                alert("All password fields are required.");
                return;
            }

            if (newPassword !== confirmPassword) {
                alert("New password and confirmation do not match.");
                return;
            }
        }

        document.getElementById(formId).submit();
    }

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

    function showDeleteConfirmation() {
        document.getElementById('delete-modal').style.display = 'flex';
    }

    function closeModal() {
        document.getElementById('delete-modal').style.display = 'none';
    }

    function confirmDelete() {
        // Submit the delete account form (implement deletion logic as needed)
        document.getElementById('delete-account-form').submit();
    }
</script>

<?php include 'admin_footer.php'; ?>
