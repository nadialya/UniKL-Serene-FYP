<?php
/**
 * Functions for managing posts in the admin area
 */

/**
 * Get all posts from the system with pagination
 * 
 * @param mysqli $conn Database connection
 * @param string $content_type Type of content to filter (all, item, housing, marketplace)
 * @param string $duration Duration filter (all, 7days, 30days, 90days, older)
 * @param int $page Current page number
 * @param int $items_per_page Number of items per page
 * @return array Array containing posts and total count
 */
function getContentPosts($conn, $content_type = 'all', $duration = 'all', $page = 1, $items_per_page = 10) {
    $offset = ($page - 1) * $items_per_page;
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
    
    // Build queries for each content type
    if ($content_type === 'all' || $content_type === 'item') {
        // Lost and found items
        $item_query = buildItemQuery($duration_clause);
        $item_count_query = buildItemCountQuery($duration_clause);
        
        $query_parts[] = $item_query;
        $count_query_parts[] = $item_count_query;
    }
    
    if ($content_type === 'all' || $content_type === 'housing') {
        // Housing posts
        $housing_query = buildHousingQuery($duration_clause);
        $housing_count_query = buildHousingCountQuery($duration_clause);
        
        $query_parts[] = $housing_query;
        $count_query_parts[] = $housing_count_query;
    }
    
    if ($content_type === 'all' || $content_type === 'marketplace') {
        // Marketplace posts (sell, buy, exchange)
        list($market_queries, $market_count_queries) = buildMarketplaceQueries($duration_clause);
        $query_parts = array_merge($query_parts, $market_queries);
        $count_query_parts = array_merge($count_query_parts, $market_count_queries);
    }
    
    // Get total count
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
    
    // Combine all query parts with UNION
    $posts = [];
    if (!empty($query_parts)) {
        $final_query = implode(' UNION ALL ', $query_parts);
        $final_query .= " ORDER BY date_posted DESC LIMIT ?, ?";
        
        // Add pagination parameters
        $limit_params = [$offset, $items_per_page];
        $limit_types = 'ii';
        
        // Combine all parameters
        $all_params = array_merge(
            array_fill(0, count($query_parts), $params),
            $limit_params
        );
        $all_params = array_merge(...$all_params);
        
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
        }
        $stmt->close();
    }
    
    return [
        'posts' => $posts,
        'total' => $total_posts
    ];
}

/**
 * Delete a post based on its type and ID
 * 
 * @param mysqli $conn Database connection
 * @param string $post_type Type of post (item, housing, sell, buy, exchange)
 * @param int $post_id Post ID
 * @return bool Success status
 */
function deletePost($conn, $post_type, $post_id) {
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
            return false;
    }
    
    // Delete the post
    $delete_query = "DELETE FROM $table WHERE $id_column = ?";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param('i', $post_id);
    $success = $stmt->execute();
    $stmt->close();
    
    if ($success) {
        // Delete associated comments
        $delete_comments_query = "DELETE FROM comments WHERE source_type = ? AND source_id = ?";
        $comments_stmt = $conn->prepare($delete_comments_query);
        $comments_stmt->bind_param('si', $post_type, $post_id);
        $comments_stmt->execute();
        $comments_stmt->close();
    }
    
    return $success;
}

/**
 * Helper function to build query for lost and found items
 */
function buildItemQuery($duration_clause) {
    $query = "SELECT 
                 report_id AS id, 
                 'item' AS post_type, 
                 item_name AS title, 
                 category, 
                 created_at AS date_posted, 
                 user_id,
                 DATEDIFF(NOW(), created_at) AS days_active
              FROM 
                 lost_items";
    
    if (!empty($duration_clause)) {
        $query .= " WHERE " . str_replace('date_posted', 'created_at', $duration_clause);
    }
    
    return $query;
}

/**
 * Helper function to build count query for lost and found items
 */
function buildItemCountQuery($duration_clause) {
    $query = "SELECT COUNT(*) FROM lost_items";
    
    if (!empty($duration_clause)) {
        $query .= " WHERE " . str_replace('date_posted', 'created_at', $duration_clause);
    }
    
    return $query;
}

/**
 * Helper function to build query for housing posts
 */
function buildHousingQuery($duration_clause) {
    $query = "SELECT 
                 housing_id AS id, 
                 'housing' AS post_type, 
                 title, 
                 property_type AS category, 
                 date_posted, 
                 user_id,
                 DATEDIFF(NOW(), date_posted) AS days_active
              FROM 
                 housing_form";
    
    if (!empty($duration_clause)) {
        $query .= " WHERE " . $duration_clause;
    }
    
    return $query;
}

/**
 * Helper function to build count query for housing posts
 */
function buildHousingCountQuery($duration_clause) {
    $query = "SELECT COUNT(*) FROM housing_form";
    
    if (!empty($duration_clause)) {
        $query .= " WHERE " . $duration_clause;
    }
    
    return $query;
}

/**
 * Helper function to build queries for marketplace posts
 */
function buildMarketplaceQueries($duration_clause) {
    $query_parts = [];
    $count_query_parts = [];
    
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
    
    return [$query_parts, $count_query_parts];
}
