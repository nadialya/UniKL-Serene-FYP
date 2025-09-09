<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in as admin
if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "fyp");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get admin info
$admin_name = isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : 'Admin';
$admin_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : null;
$profile_picture = 'images/profile.png'; // default admin image 

if ($admin_id) {
    $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ? AND role = 'admin'");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $stmt->bind_result($profile_picture_db);
    if ($stmt->fetch() && !empty($profile_picture_db)) {
        $profile_picture = $profile_picture_db;
    }
    $stmt->close();

    // Count unread notifications for admin
    $stmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $stmt->bind_result($unread_admin_notifications);
    $stmt->fetch();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background-color: #f5f8fa;
            color: #333;
        }

        /* Main content container */
        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Content area - the main page content */
        .main-content {
            flex: 1;
            padding: 20px;
            padding-top: 90px;
            /* Space for fixed header */
            transition: margin-left 0.3s;
            margin-left: 250px;
            /* Initially matches sidebar width */
        }

        /* When sidebar is hidden */
        .main-content.expanded {
            margin-left: 0;
        }

        /* Mobile responsive */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <div class="admin-container">
        <?php include 'admin_topnav.php'; ?>
        <?php include 'admin_sidebar.php'; ?>

        <!-- Main content will be here, placed by the including file -->
        <div class="main-content" id="mainContent">