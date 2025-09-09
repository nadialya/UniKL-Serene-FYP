<?php
// Start the session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to login page if not logged in
    header("Location: login.php");
    exit();
}

// User is logged in; retrieve their name
$user_name = $_SESSION['user_name'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lost and Found - UniKL Serene</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            display: flex;
            min-height: 100vh;
            background-color: #f5f8fa;
            color: #333;
            flex-direction: column;
        }

        /* Sidebar Navigation */
        .content {
            margin-left: 250px;
            padding: 30px;
            flex: 1;
            background-color: #f5f8fa;
            margin-top: 75px;
            transition: margin-left 0.3s ease;
        }

        .content.expanded {
            margin-left: 0;
            /* Remove margin when sidebar is hidden */
        }

        .panel-container {
            display: flex;
            flex-direction: row;
            /* Align panels side by side */
            gap: 50px;
            /* Space between panels */
            justify-content: center;
            /* Center the panels */
            margin-top: 20px;
        }

        .panel {
            background: linear-gradient(135deg, #e3eeff 20%, #F3E7E9, #ffffff);
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            text-align: center;
            width: 45%;
            /* Make both panels take up equal width */
            height: 400px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            margin-top: 50px;
            transition: transform 0.3s, box-shadow 0.3s;
        }


        .panel:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
        }

        .panel-icon1,
        .panel-icon2 {
            width: 80px;
            height: 80px;
            object-fit: contain;
            margin-bottom: 15px;
        }

        .panel-title {
            font-size: 22px;
            margin-bottom: 10px;
            font-weight: bold;
            color: #00205b;
        }

        .panel-description {
            font-size: 16px;
            font-weight: bold;
            color: #0096C7;
            text-align: center;
        }

        .panel-link {
            text-decoration: none;
            color: inherit;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .header-banner {
            background: linear-gradient(135deg, #d2e9f7, #a7c7e7, rgb(119, 147, 175));
            color: #fff;
            text-align: center;
            padding: 30px 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            margin-top: -70px;
            height: 150px;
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
    </style>
</head>

<body>
    <?php include 'headernmenu.php'; ?>

    <!-- Main Content Area -->
    <div class="content" id="content">
        <div class="header-banner">
            <h1>Random Acts of Kindness</h1>
            <p>Spread positivity and kindness. Send encouraging messages and view those shared by others.</p>
        </div>

        <!-- Panel Boxes -->
        <div class="panel-container">
            <div class="panel">
                <a href="writemess.php" class="panel-link">
                    <img src="images/mess3.png" alt="Icon 1" class="panel-icon1">
                    <h2 class="panel-title">Send a Kind Message</h2>
                    <p class="panel-description">Share positivity by sending a supportive message to another student.</p>
                </a>
            </div>
            <div class="panel">
                <a href="viewmess.php" class="panel-link">
                    <img src="images/vmess.png" alt="Icon 2" class="panel-icon2">
                    <h2 class="panel-title">View Messages</h2>
                    <p class="panel-description">Read encouraging messages shared by others in the community.</p>
                </a>
            </div>
        </div>
    </div>

</body>

</html>