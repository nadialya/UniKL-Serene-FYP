<?php
// Start output buffering to prevent headers already sent warnings
ob_start();

// Include the admin header
include 'admin_header.php';

// Get notifications for the admin
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 15;
$offset = ($page - 1) * $items_per_page;

// Handle actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$notification_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Mark notifications as read
if ($action === 'mark_read' && $notification_id > 0) {
    $update_query = "UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param('ii', $notification_id, $admin_id);
    $stmt->execute();
    $stmt->close();
    
    // Redirect to the original page referenced in the notification
    if (isset($_GET['redirect']) && !empty($_GET['redirect'])) {
        $redirect_url = $_GET['redirect'];
        // You may want to validate this URL to prevent open redirects
        header("Location: $redirect_url");
        exit();
    }
    
    // Otherwise, refresh the notifications page
    header("Location: admin_notifications.php");
    exit();
} elseif ($action === 'mark_all_read') {
    $update_query = "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param('i', $admin_id);
    $stmt->execute();
    $stmt->close();
    
    // Redirect to refresh the page without the mark_read parameter
    header("Location: admin_notifications.php");
    exit();
} elseif ($action === 'delete' && $notification_id > 0) {
    // Delete a single read notification
    $delete_query = "DELETE FROM notifications WHERE notification_id = ? AND user_id = ? AND is_read = 1";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param('ii', $notification_id, $admin_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: admin_notifications.php");
    exit();
} elseif ($action === 'delete_all_read') {
    // Delete all read notifications
    $delete_query = "DELETE FROM notifications WHERE user_id = ? AND is_read = 1";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param('i', $admin_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: admin_notifications.php");
    exit();
}

// Count total notifications for pagination
$count_query = "SELECT COUNT(*) as total FROM notifications WHERE user_id = ?";
$stmt = $conn->prepare($count_query);
$stmt->bind_param('i', $admin_id);
$stmt->execute();
$count_result = $stmt->get_result();
$total_notifications = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_notifications / $items_per_page);
$stmt->close();

// Count read notifications
$read_count_query = "SELECT COUNT(*) as read_count FROM notifications WHERE user_id = ? AND is_read = 1";
$stmt = $conn->prepare($read_count_query);
$stmt->bind_param('i', $admin_id);
$stmt->execute();
$read_result = $stmt->get_result();
$read_count = $read_result->fetch_assoc()['read_count'];
$stmt->close();

// Get notifications with pagination
$query = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?, ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('iii', $admin_id, $offset, $items_per_page);
$stmt->execute();
$notifications_result = $stmt->get_result();
$notifications = [];
while ($notification = $notifications_result->fetch_assoc()) {
    $notifications[] = $notification;
}
$stmt->close();

// Helper function to generate appropriate links based on notification type
function getNotificationLink($notification) {
    $source_type = $notification['source_type'];
    $source_id   = $notification['source_id'];
    $related_id  = $notification['related_id'];
    
    switch ($source_type) {
        case 'report':
            return "admin_report_action.php?report_id=$related_id";
        case 'user':
            return "admin_users.php?user_id=$source_id";
        case 'item':
        case 'sell':
        case 'buy':
        case 'exchange':
        case 'housing':
            return "admin_content_review.php?type=$source_type&id=$source_id";
        default:
            return "admin_reports.php";
    }
}

// Helper function to format relative time
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    
    if ($diff->y > 0) {
        return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    } elseif ($diff->m > 0) {
        return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    } elseif ($diff->d > 0) {
        return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    } elseif ($diff->h > 0) {
        return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    } elseif ($diff->i > 0) {
        return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    } else {
        return 'just now';
    }
}
?>

