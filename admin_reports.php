<?php
// Start output buffering to prevent "headers already sent" warnings
ob_start();

// Include the admin header
include 'admin_header.php';

// Initialize variables
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'pending';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 10;
$offset = ($page - 1) * $items_per_page;

// Update report status if requested
if (isset($_POST['action']) && isset($_POST['report_id'])) {
    $report_id = (int)$_POST['report_id'];
    $action = $_POST['action'];

    if ($action === 'dismiss') {
        $status = 'dismissed';

        $update_query = "UPDATE reports SET status = ?, updated_at = NOW() WHERE report_id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param('si', $status, $report_id);
        $stmt->execute();
        $stmt->close();

        // Redirect to refresh the page
        header("Location: admin_reports.php?status=$status_filter&page=$page");
        exit();
    } elseif ($action === 'action') {
        // Instead of updating status here, redirect to action page
        header("Location: admin_report_action.php?report_id=$report_id&return_status=$status_filter&return_page=$page");
        exit();
    } elseif ($action === 'review') {
        $status = 'reviewed';

        $update_query = "UPDATE reports SET status = ?, updated_at = NOW() WHERE report_id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param('si', $status, $report_id);
        $stmt->execute();
        $stmt->close();

        // Redirect to refresh the page
        header("Location: admin_reports.php?status=$status_filter&page=$page");
        exit();
    } elseif ($action === 'restore') {
        $status = 'pending';

        $update_query = "UPDATE reports SET status = ?, updated_at = NOW() WHERE report_id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param('si', $status, $report_id);
        $stmt->execute();
        $stmt->close();

        // Redirect to refresh the page
        header("Location: admin_reports.php?status=$status_filter&page=$page");
        exit();
    }
}

// Count total reports for pagination
$count_query = "SELECT COUNT(*) as total FROM reports";
if ($status_filter !== 'all') {
    $count_query .= " WHERE status = '$status_filter'";
}
$count_result = $conn->query($count_query);
$total_reports = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_reports / $items_per_page);

// Get reports based on filter
$query = "SELECT r.*, 
          u1.user_name as reporter_name, 
          u2.user_name as reported_user_name,
          (SELECT COUNT(*) FROM reports WHERE reported_user_id = r.reported_user_id AND reported_user_id IS NOT NULL) AS report_count
          FROM reports r
          LEFT JOIN users u1 ON r.reporter_id = u1.user_id
          LEFT JOIN users u2 ON r.reported_user_id = u2.user_id";

if ($status_filter !== 'all') {
    $query .= " WHERE r.status = '$status_filter'";
}

$query .= " ORDER BY r.created_at DESC LIMIT $offset, $items_per_page";
$result = $conn->query($query);
?>

