<?php
// Start the session
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include necessary files
include 'db_connection.php';
include 'notification_functions.php';

$user_id = $_SESSION['user_id'];
$action = isset($_GET['action']) ? $_GET['action'] : '';
$notification_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle marking notifications as read
if ($action === 'mark_read' && $notification_id > 0) {
    markNotificationAsRead($con, $notification_id);
    header("Location: notifications.php");
    exit();
} elseif ($action === 'mark_all_read') {
    markAllNotificationsAsRead($con, $user_id);
    header("Location: notifications.php");
    exit();
} elseif ($action === 'delete' && $notification_id > 0) {
    // Delete a single notification
    $stmt = $con->prepare("DELETE FROM notifications WHERE notification_id = ? AND user_id = ? AND is_read = 1");
    $stmt->bind_param("ii", $notification_id, $user_id);
    $stmt->execute();
    $stmt->close();
    header("Location: notifications.php");
    exit();
} elseif ($action === 'delete_all_read') {
    // Delete all read notifications
    $stmt = $con->prepare("DELETE FROM notifications WHERE user_id = ? AND is_read = 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
    header("Location: notifications.php");
    exit();
}

// Get notifications for the user
$notifications = getUserNotifications($con, $user_id);
$unread_count = 0;
$read_count = 0;

// Count unread and read notifications
foreach ($notifications as $notification) {
    if ($notification['is_read'] == 0) {
        $unread_count++;
    } else {
        $read_count++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - UniKL Serene</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .content {
            margin-left: 250px;
            padding: 20px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .notification-container {
            max-width: 1500px;
            margin: 0 auto;
            width: 100%;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
        }

        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        .notification-title {
            font-size: 24px;
            color: #333;
        }

        .mark-all-read {
            background-color: #58afc9;
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }

        .mark-all-read:hover {
            background-color: #4a9eb6;
        }

        .notification-item {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            display: flex;
            align-items: flex-start;
            gap: 15px;
            transition: background-color 0.2s;
            position: relative;
        }

        .notification-item:hover {
            background-color: #f9f9f9;
        }

        .notification-unread {
            background-color: #f0f7fa;
            border-left: 4px solid #58afc9;
        }

        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #e0f4f7;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #58afc9;
            flex-shrink: 0;
        }

        .notification-icon i {
            font-size: 20px;
        }

        .notification-content {
            flex-grow: 1;
        }

        .notification-message {
            margin-bottom: 5px;
            color: #333;
            font-size: 15px;
        }

        .notification-time {
            color: #888;
            font-size: 13px;
        }

        .notification-actions {
            position: absolute;
            top: 15px;
            right: 15px;
        }

        .notification-actions a {
            color: #888;
            text-decoration: none;
            font-size: 14px;
            margin-left: 10px;
        }

        .notification-actions a:hover {
            color: #58afc9;
        }

        .notification-actions .delete-action {
            color: #e74c3c;
        }

        .notification-actions .delete-action:hover {
            color: #c0392b;
        }

        .actions-header {
            display: flex;
            gap: 10px;
        }

        .actions-header a {
            font-size: 14px;
            text-decoration: none;
        }

        .delete-all-action {
            background-color: #e74c3c;
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }


        .delete-all-action:hover {
            background-color: #c0392b;
            text-decoration: none;
        }

        .empty-notification {
            text-align: center;
            padding: 40px 20px;
            color: #888;
        }

        .empty-notification i {
            font-size: 50px;
            color: #ddd;
            margin-bottom: 20px;
        }

        .notification-link {
            color: #58afc9;
            text-decoration: none;
        }

        .notification-link:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <?php include 'headernmenu.php'; ?>

    <div class="content">
        <div class="notification-container">
            <div class="notification-header">
                <h1 class="notification-title">Notifications</h1>
                <div class="actions-header">
                    <?php if ($unread_count > 0): ?>
                        <a href="notifications.php?action=mark_all_read" class="mark-all-read">
                            Mark all as read
                        </a>
                    <?php endif; ?>
                    <?php if ($read_count > 0): ?>
                        <a href="notifications.php?action=delete_all_read" class="delete-all-action" onclick="return confirm('Are you sure you want to delete all read notifications?');">
                            Delete all read
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (empty($notifications)): ?>
                <div class="empty-notification">
                    <i class="far fa-bell-slash"></i>
                    <p>You don't have any notifications yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                    <?php
                    $source_url = "#";
                    switch ($notification['source_type']) {
                        case 'item':
                            $source_url = "item-details.php?id=" . $notification['source_id'];
                            break;
                        case 'housing':
                            $source_url = "housingpost-details.php?id=" . $notification['source_id'];
                            break;
                        case 'sell':
                        case 'buy':
                        case 'exchange':
                            $source_url = "marketpost-details.php?id=" . $notification['source_id'] . "&type=" . $notification['source_type'];
                            break;
                    }

                    $icon_class = "fas fa-comment";
                    if ($notification['notification_type'] === 'report') {
                        $icon_class = "fas fa-flag";
                    }
                    ?>
                    <div class="notification-item <?php echo $notification['is_read'] ? '' : 'notification-unread'; ?>">
                        <div class="notification-icon">
                            <i class="<?php echo $icon_class; ?>"></i>
                        </div>
                        <div class="notification-content">
                            <div class="notification-message">
                                <?php echo htmlspecialchars($notification['message']); ?>
                                <a href="<?php echo $source_url; ?>" class="notification-link">View</a>
                            </div>
                            <div class="notification-time">
                                <?php
                                $date = new DateTime($notification['created_at']);
                                echo $date->format('M j, Y, g:i a');
                                ?>
                            </div>
                        </div>
                        <div class="notification-actions">
                            <?php if (!$notification['is_read']): ?>
                                <a href="notifications.php?action=mark_read&id=<?php echo $notification['notification_id']; ?>">
                                    Mark as read
                                </a>
                            <?php else: ?>
                                <a href="notifications.php?action=delete&id=<?php echo $notification['notification_id']; ?>"
                                    class="delete-action"
                                    onclick="return confirm('Are you sure you want to delete this notification?');">
                                    Delete
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>