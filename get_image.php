<?php
include 'db_connection.php';

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    // Fetch image URL from database
    $sql = "SELECT image_url FROM lost_items WHERE report_id = ?";
    $stmt = $con->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($image_url);

    if ($stmt->num_rows > 0) {
        $stmt->fetch();

        // Redirect to Cloudinary URL
        header("Location: $image_url");
        exit();
    } else {
        echo "Error: Image not found.";
    }

    $stmt->close();
} else {
    echo "Error: No image ID specified.";
}
