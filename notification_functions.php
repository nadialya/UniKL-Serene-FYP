<?php
/**
 * Functions for handling notifications throughout the application
 */

/**
 * Create a new notification
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id Recipient user ID
 * @param string $source_type Type of source (e.g., 'item', 'housing', 'comment')
 * @param int $source_id ID of the source
 * @param string $notification_type Type of notification (e.g., 'comment', 'report')
 * @param string $message Notification message
 * @param int|null $related_id Optional related entity ID (e.g., comment_id)
 * @return bool Success status
 */
function createNotification($conn, $user_id, $source_type, $source_id, $notification_type, $message, $related_id = null) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, source_type, source_id, notification_type, message, related_id) 
                           VALUES (?, ?, ?, ?, ?, ?)");
    // correct types: i (int), s (string), i (int), s (string), s (string), i (int)
    $stmt->bind_param("isissi", $user_id, $source_type, $source_id, $notification_type, $message, $related_id);
    $success = $stmt->execute();
    $stmt->close();
    return $success;
}

/**
 * Mark notification as read
 * 
 * @param mysqli $conn Database connection
 * @param int $notification_id Notification ID
 * @return bool Success status
 */
function markNotificationAsRead($conn, $notification_id) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE notification_id = ?");
    $stmt->bind_param("i", $notification_id);
    $success = $stmt->execute();
    $stmt->close();
    return $success;
}

/**
 * Mark all notifications as read for a user
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @return bool Success status
 */
function markAllNotificationsAsRead($conn, $user_id) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $success = $stmt->execute();
    $stmt->close();
    return $success;
}

/**
 * Get notifications for a user
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @param int $limit Optional limit, default 50
 * @param int $offset Optional offset, default 0
 * @return array Notifications
 */
function getUserNotifications($conn, $user_id, $limit = 50, $offset = 0) {
    $notifications = [];
    
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bind_param("iii", $user_id, $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($notification = $result->fetch_assoc()) {
        $notifications[] = $notification;
    }
    
    $stmt->close();
    return $notifications;
}

/**
 * Get post owner ID based on source type and ID
 * 
 * @param mysqli $conn Database connection
 * @param string $source_type Type of source
 * @param int $source_id ID of the source
 * @return int|null Owner user ID or null if not found
 */
function getPostOwnerID($conn, $source_type, $source_id) {
    $user_id = null;
    $sql = "";
    
    switch ($source_type) {
        case 'item':
            $sql = "SELECT user_id FROM lost_items WHERE report_id = ?";
            break;
        case 'housing':
            $sql = "SELECT user_id FROM housing_form WHERE housing_id = ?";
            break;
        case 'sell':
            $sql = "SELECT user_id FROM sell_form WHERE sell_id = ?";
            break;
        case 'buy':
            $sql = "SELECT user_id FROM buy_form WHERE buy_id = ?";
            break;
        case 'exchange':
            $sql = "SELECT user_id FROM exchange_form WHERE exchange_id = ?";
            break;
        default:
            return null;
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $source_id);
    $stmt->execute();
    $stmt->bind_result($user_id);
    $stmt->fetch();
    $stmt->close();
    
    return $user_id;
}

/**
 * Delete a specific notification
 * 
 * @param mysqli $conn Database connection
 * @param int $notification_id Notification ID
 * @param int $user_id User ID (for security)
 * @return bool Success status
 */
function deleteNotification($conn, $notification_id, $user_id) {
    $stmt = $conn->prepare("DELETE FROM notifications WHERE notification_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notification_id, $user_id);
    $success = $stmt->execute();
    $stmt->close();
    return $success;
}

/**
 * Delete all read notifications for a user
 * 
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @return bool Success status
 */
function deleteAllReadNotifications($conn, $user_id) {
    $stmt = $conn->prepare("DELETE FROM notifications WHERE user_id = ? AND is_read = 1");
    $stmt->bind_param("i", $user_id);
    $success = $stmt->execute();
    $stmt->close();
    return $success;
}
