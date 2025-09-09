<?php
// Start output buffering to prevent headers already sent warnings
ob_start();

// Include the admin header
include 'admin_header.php';
include 'notification_functions.php'; // Add this line

// Check for report_id
if (!isset($_GET['report_id'])) {
    header("Location: admin_reports.php");
    exit();
}

$report_id = (int)$_GET['report_id'];
$return_status = isset($_GET['return_status']) ? $_GET['return_status'] : 'pending';
$return_page = isset($_GET['return_page']) ? (int)$_GET['return_page'] : 1;

// Get report details
$query = "SELECT r.*, 
          u1.user_name as reporter_name, 
          u2.user_name as reported_user_name,
          u2.user_id as reported_user_id,
          u2.status as user_status
          FROM reports r
          LEFT JOIN users u1 ON r.reporter_id = u1.user_id
          LEFT JOIN users u2 ON r.reported_user_id = u2.user_id
          WHERE r.report_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param('i', $report_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Report not found");
}

$report = $result->fetch_assoc();
$stmt->close();

// Get reported content details based on source_type
$content_details = [];
$content_action_url = "";

switch ($report['source_type']) {
    case 'comment':
        $content_query = "SELECT c.*, u.user_name FROM comments c JOIN users u ON c.user_id = u.user_id WHERE c.comment_id = ?";
        $stmt = $conn->prepare($content_query);
        $stmt->bind_param('i', $report['source_id']);
        $stmt->execute();
        $content_result = $stmt->get_result();
        if ($content_result->num_rows > 0) {
            $content_details = $content_result->fetch_assoc();
            $content_action_url = "admin_delete_comment.php"; // You'll create this
        }
        $stmt->close();
        break;

    case 'reply':
        $content_query = "SELECT r.*, u.user_name FROM comment_replies r JOIN users u ON r.user_id = u.user_id WHERE r.reply_id = ?";
        $stmt = $conn->prepare($content_query);
        $stmt->bind_param('i', $report['source_id']);
        $stmt->execute();
        $content_result = $stmt->get_result();
        if ($content_result->num_rows > 0) {
            $content_details = $content_result->fetch_assoc();
            $content_action_url = "admin_delete_reply.php"; // You'll create this
        }
        $stmt->close();
        break;

    // Add cases for other source types as needed

    default:
        // For other types, just show the report details
        break;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        if ($action === 'ignore') {
            // Just mark as actioned without doing anything else
            $update_query = "UPDATE reports SET status = 'actioned', updated_at = NOW() WHERE report_id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param('i', $report_id);
            $stmt->execute();
            $stmt->close();

            // Notify the reporter
            $reporter_id = $report['reporter_id'];
            $message = "Your report has been reviewed and the content was found to be in compliance with our guidelines.";
            createNotification($conn, $reporter_id, $report['source_type'], $report['source_id'], 'report_update', $message, $report_id);

            // Redirect back to reports page
            header("Location: admin_reports.php?status=$return_status&page=$return_page");
            exit();
        } elseif ($action === 'delete_content') {
            // Delete the reported content based on source_type
            $deleted = false;

            switch ($report['source_type']) {
                case 'comment':
                    $delete_query = "DELETE FROM comments WHERE comment_id = ?";
                    $stmt = $conn->prepare($delete_query);
                    $stmt->bind_param('i', $report['source_id']);
                    $deleted = $stmt->execute();
                    $stmt->close();
                    break;

                case 'reply':
                    $delete_query = "DELETE FROM comment_replies WHERE reply_id = ?";
                    $stmt = $conn->prepare($delete_query);
                    $stmt->bind_param('i', $report['source_id']);
                    $deleted = $stmt->execute();
                    $stmt->close();
                    break;

                // Add cases for other content types
                case 'item':
                    $delete_query = "DELETE FROM lost_items WHERE report_id = ?";
                    $stmt = $conn->prepare($delete_query);
                    $stmt->bind_param('i', $report['source_id']);
                    $deleted = $stmt->execute();
                    $stmt->close();
                    break;

                case 'housing':
                    $delete_query = "DELETE FROM housing_form WHERE housing_id = ?";
                    $stmt = $conn->prepare($delete_query);
                    $stmt->bind_param('i', $report['source_id']);
                    $deleted = $stmt->execute();
                    $stmt->close();
                    break;

                case 'sell':
                    $delete_query = "DELETE FROM sell_form WHERE sell_id = ?";
                    $stmt = $conn->prepare($delete_query);
                    $stmt->bind_param('i', $report['source_id']);
                    $deleted = $stmt->execute();
                    $stmt->close();
                    break;

                case 'buy':
                    $delete_query = "DELETE FROM buy_form WHERE buy_id = ?";
                    $stmt = $conn->prepare($delete_query);
                    $stmt->bind_param('i', $report['source_id']);
                    $deleted = $stmt->execute();
                    $stmt->close();
                    break;

                case 'exchange':
                    $delete_query = "DELETE FROM exchange_form WHERE exchange_id = ?";
                    $stmt = $conn->prepare($delete_query);
                    $stmt->bind_param('i', $report['source_id']);
                    $deleted = $stmt->execute();
                    $stmt->close();
                    break;
            }

            if ($deleted) {
                // Mark report as actioned
                $update_query = "UPDATE reports SET status = 'actioned', updated_at = NOW() WHERE report_id = ?";
                $stmt = $conn->prepare($update_query);
                $stmt->bind_param('i', $report_id);
                $stmt->execute();
                $stmt->close();

                // Notify the reporter
                $reporter_id = $report['reporter_id'];
                $message = "Your report has been reviewed and the reported content has been removed.";
                createNotification($conn, $reporter_id, $report['source_type'], $report['source_id'], 'report_update', $message, $report_id);

                // Notify the content owner
                if ($report['reported_user_id']) {
                    $owner_message = "Your content has been removed due to a violation of our community guidelines.";
                    createNotification($conn, $report['reported_user_id'], $report['source_type'], $report['source_id'], 'content_removed', $owner_message, $report_id);
                }

                // Redirect back to reports page with success message
                header("Location: admin_reports.php?status=$return_status&page=$return_page&message=content_deleted");
                exit();
            }
        } elseif ($action === 'suspend_user' && isset($_POST['user_id'])) {
            $user_id = (int)$_POST['user_id'];

            // Suspend the user
            $update_query = "UPDATE users SET status = 'suspended' WHERE user_id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $stmt->close();

            // Mark report as actioned
            $update_query = "UPDATE reports SET status = 'actioned', updated_at = NOW() WHERE report_id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param('i', $report_id);
            $stmt->execute();
            $stmt->close();

            // Notify the suspended user
            $message = "Your account has been temporarily suspended due to a violation of our community guidelines.";
            createNotification($conn, $user_id, 'account', $user_id, 'account_suspended', $message);

            // Notify the reporter
            $reporter_id = $report['reporter_id'];
            $message = "Your report has been reviewed and action has been taken.";
            createNotification($conn, $reporter_id, $report['source_type'], $report['source_id'], 'report_update', $message, $report_id);

            // Redirect back to reports page
            header("Location: admin_reports.php?status=$return_status&page=$return_page&message=user_suspended");
            exit();
        } elseif ($action === 'delete_and_suspend' && isset($_POST['user_id'])) {
            $user_id = (int)$_POST['user_id'];
            $deleted = false;

            // First delete the content
            switch ($report['source_type']) {
                case 'comment':
                    $delete_query = "DELETE FROM comments WHERE comment_id = ?";
                    $stmt = $conn->prepare($delete_query);
                    $stmt->bind_param('i', $report['source_id']);
                    $deleted = $stmt->execute();
                    $stmt->close();
                    break;

                case 'reply':
                    $delete_query = "DELETE FROM comment_replies WHERE reply_id = ?";
                    $stmt = $conn->prepare($delete_query);
                    $stmt->bind_param('i', $report['source_id']);
                    $deleted = $stmt->execute();
                    $stmt->close();
                    break;

                    // Add cases for other content types
            }

            // Then suspend the user
            $update_query = "UPDATE users SET status = 'suspended' WHERE user_id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $stmt->close();

            // Mark report as actioned
            $update_query = "UPDATE reports SET status = 'actioned', updated_at = NOW() WHERE report_id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param('i', $report_id);
            $stmt->execute();
            $stmt->close();

            // Notify the suspended user
            $message = "Your account has been temporarily suspended and the reported content has been removed due to a violation of our community guidelines.";
            createNotification($conn, $user_id, 'account', $user_id, 'account_suspended', $message);

            // Notify the reporter
            $reporter_id = $report['reporter_id'];
            $message = "Your report has been reviewed and action has been taken. The content has been removed and the user has been suspended.";
            createNotification($conn, $reporter_id, $report['source_type'], $report['source_id'], 'report_update', $message, $report_id);

            // Redirect back to reports page
            header("Location: admin_reports.php?status=$return_status&page=$return_page&message=content_deleted_user_suspended");
            exit();
        }
    }
}
?>

