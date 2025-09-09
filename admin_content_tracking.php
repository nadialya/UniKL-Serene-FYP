<?php
// Start output buffering to prevent headers already sent warnings
ob_start();

// Include the admin header
include 'admin_header.php';

// Initialize variables
$content_type = isset($_GET['type']) ? $_GET['type'] : 'all';
$duration = isset($_GET['duration']) ? $_GET['duration'] : 'all';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 10;
$offset = ($page - 1) * $items_per_page;

// Handle post deletion
if (isset($_POST['delete_post']) && isset($_POST['post_id']) && isset($_POST['post_type'])) {
    $post_id = (int)$_POST['post_id'];
    $post_type = $_POST['post_type'];

    // Determine the table and id column based on post type
    switch ($post_type) {
        case 'item':
            $table = 'lost_items';
            $id_column = 'report_id';
            break;
        case 'housing':
            $table = 'housing_form';
            $id_column = 'housing_id';
            break;
        case 'sell':
            $table = 'sell_form';
            $id_column = 'sell_id';
            break;
        case 'buy':
            $table = 'buy_form';
            $id_column = 'buy_id';
            break;
        case 'exchange':
            $table = 'exchange_form';
            $id_column = 'exchange_id';
            break;
        default:
            // Invalid post type
            $message = "Invalid post type.";
            $message_class = "error";
            break;
    }

    if (isset($table) && isset($id_column)) {
        // Delete the post
        $delete_query = "DELETE FROM $table WHERE $id_column = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param('i', $post_id);

        if ($stmt->execute()) {
            // Delete associated comments
            $delete_comments_query = "DELETE FROM comments WHERE source_type = ? AND source_id = ?";
            $comments_stmt = $conn->prepare($delete_comments_query);
            $comments_stmt->bind_param('si', $post_type, $post_id);
            $comments_stmt->execute();
            $comments_stmt->close();

            $message = "Post deleted successfully!";
            $message_class = "success";
        } else {
            $message = "Error deleting post: " . $conn->error;
            $message_class = "error";
        }
        $stmt->close();
    }
}

// Build the SQL query based on content type and duration filter
// We need to use UNION to combine data from different tables
$query_parts = [];
$count_query_parts = [];
$params = [];
$types = '';

// Duration filter clause
$duration_clause = '';
if ($duration !== 'all') {
    $days = 0;
    switch ($duration) {
        case '7days':
            $days = 7;
            break;
        case '30days':
            $days = 30;
            break;
        case '90days':
            $days = 90;
            break;
        case 'older':
            $days = 90; // More than 90 days
            $duration_clause = "date_posted < DATE_SUB(NOW(), INTERVAL ? DAY)";
            break;
    }

    if ($duration !== 'older') {
        $duration_clause = "date_posted >= DATE_SUB(NOW(), INTERVAL ? DAY)";
    }

    $params[] = $days;
    $types .= 'i';
}

// Content type filter
if ($content_type === 'all' || $content_type === 'item') {
    $item_query = "SELECT 
                      report_id AS id, 
                      'item' AS post_type, 
                      item_name AS title, 
                      category, 
                      created_at AS date_posted, 
                      user_id,
                      DATEDIFF(NOW(), created_at) AS days_active
                   FROM 
                      lost_items";

    $item_count_query = "SELECT COUNT(*) FROM lost_items";

    if (!empty($duration_clause)) {
        $item_query .= " WHERE " . str_replace('date_posted', 'created_at', $duration_clause);
        $item_count_query .= " WHERE " . str_replace('date_posted', 'created_at', $duration_clause);
    }

    $query_parts[] = $item_query;
    $count_query_parts[] = $item_count_query;
}

if ($content_type === 'all' || $content_type === 'housing') {
    $housing_query = "SELECT 
                         housing_id AS id, 
                         'housing' AS post_type, 
                         title, 
                         property_type AS category, 
                         date_posted, 
                         user_id,
                         DATEDIFF(NOW(), date_posted) AS days_active
                      FROM 
                         housing_form";

    $housing_count_query = "SELECT COUNT(*) FROM housing_form";

    if (!empty($duration_clause)) {
        $housing_query .= " WHERE " . $duration_clause;
        $housing_count_query .= " WHERE " . $duration_clause;
    }

    $query_parts[] = $housing_query;
    $count_query_parts[] = $housing_count_query;
}

