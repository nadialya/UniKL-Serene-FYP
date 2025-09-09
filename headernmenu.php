<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "fyp");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get user info
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Guest';
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$profile_picture = 'images/profile.png'; // default image
$unread_notifications = 0;

if ($user_id) {
    $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($profile_picture_db);
    if ($stmt->fetch() && !empty($profile_picture_db)) {
        $profile_picture = $profile_picture_db;
    }
    $stmt->close();

    // Get unread notifications count
    $stmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($unread_notifications);
    $stmt->fetch();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serene Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            display: flex;
            min-height: 100vh;
            background-color: #f5f8fa;
            color: #333;
            flex-direction: column;
        }



        /* Top Header */
        .top-header {
            width: 100%;
            background: #c1d6e9;
            color: white;
            padding: 15px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            z-index: 1000;
        }

        .top-header .logo-image {
            width: 100px;
            height: auto;
            margin-left: 30px;
        }

        .logo-image-serene {
            width: 100px;
            height: auto;
            margin-left: 10px;
            margin-top: -5px;
        }

        .serene-title {
            font-size: 24px;
            color: #ffffff;
            margin-left: 10px;
        }

        /* Profile Section */
        .profile-section {
            position: relative;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }

        .profile-image {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #ccc;
            image-rendering: auto;
            display: block;
        }

        .profile-name {
            font-size: 18px;
            color: white;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            top: 50px;
            right: 0;
            background-color: #ffffff;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
            z-index: 1001;
            width: 160px;
        }

        .dropdown-menu a {
            text-decoration: none;
            color: #333;
            padding: 10px 15px;
            display: block;
            font-size: 16px;
            transition: background-color 0.2s ease;
        }

        .dropdown-menu a:hover {
            background-color: #e0f4f7;
            color: #006f80;
        }

        /* Sidebar Navigation */
        .sidebar {
            width: 250px;
            background-color: #ffffff;
            position: fixed;
            top: 91px;
            bottom: 0;
            overflow-y: auto;
            box-shadow: 2px 0 12px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease;
        }

        .sidebar.hidden {
            transform: translateX(-100%);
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

        /* Content */
        .content {
            margin-left: 250px;
            padding: 20px;
            padding-top: 110px;
            transition: margin-left 0.3s ease;
        }

        .content.expanded {
            margin-left: 0;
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

        /* Menu Toggle */
        #menuToggle {
            margin-left: 15px;
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
        }

        /* Notification icon styles */
        .notification-icon {
            position: relative;
            margin-right: 20px;
            cursor: pointer;
        }

        .notification-icon i {
            font-size: 24px;
            color: white;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: #f29900;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
            font-weight: bold;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>
    <!-- Top Header -->
    <div class="top-header">
        <div style="display: flex; align-items: center;">
            <button id="menuToggle">☰</button>
            <a href="homepage.php">
                <img src="images/uniklLogo.png" alt="UniKL Logo" class="logo-image">
            </a>
            <img src="images/SEAARENE.png" alt="SEAARENE Logo" class="logo-image-serene">
        </div>

        <!-- Profile Section with Dropdown -->
        <div style="display: flex; align-items: center;">
            <?php if ($user_id): ?>
                <a href="notifications.php" class="notification-icon">
                    <i class="fas fa-bell"></i>
                    <?php if ($unread_notifications > 0): ?>
                        <span class="notification-badge"><?php echo $unread_notifications; ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

            <div class="profile-section" id="profileSection">
                <img src="<?php echo htmlspecialchars($profile_picture); ?>" alt="Profile Icon" class="profile-image">
                <span class="profile-name"><?php echo htmlspecialchars($user_name); ?></span>
                <div class="dropdown-menu" id="dropdownMenu">
                    <a href="manage_acc.php">Manage Account</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <a href="homepage.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'homepage.php') ? 'active' : ''; ?>">Dashboard</a>
        <a href="lostnfound.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'lostnfound.php') ? 'active' : ''; ?>">Lost and Found</a>
        <a href="marketplace.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'marketplace.php') ? 'active' : ''; ?>">Student Marketplace</a>
        <a href="housing.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'roomnhouse.php') ? 'active' : ''; ?>">Roommates & Housing</a>
        <a href="actpage.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'actpage.php') ? 'active' : ''; ?>">Random Act of Kindness</a>
        <a href="notifications.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'notifications.php') ? 'active' : ''; ?>">
            Notifications <?php if ($unread_notifications > 0): ?><span style="background-color: #f29900; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px;"><?php echo $unread_notifications; ?></span><?php endif; ?>
        </a>

        <!-- Logout Button -->
        <div class="logout-section">
            <a href="logout.php" class="logout-link">
                <img src="images/logout1.png" alt="Logout Icon" class="logout-icon">
                Logout
            </a>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        const menuToggle = document.getElementById("menuToggle");
        const sidebar = document.getElementById("sidebar");
        const profileSection = document.getElementById("profileSection");
        const dropdownMenu = document.getElementById("dropdownMenu");

        menuToggle.addEventListener("click", () => {
            sidebar.classList.toggle("hidden");
            content.classList.toggle("expanded");
        });

        profileSection.addEventListener("click", (e) => {
            e.stopPropagation();
            dropdownMenu.style.display = dropdownMenu.style.display === "block" ? "none" : "block";
        });

        window.addEventListener("click", () => {
            dropdownMenu.style.display = "none";
        });
    </script>
</body>

</html>