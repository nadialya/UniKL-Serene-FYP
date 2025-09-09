<?php
// Start output buffering to prevent any unwanted output
ob_start();

// Start the session and check if admin is logged in
session_start();
if (!isset($_SESSION['admin_id'])) {
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

// Include database connection
include 'db_connection.php';

// Check if report ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid report ID']);
    exit();
}

$report_id = (int)$_GET['id'];

// Get report details
$query = "SELECT r.*, 
          u1.user_name as reporter_name, 
          u2.user_name as reported_user_name,
          (SELECT COUNT(*) FROM reports WHERE reported_user_id = r.reported_user_id AND reported_user_id IS NOT NULL) AS report_count 
          FROM reports r
          LEFT JOIN users u1 ON r.reporter_id = u1.user_id
          LEFT JOIN users u2 ON r.reported_user_id = u2.user_id
          WHERE r.report_id = ?";

$stmt = $con->prepare($query);
$stmt->bind_param("i", $report_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Report not found']);
    exit();
}

$report = $result->fetch_assoc();
$stmt->close();

// Get content description based on source_type
$content_description = 'Not available';

switch ($report['source_type']) {
    case 'item':
        $stmt = $con->prepare("SELECT item_name FROM lost_items WHERE report_id = ?");
        $stmt->bind_param('i', $report['source_id']);
        $stmt->execute();
        $content_result = $stmt->get_result();
        if ($content_result->num_rows === 1) {
            $content_description = $content_result->fetch_assoc()['item_name'];
        }
        $stmt->close();
        break;
        
    case 'housing':
        $stmt = $con->prepare("SELECT title FROM housing_form WHERE housing_id = ?");
        $stmt->bind_param('i', $report['source_id']);
        $stmt->execute();
        $content_result = $stmt->get_result();
        if ($content_result->num_rows === 1) {
            $content_description = $content_result->fetch_assoc()['title'];
        }
        $stmt->close();
        break;
        
    case 'comment':
        $stmt = $con->prepare("SELECT comment FROM comments WHERE comment_id = ?");
        $stmt->bind_param('i', $report['source_id']);
        $stmt->execute();
        $content_result = $stmt->get_result();
        if ($content_result->num_rows === 1) {
            $comment = $content_result->fetch_assoc()['comment'];
            $content_description = "Comment: " . (strlen($comment) > 100 ? substr($comment, 0, 100) . "..." : $comment);
        }
        $stmt->close();
        break;
        
    case 'reply':
        $stmt = $con->prepare("SELECT reply FROM comment_replies WHERE reply_id = ?");
        $stmt->bind_param('i', $report['source_id']);
        $stmt->execute();
        $content_result = $stmt->get_result();
        if ($content_result->num_rows === 1) {
            $reply = $content_result->fetch_assoc()['reply'];
            $content_description = "Reply: " . (strlen($reply) > 100 ? substr($reply, 0, 100) . "..." : $reply);
        }
        $stmt->close();
        break;
        
    case 'sell':
    case 'buy':
    case 'exchange':
        $table = $report['source_type'] . '_form';
        $id_column = $report['source_type'] . '_id';
        $stmt = $con->prepare("SELECT item_name FROM $table WHERE $id_column = ?");
        $stmt->bind_param('i', $report['source_id']);
        $stmt->execute();
        $content_result = $stmt->get_result();
        if ($content_result->num_rows === 1) {
            $content_description = $content_result->fetch_assoc()['item_name'];
        }
        $stmt->close();
        break;
}

// Add content description to the report data
$report['content_description'] = $content_description;

// Format created_at date
$report['created_at'] = date('M d, Y H:i', strtotime($report['created_at']));

// Clean any buffered output before sending JSON
ob_clean();

// Return the report data as JSON
header('Content-Type: application/json');
echo json_encode($report);
exit();