if ($content_type === 'all' || $content_type === 'marketplace') {
    // Sell posts
    $sell_query = "SELECT 
                      sell_id AS id, 
                      'sell' AS post_type, 
                      item_name AS title, 
                      category, 
                      date_posted, 
                      user_id,
                      DATEDIFF(NOW(), date_posted) AS days_active
                   FROM 
                      sell_form";

    $sell_count_query = "SELECT COUNT(*) FROM sell_form";

    if (!empty($duration_clause)) {
        $sell_query .= " WHERE " . $duration_clause;
        $sell_count_query .= " WHERE " . $duration_clause;
    }

    $query_parts[] = $sell_query;
    $count_query_parts[] = $sell_count_query;

    // Buy posts
    $buy_query = "SELECT 
                     buy_id AS id, 
                     'buy' AS post_type, 
                     item_name AS title, 
                     category, 
                     date_posted, 
                     user_id,
                     DATEDIFF(NOW(), date_posted) AS days_active
                  FROM 
                     buy_form";

    $buy_count_query = "SELECT COUNT(*) FROM buy_form";

    if (!empty($duration_clause)) {
        $buy_query .= " WHERE " . $duration_clause;
        $buy_count_query .= " WHERE " . $duration_clause;
    }

    $query_parts[] = $buy_query;
    $count_query_parts[] = $buy_count_query;

    // Exchange posts
    $exchange_query = "SELECT 
                          exchange_id AS id, 
                          'exchange' AS post_type, 
                          item_name AS title, 
                          item_category AS category, 
                          date_posted, 
                          user_id,
                          DATEDIFF(NOW(), date_posted) AS days_active
                       FROM 
                          exchange_form";

    $exchange_count_query = "SELECT COUNT(*) FROM exchange_form";

    if (!empty($duration_clause)) {
        $exchange_query .= " WHERE " . $duration_clause;
        $exchange_count_query .= " WHERE " . $duration_clause;
    }

    $query_parts[] = $exchange_query;
    $count_query_parts[] = $exchange_count_query;
}

// Combine the queries with UNION
$total_posts = 0;

