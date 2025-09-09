<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'db_connection.php';

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$order = ($sort === 'oldest') ? 'ASC' : 'DESC';

// Fetch housing posts
$housing_sql = "SELECT housing_id AS id, title, post_type, property_type AS category, rental_price,date_posted, image_url FROM housing_form";

if ($filter !== 'all') {
    $housing_sql .= " WHERE post_type = ?";
}
$housing_sql .= " ORDER BY date_posted $order";

$stmt = $con->prepare($housing_sql);
if ($filter !== 'all') {
    $stmt->bind_param('s', $filter);
}
$stmt->execute();
$housing_results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Item List - UniKL Serene</title>
    <style>
        /* Reset and global styles */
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

        /* Sidebar Navigation */
        .content {
            margin-left: 250px;
            padding: 30px;
            flex: 1;
            background-color: #f5f8fa;
            margin-top: 5px;
            transition: margin-left 0.3s ease, width 0.3s ease;
        }


        .content.expanded {
            margin-left: 0;
            /* Remove margin when sidebar is hidden */
        }

        .main-content-panel {
            text-align: center;
        }

        .main-content-panel h1 {
            font-size: 36px;
            color: #58afc9;
            margin-bottom: 15px;
        }

        .main-content-panel p {
            font-size: 18px;
            color: #666;
            margin-bottom: 30px;
        }

        .panel-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            justify-content: center;
        }

        .panel {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            padding: 15px;
            box-shadow: 0px 8px 20px rgba(0, 0, 0, 0.15);
            display: flex;
            flex-direction: column;
            align-items: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .panel img {
            max-width: 100%;
            height: 200px;
            border-radius: 10px;
            object-fit: cover;
            margin-bottom: 15px;
        }

        .panel-content {
            text-align: center;
            margin-top: 10px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .item-title {
            font-size: 20px;
            color: #444;
            margin-bottom: 20px;
        }

        .item-post-type {
            font-size: 16px;
            color: #333;
        }

        .view-more {
            margin-top: 15px;
            padding: 10px 15px;
            background-color: #58afc9;
            color: #fff;
            text-decoration: none;
            border-radius: 5px;
            font-size: 16px;
            transition: background-color 0.3s ease;
        }

        .view-more:hover {
            background-color: #48a2b5;
        }

        .panel:hover {
            transform: translateY(-5px);
            box-shadow: 0px 8px 30px rgba(0, 0, 0, 0.2);
        }

        @media (max-width: 1200px) {
            .panel-container {
                grid-template-columns: repeat(3, 1fr);
                /* Adjust to 4 panels per row for smaller screens */
            }
        }

        @media (max-width: 768px) {
            .panel-container {
                grid-template-columns: repeat(2, 1fr);
                /* Adjust to 2 panels per row for mobile */
            }

            .content {
                width: 100%;
                /* Use full width on smaller screens */
                padding: 10px;
            }
        }

        .header-banner {
            background: linear-gradient(135deg, #d2e9f7, #a7c7e7, rgb(119, 147, 175));
            color: #fff;
            text-align: center;
            padding: 30px 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0px 8px 25px rgba(0, 0, 0, 0.2);
            animation: fadeIn 1s ease-in-out;
        }

        .header-banner h1 {
            font-size: 40px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #ffffff;
            /* White text */
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.3);
            /* Subtle text shadow */
        }

        .header-banner p {
            font-size: 18px;
            font-weight: 400;
            /* Slightly bolder for better visibility */
            color: #fdfdfd;
            /* Lightened white */
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.3);
            /* Subtle text shadow */
            margin: 0;
        }

        /* Smooth fade-in animation */
        @keyframes fadeIn {
            0% {
                opacity: 0;
                transform: translateY(-10px);
            }

            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Filter and Sort Container */
        .filter-sort-container {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            margin-bottom: 20px;
            padding: 0 30px;
            gap: 20px;
            /* Add space between filter and sort sections */
        }

        /* Filter and Sort Wrapper */
        .filter-wrapper,
        .sort-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Titles */
        .filter-title,
        .sort-title {
            font-size: 16px;
            font-weight: bold;
            color: rgb(91, 153, 214);
        }

        /* Divider */
        .vertical-divider {
            width: 1px;
            height: 20px;
            background-color: #cfd9df;
        }

        /* Labels */
        .filter-label {
            font-size: 16px;
            font-weight: bold;
            color: rgb(91, 153, 214);
        }

        /* Dropdowns */
        .filter-dropdown,
        .sort-dropdown {
            padding: 6px 12px;
            font-size: 16px;
            border: 1px solid #a7c7e7;
            border-radius: 5px;
            background-color: #ffffff;
            color: #333;
            outline: none;
            transition: border-color 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }

        /* Dropdown Hover and Focus */
        .filter-dropdown:hover,
        .sort-dropdown:hover,
        .filter-dropdown:focus,
        .sort-dropdown:focus {
            border-color: #58afc9;
            box-shadow: 0 0 5px rgba(88, 175, 201, 0.5);
        }
    </style>

</head>

<body>
    <?php include 'headernmenu.php'; ?>

    <div class="content" id="content">
        <div class="main-content-panel">
            <div class="header-banner">
                <h1>Room and Housing Listings</h1>
                <p>Find suitable rooms or houses. Browse through the latest housing advertisements below.</p>
            </div>

            <div class="filter-sort-container">
                <!-- Filter -->
                <div class="filter-wrapper">
                    <span class="filter-title">Filters</span>
                    <div class="vertical-divider"></div>
                    <form method="GET" action="">
                        <label for="filter" class="filter-label">Filter by Post Type:</label>
                        <select id="filter" name="filter" onchange="this.form.submit()" class="filter-dropdown">
                            <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All</option>
                            <option value="House" <?php echo $filter === 'House' ? 'selected' : ''; ?>>House Ads</option>
                            <option value="Room" <?php echo $filter === 'Room ' ? 'selected' : ''; ?>>Room Ads</option>
                        </select>
                        <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                    </form>
                </div>

                <!-- Sort By -->
                <div class="sort-wrapper">
                    <span class="sort-title">Sort By:</span>
                    <form method="GET" action="">
                        <select id="sort" name="sort" onchange="this.form.submit()" class="sort-dropdown">
                            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                            <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest</option>
                        </select>
                        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                    </form>
                </div>
            </div>

            <div class="panel-container">
                <?php foreach ($housing_results as $row): ?>
                    <div class="panel">
                        <?php if (!empty($row['image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($row['image_url']); ?>" alt="Uploaded Image">
                        <?php else: ?>
                            <img src="images/default-item.jpg" alt="Default Image">
                        <?php endif; ?>

                        <div class="panel-content">
                            <p class="item-title"><strong><?php echo htmlspecialchars($row['title']); ?></strong></p>
                            <p class="item-category"><strong>Rental Price:</strong> <?php echo htmlspecialchars($row['rental_price']); ?></p>

                            <p class="item-post-type"><strong>Advertisement For:</strong> <?php echo htmlspecialchars($row['post_type']); ?></p>
                            <p class="item-category"><strong>Property Type:</strong> <?php echo htmlspecialchars($row['category']); ?></p>
                        </div>

                        <a href="housingpost-details.php?id=<?php echo urlencode($row['id']); ?>" class="view-more">View More</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>

</html>