<?php
// db_connection.php
$host = "localhost";
$db_user = "root";
$db_password = "";
$db_name = "fyp"; // Replace 'your_database' with your actual database name

// Establish a connection
$con = mysqli_connect($host, $db_user, $db_password, $db_name);

// Check connection
if (!$con) {
    die("Connection failed: " . mysqli_connect_error());
}