<style>
    .content {
        /* margin-left: 250px; */
        padding: 20px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        gap: 20px;
    }
    
    .notification-container {
        max-width: 800px;
        margin: 0 auto;
        width: 100%;
        background-color: white;
        border-radius: 12px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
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
        background-color: #00205b;
        color: white;
        padding: 8px 15px;
        border-radius: 5px;
        border: none;
        cursor: pointer;
        text-decoration: none;
        font-size: 14px;
    }
    
    .mark-all-read:hover {
        background-color: #001845;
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
        border-left: 4px solid #00205b;
    }
    
    .notification-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: #e8f1fa;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #00205b;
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
        color: #00205b;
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
        color: #00205b;
        text-decoration: none;
    }
    
    .notification-link:hover {
        text-decoration: underline;
    }
    
    .pagination {
        display: flex;
        justify-content: center;
        margin-top: 20px;
    }
    
    .pagination a, .pagination span {
        display: inline-block;
        padding: 8px 12px;
        margin: 0 5px;
        border-radius: 4px;
        background-color: white;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        text-decoration: none;
        color: #333;
    }
    
    .pagination a:hover {
        background-color: #f1f1f1;
    }
    
    .pagination .active {
        background-color: #00205b;
        color: white;
    }
    
    .notification-actions .delete-action {
        color: #e74c3c;
    }
    
    .notification-actions .delete-action:hover {
        color: #c0392b;
    }
    
    .header-actions {
        display: flex;
        gap: 10px;
    }
    
    .delete-all-read {
        background-color: #e74c3c;
        color: white;
        padding: 8px 15px;
        border-radius: 5px;
        border: none;
        cursor: pointer;
        text-decoration: none;
        font-size: 14px;
    }
    
    .delete-all-read:hover {
        background-color: #c0392b;
    }
</style>

<div class="content">
    <div class="notification-container">
        <div class="notification-header">
            <h1 class="notification-title">Notifications</h1>
            <div class="header-actions">
                <?php if ($unread_admin_notifications > 0): ?>
                    <a href="admin_notifications.php?action=mark_all_read" class="mark-all-read">
                        Mark all as read
                    </a>
                <?php endif; ?>
                <?php if ($read_count > 0): ?>
                    <a href="admin_notifications.php?action=delete_all_read" class="delete-all-read" 
                       onclick="return confirm('Are you sure you want to delete all read notifications?');">
                        Delete all read
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (empty($notifications)): ?>
            <div class="empty-notification">
                <i class="far fa-bell-slash"></i>
                <p>You don't have any notifications at the moment.</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $notification): ?>
                <?php 
                $link = getNotificationLink($notification);
                $is_unread = $notification['is_read'] == 0;
                
                $icon_class = "fas fa-bell";
                if ($notification['notification_type'] === 'report') {
                    $icon_class = "fas fa-flag";
                } elseif ($notification['notification_type'] === 'comment') {
                    $icon_class = "fas fa-comment";
                } elseif ($notification['notification_type'] === 'user') {
                    $icon_class = "fas fa-user";
                }
                ?>
                <div class="notification-item <?php echo $is_unread ? 'notification-unread' : ''; ?>">
                    <div class="notification-icon">
                        <i class="<?php echo $icon_class; ?>"></i>
                    </div>
                    <div class="notification-content">
                        <div class="notification-message">
                            <?php echo htmlspecialchars($notification['message']); ?>
                            <a href="<?php echo $link; ?>" class="notification-link">View</a>
                        </div>
                        <div class="notification-time">
                            <?php 
                            $date = new DateTime($notification['created_at']);
                            echo $date->format('M j, Y, g:i a');
                            ?>
                        </div>
                    </div>
                    <?php if ($is_unread): ?>
                    <div class="notification-actions">
                        <a href="admin_notifications.php?action=mark_read&id=<?php echo $notification['notification_id']; ?>&redirect=<?php echo urlencode($link); ?>">
                            Mark as read
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="notification-actions">
                        <a href="admin_notifications.php?action=delete&id=<?php echo $notification['notification_id']; ?>" 
                           class="delete-action"
                           onclick="return confirm('Are you sure you want to delete this notification?');">
                            Delete
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>">Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>">Next</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include 'admin_footer.php'; ?>