if (!empty($count_query_parts)) {
    foreach ($count_query_parts as $count_query) {
        $stmt = $conn->prepare($count_query);
        if (!empty($duration_clause)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        $total_posts += $count;
    }
}

$total_pages = ceil($total_posts / $items_per_page);

// Combine all query parts with UNION
$final_query = '';
if (!empty($query_parts)) {
    $final_query = implode(' UNION ALL ', $query_parts);
    $final_query .= " ORDER BY date_posted DESC LIMIT ?, ?";
}

// Prepare and execute the final query
$posts = [];
$usernames = [];

if (!empty($final_query)) {
    // Add pagination parameters
    $limit_params = [$offset, $items_per_page];
    $limit_types = 'ii';

    // Combine all parameters
    $all_params = array_merge($params, $params, $params, $params, $params, $limit_params);
    // Repeat the types for each query part
    $all_types = str_repeat($types, count($query_parts)) . $limit_types;

    $stmt = $conn->prepare($final_query);
    if (!empty($all_params)) {
        $stmt->bind_param($all_types, ...$all_params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $posts[] = $row;
        // Collect user IDs to fetch usernames
        if (!array_key_exists($row['user_id'], $usernames)) {
            $usernames[$row['user_id']] = '';
        }
    }
    $stmt->close();

    // Fetch usernames for all users
    if (!empty($usernames)) {
        $user_ids = array_keys($usernames);
        $placeholders = implode(',', array_fill(0, count($user_ids), '?'));
        $user_query = "SELECT user_id, user_name FROM users WHERE user_id IN ($placeholders)";

        $stmt = $conn->prepare($user_query);
        $stmt->bind_param(str_repeat('i', count($user_ids)), ...$user_ids);
        $stmt->execute();
        $user_result = $stmt->get_result();

        while ($user = $user_result->fetch_assoc()) {
            $usernames[$user['user_id']] = $user['user_name'];
        }
        $stmt->close();
    }
}
?>

<style>
    .content-tracking-container {
        margin: 20px;
    }

    .filter-bar {
        display: flex;
        margin-bottom: 20px;
        background-color: white;
        padding: 15px;
        border-radius: 5px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        flex-wrap: wrap;
        gap: 15px;
    }

    .filter-section {
        margin-right: 20px;
    }

    .filter-label {
        font-weight: bold;
        margin-bottom: 5px;
        display: block;
    }

    .filter-select {
        padding: 8px;
        border-radius: 4px;
        border: 1px solid #ddd;
        background-color: white;
    }

    .content-table {
        width: 100%;
        border-collapse: collapse;
        background-color: white;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .content-table th,
    .content-table td {
        padding: 15px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }

    .content-table th {
        background-color: #00205b;
        color: white;
    }

    .content-table tr:hover {
        background-color: #f5f5f5;
    }

    .post-type-badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: bold;
        text-align: center;
    }

    .post-type-item {
        background-color: #3498db;
        color: white;
    }

    .post-type-housing {
        background-color: #2ecc71;
        color: white;
    }

    .post-type-sell,
    .post-type-buy,
    .post-type-exchange {
        background-color: #f39c12;
        color: white;
    }

    .days-active {
        font-weight: bold;
    }

    .days-old {
        color: #e74c3c;
    }

    .days-moderate {
        color: #f39c12;
    }

    .days-recent {
        color: #2ecc71;
    }

    .action-button {
        padding: 5px 10px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 12px;
        background-color: #e74c3c;
        color: white;
    }

    .pagination {
        display: flex;
        justify-content: center;
        margin-top: 20px;
    }

    .pagination a,
    .pagination span {
        display: inline-block;
        padding: 8px 12px;
        margin: 0 5px;
        border-radius: 4px;
        background-color: white;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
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

    .empty-state {
        text-align: center;
        padding: 50px;
        background-color: white;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .message {
        padding: 10px 15px;
        border-radius: 5px;
        margin-bottom: 20px;
    }

    .success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .action-menu-dots {
        cursor: pointer;
        font-size: 18px;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background-color: #f1f1f1;
        margin: 0 auto;
    }

    .action-menu-dots:hover {
        background-color: #e0e0e0;
    }

    .action-dropdown {
        display: none;
        position: absolute;
        right: 10px;
        background: white;
        border: 1px solid #ddd;
        border-radius: 5px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        z-index: 10;
        min-width: 150px;
    }

    .action-dropdown form {
        margin: 0;
    }

    .action-dropdown button {
        display: block;
        width: 100%;
        text-align: left;
        padding: 8px 12px;
        background: none;
        border: none;
        cursor: pointer;
        font-size: 14px;
        color: #333;
    }

    .action-dropdown button:hover {
        background-color: #f5f5f5;
    }

    .action-dropdown .delete-action:hover {
        background-color: #feebeb;
        color: #e74c3c;
    }

    .action-dropdown .view-action:hover {
        background-color: #e8f4fc;
        color: #3498db;
    }

    .actions-cell {
        position: relative;
    }
</style>

<div class="content-tracking-container">
    <h1>Content Duration Tracking</h1>

    <?php if (isset($message)): ?>
        <div class="message <?php echo $message_class; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="filter-bar">
        <form method="GET" action="">
            <div class="filter-section">
                <label for="content-type" class="filter-label">Content Type:</label>
                <select id="content-type" name="type" class="filter-select" onchange="this.form.submit()">
                    <option value="all" <?php echo $content_type === 'all' ? 'selected' : ''; ?>>All Content</option>
                    <option value="item" <?php echo $content_type === 'item' ? 'selected' : ''; ?>>Lost & Found</option>
                    <option value="housing" <?php echo $content_type === 'housing' ? 'selected' : ''; ?>>Housing</option>
                    <option value="marketplace" <?php echo $content_type === 'marketplace' ? 'selected' : ''; ?>>Marketplace</option>
                </select>
            </div>

            <div class="filter-section">
                <label for="duration" class="filter-label">Duration:</label>
                <select id="duration" name="duration" class="filter-select" onchange="this.form.submit()">
                    <option value="all" <?php echo $duration === 'all' ? 'selected' : ''; ?>>All Time</option>
                    <option value="7days" <?php echo $duration === '7days' ? 'selected' : ''; ?>>Last 7 Days</option>
                    <option value="30days" <?php echo $duration === '30days' ? 'selected' : ''; ?>>Last 30 Days</option>
                    <option value="90days" <?php echo $duration === '90days' ? 'selected' : ''; ?>>Last 90 Days</option>
                    <option value="older" <?php echo $duration === 'older' ? 'selected' : ''; ?>>Older than 90 Days</option>
                </select>
            </div>

            <!-- Keep current page if it exists -->
            <?php if (isset($_GET['page'])): ?>
                <input type="hidden" name="page" value="<?php echo $page; ?>">
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($posts)): ?>
        <div class="empty-state">
            <h2>No content found</h2>
            <p>There is no content matching your current filters.</p>
        </div>
    <?php else: ?>
        <table class="content-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Type</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Posted By</th>
                    <th>Posted Date</th>
                    <th>Days Active</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($posts as $post): ?>
                    <?php
                    $post_date = new DateTime($post['date_posted']);
                    $days_class = '';
                    if ($post['days_active'] > 90) {
                        $days_class = 'days-old';
                    } elseif ($post['days_active'] > 30) {
                        $days_class = 'days-moderate';
                    } else {
                        $days_class = 'days-recent';
                    }
                    ?>
                    <tr>
                        <td><?php echo $post['id']; ?></td>
                        <td>
                            <span class="post-type-badge post-type-<?php echo $post['post_type']; ?>">
                                <?php echo ucfirst($post['post_type']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($post['title']); ?></td>
                        <td><?php echo htmlspecialchars($post['category']); ?></td>
                        <td><?php echo htmlspecialchars($usernames[$post['user_id']] ?? 'Unknown'); ?></td>
                        <td><?php echo $post_date->format('M d, Y'); ?></td>
                        <td>
                            <span class="days-active <?php echo $days_class; ?>">
                                <?php echo $post['days_active']; ?> days
                            </span>
                        </td>
                        <td class="actions-cell">
                            <div class="action-menu-dots" onclick="toggleActionMenu(this)">&#8942;</div>
                            <div class="action-dropdown">
                                <?php
                                // Determine view URL based on post type
                                $view_url = '#';
                                switch ($post['post_type']) {
                                    case 'item':
                                        $view_url = "item-details.php?id=" . $post['id'];
                                        break;
                                    case 'housing':
                                        $view_url = "housingpost-details.php?id=" . $post['id'];
                                        break;
                                    case 'sell':
                                    case 'buy':
                                    case 'exchange':
                                        $view_url = "marketpost-details.php?id=" . $post['id'] . "&type=" . $post['post_type'];
                                        break;
                                }
                                ?>

                                <form method="POST" onsubmit="return confirm('Are you sure you want to delete this post? This action cannot be undone.');">
                                    <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                    <input type="hidden" name="post_type" value="<?php echo $post['post_type']; ?>">
                                    <button type="submit" name="delete_post" class="delete-action">
                                        <i class="fas fa-trash"></i> Delete Post
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?type=<?php echo $content_type; ?>&duration=<?php echo $duration; ?>&page=<?php echo $page - 1; ?>">Previous</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="active"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?type=<?php echo $content_type; ?>&duration=<?php echo $duration; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?type=<?php echo $content_type; ?>&duration=<?php echo $duration; ?>&page=<?php echo $page + 1; ?>">Next</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
    function toggleActionMenu(el) {
        // Close all other dropdown menus first
        document.querySelectorAll('.action-dropdown').forEach(dropdown => {
            if (dropdown !== el.nextElementSibling) {
                dropdown.style.display = 'none';
            }
        });

        // Toggle the clicked dropdown
        const dropdown = el.nextElementSibling;
        dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    }

    // Close all dropdowns when clicking elsewhere on the page
    document.addEventListener('click', function(event) {
        if (!event.target.matches('.action-menu-dots')) {
            document.querySelectorAll('.action-dropdown').forEach(dropdown => {
                dropdown.style.display = 'none';
            });
        }
    });
</script>

<?php include 'admin_footer.php'; ?>