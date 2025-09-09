<?php
// Start the session and check if the user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'db_connection.php';
include 'notification_functions.php'; // Add this line

$user_id = $_SESSION['user_id'];

// Check if an ID and type are passed in the GET request
if (isset($_GET['id']) && isset($_GET['type'])) {
    $id = (int) $_GET['id'];
    $type = $_GET['type'];

    switch ($type) {
        case 'sell':
            $sql = "SELECT category, item_name, 'Sell' AS post_type, condition_rating, item_status, price, description, date_posted, image_url, name, email, phonenum FROM sell_form WHERE sell_id = ?";
            break;
        case 'buy':
            $sql = "SELECT category, item_name, 'Buy' AS post_type, NULL AS condition_rating, item_status, budget as price, description, date_posted, image_url, name, email, phone as phonenum FROM buy_form WHERE buy_id = ?";
            break;
        case 'exchange':
            $sql = "SELECT item_category AS category, item_name, 'Exchange' AS post_type, condition_rating, item_status, item_value AS price, description, date_posted, image_url, req_category, req_name, req_status, req_desc, req_image_url, name, email, phone as phonenum FROM exchange_form WHERE exchange_id = ?";
            break;
        default:
            die("Error: Invalid post type.");
    }

    $stmt = $con->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
    } else {
        die("Error: Item not found.");
    }

    $stmt->close();
} else {
    die("Error: No item ID or type provided.");
}

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['comment']) && !isset($_POST['comment_id'])) {
        $comment = trim($_POST['comment']);

        if (!empty($comment)) {
            $source_type = $type; // sell, buy, exchange
            $stmt = $con->prepare("INSERT INTO comments (source_type, source_id, user_id, comment) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("siis", $source_type, $id, $user_id, $comment);
            $stmt->execute();
            $comment_id = $con->insert_id;
            $stmt->close();

            // Get the post owner and create notification if it's not the commenter
            $post_owner_id = getPostOwnerID($con, $type, $id);
            if ($post_owner_id && $post_owner_id != $user_id) {
                // Get commenter's username
                $stmt = $con->prepare("SELECT user_name FROM users WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $stmt->bind_result($commenter_name);
                $stmt->fetch();
                $stmt->close();

                $message = "$commenter_name commented on your marketplace post: \"" . (strlen($comment) > 50 ? substr($comment, 0, 50) . "..." : $comment) . "\"";
                createNotification($con, $post_owner_id, $type, $id, 'comment', $message, $comment_id);
            }
        }
    } elseif (isset($_POST['reply'], $_POST['comment_id'])) {
        $reply = trim($_POST['reply']);
        $comment_id = (int) $_POST['comment_id'];
        $reply_to = $_POST['reply_to'] ?? null;
        $parent_reply_id = isset($_POST['parent_reply_id']) ? (int) $_POST['parent_reply_id'] : null;

        if (!empty($reply)) {
            // Insert reply
            $stmt = $con->prepare("INSERT INTO comment_replies (comment_id, user_id, reply, reply_to, parent_reply_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iissi", $comment_id, $user_id, $reply, $reply_to, $parent_reply_id);
            $stmt->execute();
            $stmt->close();

            // Add notification for reply
            $notif_stmt = $con->prepare(
                "SELECT c.user_id, u.user_name
                   FROM comments c
                   JOIN users u ON c.user_id = u.user_id
                  WHERE c.comment_id = ?"
            );
            $notif_stmt->bind_param("i", $comment_id);
            $notif_stmt->execute();
            $notif_result = $notif_stmt->get_result();
            if ($row2 = $notif_result->fetch_assoc()) {
                $comment_owner_id   = $row2['user_id'];
                $comment_owner_name = $row2['user_name'];

                $user_stmt = $con->prepare("SELECT user_name FROM users WHERE user_id = ?");
                $user_stmt->bind_param("i", $user_id);
                $user_stmt->execute();
                $user_stmt->bind_result($replier_name);
                $user_stmt->fetch();
                $user_stmt->close();

                if ($comment_owner_id != $user_id) {
                    $message = "$replier_name replied to your comment: \""
                        . (strlen($reply) > 50 ? substr($reply, 0, 50) . "..." : $reply)
                        . "\"";
                    createNotification($con, $comment_owner_id, $type, $id, 'reply', $message, $comment_id);
                }
            }
            $notif_stmt->close();
        }
    } elseif (isset($_POST['delete_comment_id'])) {
        $comment_id = (int) $_POST['delete_comment_id'];
        $stmt = $con->prepare("DELETE FROM comments WHERE comment_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $comment_id, $user_id);
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['delete_reply_id'])) {
        $reply_id = (int) $_POST['delete_reply_id'];
        $stmt = $con->prepare("DELETE FROM comment_replies WHERE reply_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $reply_id, $user_id);
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['delete_post'])) {
        // Query to get the post owner based on the post type
        switch ($type) {
            case 'sell':
                $owner_query = "SELECT user_id FROM sell_form WHERE sell_id = ?";
                $delete_query = "DELETE FROM sell_form WHERE sell_id = ?";
                break;
            case 'buy':
                $owner_query = "SELECT user_id FROM buy_form WHERE buy_id = ?";
                $delete_query = "DELETE FROM buy_form WHERE buy_id = ?";
                break;
            case 'exchange':
                $owner_query = "SELECT user_id FROM exchange_form WHERE exchange_id = ?";
                $delete_query = "DELETE FROM exchange_form WHERE exchange_id = ?";
                break;
            default:
                header("Location: marketplace.php");
                exit();
        }

        // Get post owner ID
        $stmt = $con->prepare($owner_query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($post_owner_id);
        $stmt->fetch();
        $stmt->close();

        // Check if the user is the owner of the post
        if ($user_id == $post_owner_id) {
            // Delete all comments related to this post
            $stmt = $con->prepare("DELETE FROM comments WHERE source_type = ? AND source_id = ?");
            $stmt->bind_param("si", $type, $id);
            $stmt->execute();
            $stmt->close();

            // Delete the post
            $stmt = $con->prepare($delete_query);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            // Redirect to marketplace listing page
            header("Location: marketplace.php?msg=deleted");
            exit();
        }
    }

    header("Location: marketpost-details.php?id=$id&type=$type");
    exit();
}


function timeElapsedString($datetime, $full = false)
{
    date_default_timezone_set('Asia/Kuala_Lumpur');
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    $weeks = floor($diff->d / 7);
    $diff->d -= $weeks * 7;

    $string = [
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute'
    ];
    $result = [];
    foreach ($string as $k => $v) {
        if ($k == 'w' && $weeks) $result[$k] = $weeks . ' ' . $v . ($weeks > 1 ? 's' : '');
        elseif ($k != 'w' && $diff->$k) $result[$k] = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
    }
    if (!$full) $result = array_slice($result, 0, 1);
    return $result ? implode(', ', $result) . ' ago' : 'just now';
}

function displayReplies($con, $comment_id, $parent_id = null, $level = 1)
{
    global $user_id;
    $sql = "SELECT r.*, u.user_name, u.profile_picture FROM comment_replies r JOIN users u ON r.user_id = u.user_id WHERE r.comment_id = ? AND " . ($parent_id === null ? "r.parent_reply_id IS NULL" : "r.parent_reply_id = ?") . " ORDER BY r.created_at ASC";
    $stmt = $con->prepare($sql);
    if ($parent_id === null) {
        $stmt->bind_param("i", $comment_id);
    } else {
        $stmt->bind_param("ii", $comment_id, $parent_id);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    echo "<div class='comment-thread level-$level'>";
    while ($reply = $result->fetch_assoc()) {
        $profile_picture = !empty($reply['profile_picture']) ? $reply['profile_picture'] : 'images/default-profile.png';
        echo "<div class='reply-wrapper comment-wrapper' style='margin-bottom: 20px; display: flex; gap: 10px; align-items: flex-start;'>";
        echo "<img src='" . htmlspecialchars($profile_picture) . "' alt='Profile' style='width:30px; height:30px; border-radius:50%; object-fit:cover;'>";
        echo "<div class='reply-inner'>";
        echo "<div class='menu-dots' onclick=\"toggleDropdown(this)\">&#8942;</div>";
        echo "<div class='dropdown-menu'>";
        if ($reply['user_id'] == $user_id) {
            echo "<form method='POST' style='margin: 0;'>
                    <input type='hidden' name='delete_reply_id' value='{$reply['reply_id']}'>
                    <button type='submit' class='dropdown-item' style='border:none; background:none; padding:8px 12px; width:100%; text-align:left;'>Delete</button>
                </form>";
        } else {
            echo "<a href='report_form.php?type=reply&id={$reply['reply_id']}&user_id={$reply['user_id']}' class='dropdown-item'>Report</a>";
        }
        echo "</div>";
        echo "<p><strong>" . htmlspecialchars($reply['user_name']);
        if (!empty($reply['reply_to']) && $level > 1) {
            echo " <span class='arrow'>&rsaquo;</span> <strong>" . htmlspecialchars($reply['reply_to']) . "</strong>";
        }
        echo ":</strong> " . htmlspecialchars($reply['reply']) . "</p>";
        echo "<small>" . timeElapsedString($reply['created_at']) . "</small> ";
        echo "<span onclick=\"toggleReplyBox('reply-{$reply['reply_id']}', '" . htmlspecialchars($reply['user_name']) . "')\" style='color:#3498db; cursor:pointer; font-size:14px;'>Reply</span>";
        echo "<form method='POST' class='reply-form' id='reply-{$reply['reply_id']}' style='display:none; margin-top:5px;'>";
        echo "<input type='hidden' name='comment_id' value='{$reply['comment_id']}'>";
        echo "<input type='hidden' name='reply_to' value='" . htmlspecialchars($reply['user_name']) . "'>";
        echo "<input type='hidden' name='parent_reply_id' value='{$reply['reply_id']}'>";
        echo "<textarea name='reply' placeholder='Reply to {$reply['user_name']}...' required></textarea>";
        echo "<button type='submit'>Reply</button></form>";
        displayReplies($con, $comment_id, $reply['reply_id'], $level + 1);
        echo "</div></div>";
    }
    echo "</div>";
    $stmt->close();
}

$comments = [];
$stmt = $con->prepare("SELECT c.*, u.user_name, u.profile_picture FROM comments c JOIN users u ON c.user_id = u.user_id WHERE c.source_type = ? AND c.source_id = ? ORDER BY c.created_at DESC");
$stmt->bind_param("si", $type, $id);
$stmt->execute();
$comments_result = $stmt->get_result();
while ($comment = $comments_result->fetch_assoc()) {
    $comments[] = $comment;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <title>Item Details - UniKL Serene</title>
    <style>
        /* General Reset */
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
            background-color: #f4f7f9;
            color: #333;
        }

        .content {
            margin-left: 250px;
            width: calc(100% - 250px);
            padding: 20px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }

        .details-panel {
            background: white;
            border-radius: 15px;
            padding: 20px;
            max-width: 800px;
            width: 100%;
            box-shadow: 0px 10px 20px rgba(0, 0, 0, 0.1);
        }

        .details-panel img {
            display: block;
            margin: 0 auto 20px;
            max-width: 100%;
            max-height: 300px;
            border-radius: 10px;
            object-fit: cover;
        }


        .section-title {
            font-size: 20px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 15px;
            border-bottom: 2px solid #3498db;
            padding-bottom: 5px;
        }

        .details-container {
            padding: 15px;
            background: #ffffff;
            border-radius: 10px;
            border: 1px solid #ddd;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            display: grid;
            grid-template-columns: 1fr;
            row-gap: 10px;
        }

        .details-container p {
            font-size: 15px;
            color: #444;
            line-height: 1.5;
        }

        .details-container p strong {
            font-weight: bold;
            color: #222;
        }


        .details-container a {
            color: #3498db;
            text-decoration: none;
        }

        .details-container a:hover {
            text-decoration: underline;
        }

        .back-button {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 15px;
            font-size: 16px;
            color: #fff;
            background-color: #3498db;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            text-decoration: none;
        }

        .back-button:hover {
            background-color: #2980b9;
        }

        @media (max-width: 768px) {
            .content {
                margin-left: 0;
                width: 100%;
                padding: 10px;
            }

            .details-panel {
                padding: 15px;
            }
        }

        .comment-box textarea {
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            margin-bottom: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        .comment-box button {
            padding: 8px 16px;
            background-color: #58afc9;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }


        .comment-wrapper {
            position: relative;
            background: #f9f9f9;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 10px;
        }

        .comment-section {
            margin-top: 20px;
        }

        .comment {
            border-top: 1px solid #ddd;
            padding: 10px 0;
            position: relative;

        }

        .textarea-wrapper {
            position: relative;
        }

        .textarea-wrapper textarea {
            width: 100%;
            padding: 10px 100px 10px 10px;
            /* Extra right padding for the button */
            height: 70px;
            resize: vertical;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-size: 14px;
        }

        .textarea-wrapper button {
            position: absolute;
            bottom: 20px;
            right: 10px;
            padding: 8px 12px;
            background-color: #58afc9;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
        }

        .textarea-wrapper button:hover {
            background-color: #469bb0;
        }


        .comment-thread {
            position: relative;
            padding-left: 15px;
            margin-top: 4px;
        }

        .comment-thread::before {
            content: "";
            position: absolute;
            top: 0;
            left: 6px;
            width: 2px;
            height: 100%;
            background-color: #ccc;
        }

        .reply-wrapper {
            position: relative;
            background: #f9f9f9;
            padding: 10px;
            border-radius: 6px;
            margin: 4px 0;
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }

        .reply-inner {
            margin-left: calc(20px * var(--level));
            flex: 1;
        }

        .menu-dots {
            position: absolute;
            top: 5px;
            right: 10px;
            font-size: 18px;
            cursor: pointer;
            color: #666;
            display: none;
        }

        .reply-wrapper:hover .menu-dots,
        .comment-wrapper:hover .menu-dots {
            display: block;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            background: white;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            z-index: 10;
            min-width: 100px;
        }

        .dropdown-menu .dropdown-item,
        .dropdown-menu a {
            display: block;
            padding: 8px 12px;
            color: #333;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }

        .dropdown-menu .dropdown-item:hover,
        .dropdown-menu a:hover {
            background-color: #f0f0f0;
        }

        .reply {
            margin-left: 20px;
            background: #f9f9f9;
            padding: 10px;
            border-left: 3px solid #ccc;
            border-radius: 4px;
            margin-top: 8px;
        }

        .arrow {
            font-weight: bold;
            color: rgb(50, 164, 240);
            margin: 0 4px;
        }

        .reply-toggle {
            color: #3498db;
            cursor: pointer;
            font-size: 14px;
            margin-left: 10px;
        }

        .replies-container {
            margin-top: 10px;
        }

        .replies-toggle {
            margin-top: 5px;
            margin-left: 20px;
        }
    </style>
</head>
<?php include 'headernmenu.php'; ?>

<body>
    <div class="content" id="content">
        <!-- Item Information -->
        <div class="details-panel">
            <?php if (!empty($row['image_url'])): ?>
                <img src="<?php echo htmlspecialchars($row['image_url']); ?>" alt="Uploaded Image">
            <?php else: ?>
                <img src="images/default-item.jpg" alt="Default Image">
            <?php endif; ?>

            <div class="details-container">
                <div class="section-title">Item Information</div>
                <p><strong>Item Name:</strong> <?php echo htmlspecialchars($row['item_name']); ?></p>
                <p><strong>Category:</strong> <?php echo htmlspecialchars($row['category']); ?></p>
                <p><strong>Post Type:</strong> <?php echo htmlspecialchars($row['post_type']); ?></p>
                <?php if ($row['post_type'] !== 'Buy'): ?>
                    <p><strong>Condition Rating:</strong> <?php echo htmlspecialchars($row['condition_rating']); ?></p>
                <?php endif; ?>
                <p><strong>Item Status:</strong> <?php echo htmlspecialchars($row['item_status']); ?></p>
                <p><strong><?php echo $row['post_type'] === 'Buy' ? 'Budget' : 'Price'; ?>:</strong> RM <?php echo htmlspecialchars($row['price']); ?></p>
                <p><strong>Description :</strong> <?php echo htmlspecialchars($row['description']); ?></p>
                <p><strong>Date Posted :</strong> <?php echo date("F j, Y, g:i a", strtotime($row['date_posted'])); ?></p>

                <?php
                // Check if the current user is the owner based on the post type
                $owner_id = null;
                switch ($type) {
                    case 'sell':
                        $stmt = $con->prepare("SELECT user_id FROM sell_form WHERE sell_id = ?");
                        break;
                    case 'buy':
                        $stmt = $con->prepare("SELECT user_id FROM buy_form WHERE buy_id = ?");
                        break;
                    case 'exchange':
                        $stmt = $con->prepare("SELECT user_id FROM exchange_form WHERE exchange_id = ?");
                        break;
                }
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->bind_result($owner_id);
                $stmt->fetch();
                $stmt->close();

                if ($user_id == $owner_id):
                ?>
                    <div class="post-actions" style="margin-top: 15px; display: flex; gap: 10px;">
                        <!-- <a href="edit_market.php?id=<?php echo $id; ?>&type=<?php echo $type; ?>" class="action-button" style="background-color: #3498db; color: white; padding: 8px 15px; border-radius: 5px; text-decoration: none;">Edit Post</a> -->
                        <form method="POST" onsubmit="return confirm('Are you sure you want to delete this post? This action cannot be undone.');">
                            <input type="hidden" name="delete_post" value="1">
                            <button type="submit" class="action-button" style="background-color: #e74c3c; color: white; padding: 8px 15px; border-radius: 5px; border: none; cursor: pointer;">Delete Post</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($row['post_type'] === 'Exchange'): ?>
            <div class="details-panel">
                <?php if (!empty($row['req_image_url'])): ?>
                    <img src="<?php echo htmlspecialchars($row['req_image_url']); ?>" alt="Uploaded Image">
                <?php else: ?>
                    <img src="images/default-item.jpg" alt="Default Image">
                <?php endif; ?>

                <div class="details-container">
                    <div class="section-title">Requested Exchange Item Details</div>
                    <p><strong>Category:</strong> <?php echo htmlspecialchars($row['req_category']); ?></p>
                    <p><strong>Item Name:</strong> <?php echo htmlspecialchars($row['req_name']); ?></p>
                    <p><strong>Preferred Condition:</strong> <?php echo htmlspecialchars($row['req_status']); ?></p>
                    <p><strong>Description:</strong> <?php echo htmlspecialchars($row['req_desc']); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- User Information -->
        <div class="details-panel">
            <div class="details-container">
                <div class="section-title">Posted By</div>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($row['name']); ?></p>
                <p><strong>Email:</strong> <a href="mailto:<?php echo htmlspecialchars($row['email']); ?>"><?php echo htmlspecialchars($row['email']); ?></a></p>
                <p><strong>Phone:</strong> <a href="tel:<?php echo htmlspecialchars($row['phonenum']); ?>"><?php echo htmlspecialchars($row['phonenum']); ?></a></p>
            </div>

            <hr style="margin: 20px 0; border: 0; border-top: 1px solid #ccc;">

            <div class="details-container comment-box">
                <h3>Leave a Comment</h3>
                <form method="POST">
                    <div class="textarea-wrapper">
                        <textarea name="comment" placeholder="Write a comment..." required></textarea>
                        <button type="submit" title="Post Comment"><i class="fas fa-arrow-up"></i></button>
                    </div>
                </form>

                <?php if (!empty($comments)): ?>
                    <div class="section-title">Comments</div>
                    <?php foreach ($comments as $comment): ?>
                        <?php
                        $reply_stmt = $con->prepare("SELECT COUNT(*) FROM comment_replies WHERE comment_id = ?");
                        $reply_stmt->bind_param("i", $comment['comment_id']);
                        $reply_stmt->execute();
                        $reply_stmt->bind_result($reply_count);
                        $reply_stmt->fetch();
                        $reply_stmt->close();

                        // Fetch user profile picture
                        $pic_stmt = $con->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
                        $pic_stmt->bind_param("i", $comment['user_id']);
                        $pic_stmt->execute();
                        $pic_result = $pic_stmt->get_result();
                        $pic_row = $pic_result->fetch_assoc();
                        $profile_picture = !empty($pic_row['profile_picture']) ? $pic_row['profile_picture'] : 'images/default-profile.png';
                        $pic_stmt->close();
                        ?>
                        <div class="comment comment-wrapper" style="margin-bottom: 20px; display: flex; gap: 10px; align-items: flex-start;">
                            <img src="<?= htmlspecialchars($profile_picture) ?>" alt="Profile" style="width:30px; height:30px; border-radius:50%; object-fit:cover;">
                            <div style="flex-grow:1;">
                                <div class="menu-dots" onclick="toggleDropdown(this)">&#8942;</div>
                                <div class="dropdown-menu">
                                    <?php if ($comment['user_id'] == $user_id): ?>
                                        <form method="POST" style="margin: 0;">
                                            <input type="hidden" name="delete_comment_id" value="<?= $comment['comment_id'] ?>">
                                            <button type="submit" class="dropdown-item" style="border:none; background:none; padding:8px 12px; width:100%; text-align:left;">Delete</button>
                                        </form>
                                    <?php else: ?>
                                        <a href='report_form.php?type=comment&id=<?php echo $comment['comment_id']; ?>&user_id=<?php echo $comment['user_id']; ?>' class="dropdown-item">Report</a>
                                    <?php endif; ?>
                                </div>

                                <p><strong><?= htmlspecialchars($comment['user_name']) ?>:</strong> <?= htmlspecialchars($comment['comment']) ?></p>
                                <small><?= timeElapsedString($comment['created_at']) ?></small>

                                <span onclick="toggleReplyBox('reply-comment-<?= $comment['comment_id'] ?>', '<?= htmlspecialchars($comment['user_name']) ?>')" style="color:#3498db; cursor:pointer; font-size:14px; margin-left:10px;">Reply</span>

                                <?php if ($reply_count > 0): ?>
                                    <span onclick="toggleReplies('replies-<?= $comment['comment_id'] ?>', 'toggle-text-<?= $comment['comment_id'] ?>')" style="color:#3498db; cursor:pointer; font-size:14px; margin-left:10px;" id="toggle-text-<?= $comment['comment_id'] ?>">View <?= $reply_count ?> replies</span>
                                <?php endif; ?>

                                <form method="POST" class="reply-form" id="reply-comment-<?= $comment['comment_id'] ?>" style="display:none; margin-top:10px;">
                                    <input type="hidden" name="comment_id" value="<?= $comment['comment_id'] ?>">
                                    <input type="hidden" name="reply_to" value="<?= htmlspecialchars($comment['user_name']) ?>">
                                    <textarea name="reply" placeholder="Reply to <?= htmlspecialchars($comment['user_name']) ?>..." required></textarea>
                                    <button type="submit">Reply</button>
                                </form>

                                <?php if ($reply_count > 0): ?>
                                    <div class="replies" id="replies-<?= $comment['comment_id'] ?>" style="margin-top: 10px; display: none;">
                                        <?php displayReplies($con, $comment['comment_id']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <a href="marketpost.php" class="back-button">Back</a>
    </div>

</body>

<script>
    function toggleReplyBox(id, username) {
        const form = document.getElementById(id);
        const textarea = form.querySelector('textarea');
        if (form.style.display === "none") {
            form.style.display = "block";
            textarea.placeholder = "Reply to " + username + "...";
            textarea.focus();
        } else {
            form.style.display = "none";
        }
    }

    function toggleReplies(id, toggleTextId) {
        const section = document.getElementById(id);
        const toggle = document.getElementById(toggleTextId);
        if (section.style.display === "none") {
            section.style.display = "block";
            toggle.innerText = "Hide Replies";
        } else {
            section.style.display = "none";
            toggle.innerText = "View Replies";
        }
    }

    function toggleDropdown(el) {
        const dropdown = el.nextElementSibling;
        dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            if (menu !== dropdown) menu.style.display = 'none';
        });
    }

    window.onclick = function(event) {
        if (!event.target.matches('.menu-dots')) {
            document.querySelectorAll('.dropdown-menu').forEach(menu => menu.style.display = 'none');
        }
    }
</script>

</html>