<style>
    .action-container {
        margin: 20px;
        background-color: white;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        padding: 20px;
    }

    .report-details {
        background-color: #f5f9fc;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
        border-left: 4px solid #00205b;
    }

    .content-preview {
        background-color: #f9f9f9;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
        border-left: 4px solid #3498db;
    }

    .user-info {
        background-color: #f9f9f9;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
        border-left: 4px solid #e67e22;
    }

    .action-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 20px;
    }

    .action-button {
        padding: 10px 15px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-weight: bold;
        min-width: 180px;
    }

    .action-ignore {
        background-color: #95a5a6;
        color: white;
    }

    .action-delete {
        background-color: #e74c3c;
        color: white;
    }

    .action-suspend {
        background-color: #f39c12;
        color: white;
    }

    .action-both {
        background-color: #c0392b;
        color: white;
    }

    .back-link {
        display: inline-block;
        margin-top: 20px;
        margin-bottom: 10px;
        color: #3498db;
        text-decoration: none;
    }

    .back-link:hover {
        text-decoration: underline;
    }

    h1,
    h2,
    h3 {
        color: #00205b;
    }
</style>

<div class="action-container">
    <a href="admin_reports.php?status=<?php echo $return_status; ?>&page=<?php echo $return_page; ?>" class="back-link">
        &larr; Back to Reports
    </a>

    <h1>Take Action on Report #<?php echo $report_id; ?></h1>

    <div class="report-details">
        <h2>Report Details</h2>
        <p><strong>Reported By:</strong> <?php echo htmlspecialchars($report['reporter_name']); ?></p>
        <p><strong>Reason:</strong> <?php echo htmlspecialchars($report['reason']); ?></p>
        <p><strong>Description:</strong> <?php echo htmlspecialchars($report['description']); ?></p>
        <p><strong>Date Reported:</strong> <?php echo date('M d, Y H:i', strtotime($report['created_at'])); ?></p>
        <p><strong>Type:</strong> <?php echo ucfirst(htmlspecialchars($report['source_type'])); ?></p>
    </div>

    <?php if (!empty($content_details)): ?>
        <div class="content-preview">
            <h2>Reported Content</h2>
            <?php if ($report['source_type'] === 'comment'): ?>
                <p><strong>Posted By:</strong> <?php echo htmlspecialchars($content_details['user_name']); ?></p>
                <p><strong>Comment:</strong> <?php echo htmlspecialchars($content_details['comment']); ?></p>
                <p><strong>Date Posted:</strong> <?php echo date('M d, Y H:i', strtotime($content_details['created_at'])); ?></p>
            <?php elseif ($report['source_type'] === 'reply'): ?>
                <p><strong>Posted By:</strong> <?php echo htmlspecialchars($content_details['user_name']); ?></p>
                <p><strong>Reply:</strong> <?php echo htmlspecialchars($content_details['reply']); ?></p>
                <p><strong>Date Posted:</strong> <?php echo date('M d, Y H:i', strtotime($content_details['created_at'])); ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($report['reported_user_id'])): ?>
        <div class="user-info">
            <h2>Reported User</h2>
            <p><strong>Username:</strong> <?php echo htmlspecialchars($report['reported_user_name']); ?></p>
            <p><strong>Current Status:</strong> <?php echo htmlspecialchars($report['user_status']); ?></p>
        </div>
    <?php endif; ?>

    <h2>Available Actions</h2>
    <div class="action-buttons">
        <form method="POST">
            <input type="hidden" name="action" value="ignore">
            <button type="submit" class="action-button action-ignore">Ignore Report</button>
        </form>

        <?php if (!empty($content_details)): ?>
            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this content?');">
                <input type="hidden" name="action" value="delete_content">
                <button type="submit" class="action-button action-delete">Delete Content</button>
            </form>
        <?php endif; ?>

        <?php if (!empty($report['reported_user_id'])): ?>
            <form method="POST" onsubmit="return confirm('Are you sure you want to suspend this user?');">
                <input type="hidden" name="action" value="suspend_user">
                <input type="hidden" name="user_id" value="<?php echo $report['reported_user_id']; ?>">
                <button type="submit" class="action-button action-suspend">Suspend User</button>
            </form>

            <?php if (!empty($content_details)): ?>
                <form method="POST" onsubmit="return confirm('Are you sure you want to delete this content AND suspend the user?');">
                    <input type="hidden" name="action" value="delete_and_suspend">
                    <input type="hidden" name="user_id" value="<?php echo $report['reported_user_id']; ?>">
                    <button type="submit" class="action-button action-both">Delete & Suspend</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include 'admin_footer.php'; ?>