<style>
    .reports-container {
        margin: 20px;
    }

    .filter-bar {
        display: flex;
        margin-bottom: 20px;
        background-color: white;
        padding: 15px;
        border-radius: 5px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .filter-button {
        padding: 8px 16px;
        margin-right: 10px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        background-color: #f1f1f1;
        text-decoration: none;
        color: #333;
    }

    .filter-button.active {
        background-color: #00205b;
        color: white;
    }

    .reports-table {
        width: 100%;
        border-collapse: collapse;
        background-color: white;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .reports-table th,
    .reports-table td {
        padding: 15px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }

    .reports-table th {
        background-color: #00205b;
        color: white;
    }

    .reports-table tr:hover {
        background-color: #f5f5f5;
    }

    .status-badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: bold;
    }

    .status-pending {
        background-color: #f39c12;
        color: white;
    }

    .status-reviewed {
        background-color: #3498db;
        color: white;
    }

    .status-dismissed {
        background-color: #7f8c8d;
        color: white;
    }

    .status-actioned {
        background-color: #2ecc71;
        color: white;
    }

    .action-button {
        padding: 5px 10px;
        margin-right: 5px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 12px;
    }

    .action-review {
        background-color: #3498db;
        color: white;
    }

    .action-dismiss {
        background-color: #7f8c8d;
        color: white;
    }

    .action-take {
        background-color: #2ecc71;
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

    .view-details {
        color: #3498db;
        text-decoration: none;
    }

    .view-details:hover {
        text-decoration: underline;
    }

    .high-reports {
        color: #e74c3c;
        font-weight: bold;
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
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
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
    
    .action-dropdown .action-review:hover {
        background-color: #e8f4fc;
        color: #3498db;
    }
    
    .action-dropdown .action-dismiss:hover {
        background-color: #f5f5f5;
        color: #7f8c8d;
    }
    
    .action-dropdown .action-take:hover {
        background-color: #eafaf1;
        color: #2ecc71;
    }
    
    .action-dropdown .action-restore:hover {
        background-color: #e8f4fc;
        color: #3498db;
    }
    
    .actions-cell {
        position: relative;
    }
</style>

<div class="reports-container">
    <h1>Reports Management</h1>

    <div class="filter-bar">
        <a href="?status=pending" class="filter-button <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">
            Pending
        </a>
        <a href="?status=reviewed" class="filter-button <?php echo $status_filter === 'reviewed' ? 'active' : ''; ?>">
            Reviewed
        </a>
        <a href="?status=dismissed" class="filter-button <?php echo $status_filter === 'dismissed' ? 'active' : ''; ?>">
            Dismissed
        </a>
        <a href="?status=actioned" class="filter-button <?php echo $status_filter === 'actioned' ? 'active' : ''; ?>">
            Actioned
        </a>
        <a href="?status=all" class="filter-button <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
            All Reports
        </a>
    </div>

    <?php if ($result && $result->num_rows > 0): ?>
        <table class="reports-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Type</th>
                    <th>Reported By</th>
                    <th>Reported User</th>
                    <th>Report Count</th>
                    <th>Reason</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($report = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $report['report_id']; ?></td>
                        <td>
                            <?php echo ucfirst(htmlspecialchars($report['source_type'])); ?>
                            <a href="#" class="view-details"
                                onclick="viewReportDetails(<?php echo $report['report_id']; ?>)">
                                View Details
                            </a>
                        </td>
                        <td><?php echo htmlspecialchars($report['reporter_name']); ?></td>
                        <td>
                            <?php if ($report['reported_user_name']): ?>
                                <?php echo htmlspecialchars($report['reported_user_name']); ?>
                            <?php else: ?>
                                <em>Not specified</em>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($report['reported_user_id']): ?>
                                <span class="<?php echo $report['report_count'] > 2 ? 'high-reports' : ''; ?>">
                                    <?php echo $report['report_count']; ?> report(s)
                                </span>
                            <?php else: ?>
                                <em>N/A</em>
                            <?php endif; ?>
                        </td>
                        <td><?php echo ucfirst(htmlspecialchars($report['reason'])); ?></td>
                        <td><?php echo date('M d, Y H:i', strtotime($report['created_at'])); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $report['status']; ?>">
                                <?php echo ucfirst($report['status']); ?>
                            </span>
                        </td>
                        <td class="actions-cell">
                            <div class="action-menu-dots" onclick="toggleActionMenu(this)">&#8942;</div>
                            <div class="action-dropdown">
                                <?php if ($report['status'] === 'pending'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="report_id" value="<?php echo $report['report_id']; ?>">
                                        <input type="hidden" name="action" value="review">
                                        <button type="submit" class="action-review">
                                            <i class="fas fa-check"></i> Mark Reviewed
                                        </button>
                                    </form>
                                    <form method="POST">
                                        <input type="hidden" name="report_id" value="<?php echo $report['report_id']; ?>">
                                        <input type="hidden" name="action" value="dismiss">
                                        <button type="submit" class="action-dismiss">
                                            <i class="fas fa-times"></i> Dismiss
                                        </button>
                                    </form>
                                    <form method="POST">
                                        <input type="hidden" name="report_id" value="<?php echo $report['report_id']; ?>">
                                        <input type="hidden" name="action" value="action">
                                        <button type="submit" class="action-take">
                                            <i class="fas fa-exclamation-triangle"></i> Take Action
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST">
                                        <input type="hidden" name="report_id" value="<?php echo $report['report_id']; ?>">
                                        <input type="hidden" name="action" value="restore">
                                        <button type="submit" class="action-restore">
                                            <i class="fas fa-undo"></i> Restore to Pending
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?status=<?php echo $status_filter; ?>&page=<?php echo $page - 1; ?>">Previous</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?status=<?php echo $status_filter; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <a href="?status=<?php echo $status_filter; ?>&page=<?php echo $page + 1; ?>">Next</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h2>No reports found</h2>
            <p>There are no <?php echo $status_filter !== 'all' ? $status_filter : ''; ?> reports at the moment.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Report Details Modal (can be implemented with JavaScript) -->
<div id="reportDetailsModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 1000;">
    <div style="position: relative; background-color: white; margin: 10% auto; padding: 20px; width: 60%; border-radius: 8px; max-width: 700px;">
        <span onclick="closeModal()" style="position: absolute; top: 10px; right: 20px; font-size: 24px; cursor: pointer;">&times;</span>
        <h2>Report Details</h2>
        <div id="reportDetailsContent"></div>
    </div>
</div>

<script>
    function viewReportDetails(reportId) {
        const modal = document.getElementById('reportDetailsModal');
        const content = document.getElementById('reportDetailsContent');

        content.innerHTML = `<p>Loading details for report #${reportId}...</p>`;
        modal.style.display = 'block';

        // Fetch the report details using AJAX
        fetch(`get_report_details.php?id=${reportId}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    content.innerHTML = `<p class="error">${data.error}</p>`;
                    return;
                }

                // Format the report details nicely
                content.innerHTML = `
                    <div style="margin-bottom: 20px; padding: 15px; background-color: #f9f9f9; border-radius: 5px;">
                        <p><strong>Report ID:</strong> ${data.report_id}</p>
                        <p><strong>Reported Content Type:</strong> ${data.source_type}</p>
                        <p><strong>Reported Content:</strong> ${data.content_description || 'Not available'}</p>
                        <p><strong>Reported By:</strong> ${data.reporter_name}</p>
                        <p><strong>Reported User:</strong> ${data.reported_user_name || 'Not specified'}</p>
                        ${data.reported_user_name ? `<p><strong>Total Reports Against User:</strong> <span class="${data.report_count > 2 ? 'high-reports' : ''}">${data.report_count} report(s)</span></p>` : ''}
                        <p><strong>Date Reported:</strong> ${data.created_at}</p>
                        <p><strong>Status:</strong> <span class="status-badge status-${data.status}">${data.status}</span></p>
                    </div>
                    
                    <h3>Report Reason</h3>
                    <p style="margin-bottom: 20px;">${data.reason}</p>
                    
                    <h3>Additional Details</h3>
                    <p style="margin-bottom: 20px;">${data.description}</p>
                    
                    <div style="display: flex; justify-content: flex-end; gap: 10px;">
                        <button onclick="closeModal()" style="padding: 8px 16px; background-color: #f1f1f1; border: none; border-radius: 4px; cursor: pointer;">Close</button>
                        ${data.status === 'pending' ? `
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="report_id" value="${data.report_id}">
                                <input type="hidden" name="action" value="dismiss">
                                <button type="submit" style="padding: 8px 16px; color:white; background-color: #7f8c8d; border: none; border-radius: 4px; cursor: pointer;">Dismiss</button>
                            </form>
                            
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="report_id" value="${data.report_id}">
                                <input type="hidden" name="action" value="action">
                                <button type="submit" style="padding: 8px 16px; color:white; background-color: #2ecc71; border: none; border-radius: 4px; cursor: pointer;">Take Action</button>
                            </form>
                        ` : ''}
                    </div>
                `;
            })
            .catch(error => {
                content.innerHTML = `<p class="error">Error loading report details: ${error.message}</p>`;
            });
    }

    function closeModal() {
        document.getElementById('reportDetailsModal').style.display = 'none';       
    }

    // Close the modal when clicking outside of it
    window.onclick = function(event) {
        const modal = document.getElementById('reportDetailsModal');
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    }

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