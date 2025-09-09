<?php
// Start the session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection file
include 'db_connection.php';
include 'notification_functions.php'; // Add this line

// Initialize variables
$error_message = '';
$success_message = '';
$source_type = '';
$source_id = '';
$reported_user_id = '';
$item_name = '';

// Capture the referring page URL for redirection after submission
// Store it in a session variable to preserve it throughout the form submission process
if (!isset($_SESSION['report_referrer']) && isset($_SERVER['HTTP_REFERER'])) {
    $_SESSION['report_referrer'] = $_SERVER['HTTP_REFERER'];
}
$redirect_url = isset($_SESSION['report_referrer']) ? $_SESSION['report_referrer'] : 'homepage.php';

// Check if source_type and source_id are provided
if (isset($_GET['type']) && isset($_GET['id'])) {
    $source_type = $_GET['type'];
    $source_id = (int)$_GET['id'];
    
    // If reported_user_id is provided
    if (isset($_GET['user_id'])) {
        $reported_user_id = (int)$_GET['user_id'];
    }
    
    // Get item name for reference
    if ($source_type === 'item') {
        $stmt = $con->prepare("SELECT item_name FROM lost_items WHERE report_id = ?");
        $stmt->bind_param('i', $source_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();
            $item_name = $row['item_name'];
        }
        $stmt->close();
    } elseif ($source_type === 'housing') {
        $stmt = $con->prepare("SELECT title FROM housing_form WHERE housing_id = ?");
        $stmt->bind_param('i', $source_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();
            $item_name = $row['title'];
        }
        $stmt->close();
    } elseif ($source_type === 'comment') {
        $stmt = $con->prepare("SELECT comment FROM comments WHERE comment_id = ?");
        $stmt->bind_param('i', $source_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();
            $item_name = "Comment: " . (strlen($row['comment']) > 50 ? substr($row['comment'], 0, 50) . "..." : $row['comment']);
        }
        $stmt->close();
    } elseif ($source_type === 'reply') {
        $stmt = $con->prepare("SELECT reply FROM comment_replies WHERE reply_id = ?");
        $stmt->bind_param('i', $source_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();
            $item_name = "Reply: " . (strlen($row['reply']) > 50 ? substr($row['reply'], 0, 50) . "..." : $row['reply']);
        }
        $stmt->close();
    } elseif ($source_type === 'marketplace') {
        // For marketplace items (sell, buy, exchange)
        $subtype = isset($_GET['subtype']) ? $_GET['subtype'] : 'sell';
        $table = $subtype . '_form';
        $column = 'item_name';
        $id_column = $subtype . '_id';
        
        $stmt = $con->prepare("SELECT $column FROM $table WHERE $id_column = ?");
        $stmt->bind_param('i', $source_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();
            $item_name = $row[$column];
        }
        $stmt->close();
    }
} else {
    // Redirect back if source information is not provided
    header("Location: homepage.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = $_POST['reason'];
    $description = $_POST['description'];
    $reporter_id = $_SESSION['user_id'];
    
    // Validate input
    if (empty($reason)) {
        $error_message = "Please select a reason for reporting.";
    } elseif (empty($description)) {
        $error_message = "Please provide details about your report.";
    } else {
        // Insert report into database
        $stmt = $con->prepare("INSERT INTO reports (source_type, source_id, reporter_id, reported_user_id, reason, description) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("siiiss", $source_type, $source_id, $reporter_id, $reported_user_id, $reason, $description);
        
        if ($stmt->execute()) {
            $report_id = $con->insert_id;
            $success_message = "Your report has been submitted and will be reviewed by our team.";
            
            // Notify administrators about the new report
            $admins = [];
            $admin_query = "SELECT user_id FROM users WHERE role = 'admin'";
            $admin_result = $con->query($admin_query);
            while ($admin = $admin_result->fetch_assoc()) {
                $admins[] = $admin['user_id'];
            }
            
            // Get reporter name
            $uStmt = $con->prepare("SELECT user_name FROM users WHERE user_id = ?");
            $uStmt->bind_param("i", $reporter_id);
            $uStmt->execute();
            $uStmt->bind_result($reporter_name);
            $uStmt->fetch();
            $uStmt->close();
            
            // Notification for admins
            $report_message = "New content reported by $reporter_name for reason: $reason";
            foreach ($admins as $admin_id) {
                createNotification($con, $admin_id, $source_type, $source_id, 'report', $report_message, $report_id);
            }
            
            // Notification for the reported user
            if ($reported_user_id) {
                $reported_message = "Your content has been reported and is under review.";
                createNotification($con, $reported_user_id, $source_type, $source_id, 'report', $reported_message, $report_id);
            }
        } else {
            $error_message = "Failed to submit report. Please try again later.";
        }
        $stmt->close();
    }
}

$con->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Content - UniKL Serene</title>
    <style>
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

        .content {
            margin-left: 250px;
            padding: 30px;
            flex: 1;
            margin-top: 75px;
            transition: margin-left 0.3s ease;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }

        .report-form {
            width: 100%;
            max-width: 600px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            padding: 30px;
        }

        h1 {
            color: #58afc9;
            margin-bottom: 20px;
            text-align: center;
            font-size: 24px;
        }

        .item-info {
            background-color: #f0f7fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #58afc9;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }

        select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }

        textarea {
            height: 150px;
            resize: vertical;
        }

        .error-message {
            color: #e74c3c;
            background-color: #fde8e6;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .success-message {
            color: #2ecc71;
            background-color: #e8f8f5;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }

        .cancel-button, .submit-button {
            padding: 12px 24px;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
        }

        .cancel-button {
            background-color: #f1f1f1;
            color: #333;
            border: 1px solid #ddd;
        }

        .submit-button {
            background-color: #58afc9;
            color: white;
            border: none;
        }

        .cancel-button:hover {
            background-color: #e5e5e5;
        }

        .submit-button:hover {
            background-color: #479cb3;
        }
    </style>
</head>
<body>
    <?php include 'headernmenu.php'; ?>
    
    <div class="content">
        <div class="report-form">
            <h1>Report Content</h1>
            
            <?php if (!empty($error_message)): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success_message)): ?>
                <div class="success-message">
                    <?php echo htmlspecialchars($success_message); ?>
                    <p style="margin-top: 10px;">You will be redirected back in <span id="countdown">5</span> seconds.</p>
                    <script>
                        let seconds = 5;
                        const countdownEl = document.getElementById('countdown');
                        const redirectUrl = "<?php echo htmlspecialchars($redirect_url); ?>";
                        
                        const interval = setInterval(() => {
                            seconds--;
                            countdownEl.textContent = seconds;
                            
                            if (seconds <= 0) {
                                clearInterval(interval);
                                // Use the captured redirect URL directly
                                window.location.href = redirectUrl;
                                // Also clear the session variable after redirect
                                <?php unset($_SESSION['report_referrer']); ?>
                            }
                        }, 1000);
                    </script>
                </div>
            <?php else: ?>
                <div class="item-info">
                    <p><strong>Reporting:</strong> <?php echo htmlspecialchars($item_name ? $item_name : "Content ID: " . $source_id); ?></p>
                    <p><strong>Type:</strong> <?php echo htmlspecialchars(ucfirst($source_type)); ?></p>
                </div>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="reason">Reason for reporting:</label>
                        <select id="reason" name="reason" required>
                            <option value="" disabled selected>Select a reason</option>
                            <option value="inappropriate">Inappropriate content</option>
                            <option value="offensive">Offensive language</option>
                            <option value="spam">Spam or misleading</option>
                            <option value="illegal">Illegal activity</option>
                            <option value="harassment">Harassment</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Please provide more details:</label>
                        <textarea id="description" name="description" placeholder="Describe why you're reporting this content..." required></textarea>
                    </div>
                    
                    <div class="buttons">
                        <a href="javascript:history.back()" class="cancel-button">Cancel</a>
                        <button type="submit" class="submit-button">Submit Report</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
