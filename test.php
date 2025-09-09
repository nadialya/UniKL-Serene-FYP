<?php
// Start session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// DB connection
$user_id = $_SESSION['user_id'];
$conn = new mysqli("localhost", "root", "", "fyp");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to fetch user data
function fetchUserData($conn, $user_id)
{
    $sql = "SELECT user_name, email, password, last_login, profile_picture FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Load user info
$user = fetchUserData($conn, $user_id);
$last_login = !empty($user['last_login']) ? date("F j, Y, g:i a", strtotime($user['last_login'])) : 'No login record available';

require 'cloudinary_config.php';

use Cloudinary\Api\Upload\UploadApi;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        try {
            $file_temp_path = $_FILES['profile_picture']['tmp_name'];
            $uploadApi = new UploadApi();
            $upload_result = $uploadApi->upload($file_temp_path, [
                'folder' => 'unikl_profile_pictures'
            ]);

            if (isset($upload_result['secure_url'])) {
                $image_url = $upload_result['secure_url'];

                $update_sql = "UPDATE users SET profile_picture = ? WHERE user_id = ?";
                $stmt = $conn->prepare($update_sql);
                $stmt->bind_param("si", $image_url, $user_id);
                $stmt->execute();

                $_SESSION['popup_message'] = "Profile picture updated successfully!";
                header("Location: manage_acc.php");
                exit();
            }
        } catch (Exception $e) {
            $_SESSION['popup_message'] = "Upload failed: " . $e->getMessage();
            header("Location: manage_acc.php");
            exit();
        }
    }

    if (isset($_POST['remove_photo'])) {
        $default_picture = null;
        $update_picture_sql = "UPDATE users SET profile_picture = ? WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_picture_sql);
        $update_stmt->bind_param("si", $default_picture, $user_id);
        $update_stmt->execute();

        $_SESSION['popup_message'] = "Profile picture removed successfully!";
        header("Location: manage_acc.php");
        exit();
    }

    if (isset($_POST['user_name']) && !empty($_POST['user_name'])) {
        $new_user_name = $_POST['user_name'];
        $update_sql = "UPDATE users SET user_name = ? WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $new_user_name, $user_id);
        $update_stmt->execute();

        $_SESSION['user_name'] = $new_user_name;
        $_SESSION['popup_message'] = "Username updated successfully!";
        header("Location: manage_acc.php");
        exit();
    }

    if (isset($_POST['email']) && !empty($_POST['email'])) {
        $new_email = $_POST['email'];
        $update_sql = "UPDATE users SET email = ? WHERE user_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $new_email, $user_id);
        $update_stmt->execute();

        $_SESSION['popup_message'] = "Email updated successfully!";
        header("Location: profile.php");
        exit();
    }

    if (isset($_POST['current_password']) && !empty($_POST['current_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $current_incorrect = !password_verify($current_password, $user['password']);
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
            $update_stmt->bind_param("si", $hashed_new_password, $user_id);
            if ($update_stmt->execute()) {
                $_SESSION['popup_message'] = 'Password updated successfully!';
            } else {
                $_SESSION['popup_message'] = 'Failed to update password.';
            }
        }
        header("Location: manage_acc.php");
        exit();
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Item List - UniKL Serene</title>
    <style>
        /* Reset and global styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background-color: #f5f8fa;
            color: #333;
        }

        /* Sidebar Navigation */
        .content {
            margin-left: 250px;
            padding: 30px;
            flex: 1;
            background-color: #f5f8fa;
            margin-top: 5px;
            transition: margin-left 0.3s ease, width 0.3s ease;
        }

        .content.expanded {
            margin-left: 0;
            width: 100%;
        }

        .content-1 {
            width: 90%;
            max-width: 800px;
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
            padding: 50px 30px;
            transition: all 0.3s ease;
            margin-top: 5px;
        }

        h1 {
            margin-top: 20px;
            text-align: center;
            font-size: 28px;
            margin-bottom: 20px;
            color: rgb(79, 144, 214);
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
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 6px;
            background-color: #f9f9f9;

        }

        .profile-item input {
            display: none;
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

        .password-box span {
            display: block;
            font-size: 16px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            background-color: #f9f9f9;
            width: 100%;
        }

        .current-password-box input,
        .new-password-box input,
        .confirm-password-box input {
            display: block;
            width: 100%;
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 6px;
            background-color: #f9f9f9;
            margin-bottom: 10px;
        }

        .input-boxes {
            margin-top: 10px;
        }

        .input-boxes input {
            display: block;
            width: 100%;
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 6px;
            background-color: #f9f9f9;
            margin-bottom: 10px;
        }

        /* Modal Styling */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.4);
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background-color: #fff;
            border-radius: 10px;
            width: 400px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            margin: auto;
        }

        .modal-content p {
            margin-bottom: 20px;
            font-size: 16px;
            color: #333;
        }

        .modal-buttons {
            display: flex;
            justify-content: space-around;
            gap: 10px;
        }

        .modal-buttons button {
            padding: 10px 20px;
            font-size: 14px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .modal-buttons button:first-child {
            background-color: #d9534f;
            color: #fff;
        }

        .modal-buttons button:first-child:hover {
            background-color: #c9302c;
        }

        .modal-buttons button:last-child {
            background-color: #f5f5f5;
            color: #333;
        }

        .modal-buttons button:last-child:hover {
            background-color: #e2e2e2;
        }

        .profile-section img {
            display: block;
            margin-top: -20px;

        }

        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-wrapper input {
            width: 100%;
            padding: 10px;
            padding-right: 40px;
            box-sizing: border-box;
        }

        .password-wrapper .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #555;
            font-size: 16px;
        }

        .validation-error {
            color: red;
            font-size: 0.9em;
            margin-top: 5px;
        }

        .success-message {
            margin-top: 15px;
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #c3e6cb;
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
</head>

<body>
    <?php include 'headernmenu.php'; ?>

    <div class="content" id="content">
        <div class="content-1">
            <h1>Details Account</h1>
            <form id="profile-picture-form" method="POST" enctype="multipart/form-data">
                <div class="profile-section" style="text-align: center;">
                    <div class="profile-item">
                        <div style="margin-bottom: 15px;">
                            <?php
                            $profile_picture_url = !empty($user['profile_picture']) ? $user['profile_picture'] : 'images/profile.png';
                            ?>
                            <img src="<?php echo htmlspecialchars($profile_picture_url); ?>" alt="Profile Picture" style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 2px solid #ccc;">
                        </div>

                        <!-- Hidden file input (this will trigger when user chooses a file) -->
                        <input type="file" id="profile-picture" name="profile_picture" accept="image/*" style="display:none;" onchange="document.getElementById('profile-picture-form').submit();">
                    </div>

                    <!-- Trigger Button -->
                    <button type="button" class="change-photo-btn" onclick="showProfileOptions()">Change Photo</button>

                    <!-- Modal Menu -->
                    <div id="profile-options-modal" class="modal-overlay" style="display: none;">
                        <div class="modal-content">
                            <h3>Change Profile Picture</h3><br>
                            <button type="button" onclick="triggerFileInput()">Choose from Library</button>
                            <button type="button" onclick="triggerCamera()">Take Photo</button>
                            <button type="submit" name="remove_photo" style="background-color: red; color: white;">Remove Current Photo</button>
                            <button type="button" onclick="hideProfileOptions()">Cancel</button>
                        </div>
                    </div>

                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert-success"><?php echo $_SESSION['success_message']; ?></div>
                        <?php unset($_SESSION['success_message']); ?>
                    <?php endif; ?>
                </div>
            </form>


            <!-- Profile Section for User Name -->
            <form id="user-name-form" method="POST">
                <div class="profile-section">
                    <div class="profile-item">
                        <label for="user-name">User Name</label>
                        <span id="user-name-span"><?php echo htmlspecialchars($user['user_name']); ?></span>
                        <input id="user-name-input" name="user_name" type="text" value="<?php echo htmlspecialchars($user['user_name']); ?>">
                    </div>
                    <div class="button-group">
                        <button id="user-name-edit-btn" onclick="toggleEdit('user-name')" type="button">Edit</button>
                        <button id="user-name-save-btn" onclick="saveChanges('user-name', 'user-name-form')" type="button" style="display:none;">Save</button>&nbsp
                        <button id="user-name-cancel-btn" onclick="cancelEdit('user-name')" type="button" style="display:none;">Cancel</button>
                    </div>
                </div>
            </form>

            <!-- Profile Section for Email -->
            <form id="email-form" method="POST">
                <div class="profile-section">
                    <div class="profile-item">
                        <label for="email">Email</label>
                        <span id="email-span"><?php echo htmlspecialchars($user['email']); ?></span>
                        <input id="email-input" name="email" type="email" value="<?php echo htmlspecialchars($user['email']); ?>">
                    </div>
                    <div class="button-group">
                        <button id="email-edit-btn" onclick="toggleEdit('email')" type="button">Edit</button>
                        <button id="email-save-btn" onclick="saveChanges('email', 'email-form')" type="button" style="display:none;">Save</button>&nbsp
                        <button id="email-cancel-btn" onclick="cancelEdit('email')" type="button" style="display:none;">Cancel</button>
                    </div>
                </div>
            </form>

            <!-- Profile Section for Password -->
            <form id="password-form" method="POST">
                <div class="profile-section">
                    <div class="profile-item">
                        <label for="password">Password</label>
                        <span id="password-span">*******</span>

                        <!-- Hidden Input Boxes for Current, New, and Confirm Password -->
                        <div class="input-boxes" style="display: none; margin-top: 10px;">


                            <!-- Current Password -->
                            <label for="current-password">Current Password</label>
                            <div class="password-wrapper">
                                <input id="current-password" name="current_password" type="password" placeholder="Enter current password" required>
                                <i class="fa-solid fa-eye-slash toggle-password" data-target="current-password"></i>
                            </div>

                            <!-- New Password -->
                            <label for="new-password">New Password</label>
                            <div class="password-wrapper">
                                <input id="new-password" name="new_password" type="password" placeholder="Enter new password" required>
                                <i class="fa-solid fa-eye-slash toggle-password" data-target="new-password"></i>
                            </div>

                            <!-- Confirm Password -->
                            <label for="confirm-password">Confirm Password</label>
                            <div class="password-wrapper">
                                <input id="confirm-password" name="confirm_password" type="password" placeholder="Confirm new password" required>
                                <i class="fa-solid fa-eye-slash toggle-password" data-target="confirm-password"></i>
                            </div>


                            <!-- Success -->
                            <?php if (!empty($success_message)): ?>
                                <div class="success-message"><?php echo $success_message; ?></div>
                            <?php endif; ?>

                        </div>
                    </div>

                    <!-- Buttons -->
                    <div class="button-group">
                        <button id="password-edit-btn" onclick="toggleEditPassword()" type="button">Edit</button>
                        <button id="password-save-btn" onclick="saveChanges('password', 'password-form')" type="button" style="display: none;">Save</button>&nbsp
                        <button id="password-cancel-btn" onclick="cancelEditPassword()" type="button" style="display: none;">Cancel</button>
                    </div>
                </div>
            </form>

            <script>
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
                document.querySelectorAll('.toggle-password').forEach(icon => {
                    icon.addEventListener('click', () => {
                        const inputId = icon.getAttribute('data-target');
                        const input = document.getElementById(inputId);

                        // Toggle between password and text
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


                // Validate password inputs before submitting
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
                    input.removeAttribute("capture"); // Clear any previous capture if from camera
                    input.click();
                }

                function triggerCamera() {
                    hideProfileOptions();
                    const input = document.getElementById("profile-picture");
                    input.setAttribute("capture", "environment"); // Try to open camera
                    input.click();
                }
            </script>




            <!-- Recent Activity -->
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

            <!-- Confirmation Modal -->
            <div id="delete-modal" class="modal" style="display: none;">
                <div class="modal-content">
                    <p>Are you sure you want to delete your account? This action cannot be undone.</p>
                    <div class="modal-buttons">
                        <button onclick="confirmDelete()">Yes, Delete</button>
                        <button onclick="closeModal()">Cancel</button>
                    </div>
                </div>
            </div>
            <script>
                function showDeleteConfirmation() {
                    document.getElementById('delete-modal').style.display = 'flex';
                }

                function closeModal() {
                    document.getElementById('delete-modal').style.display = 'none';
                }

                function confirmDelete() {
                    // Submit the delete account form
                    document.getElementById('delete-account-form').submit();
                }
            </script>
            </form>
        </div>
</body>

</html>