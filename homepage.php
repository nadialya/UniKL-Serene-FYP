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

// Sample kindness messages (this should ideally come from a database)
$kindness_messages = [
    "Remember to spread kindness wherever you go!",
    "A little act of kindness can change someone's day.",
    "You're doing great, keep it up!",
    "Your smile can brighten someone's day!",
    "Kindness is free, sprinkle it everywhere!"
];

// Get the total number of messages
$total_messages = count($kindness_messages);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Homepage - UniKL Serene</title>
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

        /* Main Content Area */
        .content {
            margin-left: 250px;
            /* Default margin when sidebar is visible */
            flex: 1;
            padding: 30px;
            display: flex;
            flex-direction: column;
            align-items: center;
            background-color: #f5f8fa;
            margin-top: 75px;
            transition: margin-left 0.3s;
            /* Smooth transition for margin */
        }


        /* Kindness Message Slideshow */
        .kindness-slideshow {
            width: calc(100% - 40px);
            max-width: none;
            background: linear-gradient(90deg, rgba(255, 255, 255, 0.5), #A7C6ED, #B2E0F4, #C9E8FF, rgba(255, 255, 255, 0.5));
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            text-align: center;
            margin-top: 20px;
            margin-bottom: 20px;
        }

        .kindness-message {
            font-size: 24px;
            color: #00205b;
            font-weight: bold;
        }

        /* Greeting Panel */
        .greeting-panel {
            width: calc(100% - 40px);
            max-width: none;
            background: rgba(255, 255, 255, 0.85);
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            text-align: center;
            margin-top: -80px;
        }

        .greeting-panel h1 {
            font-size: 50px;
            color: #FFB6C1;
            margin-bottom: 10px;
            margin-top: 10px;
        }

        .greeting-panel p {
            font-size: 20px;
            color: #0096C7;
            margin-bottom: 10px;
        }

        /* Notification Panels */
        .notification-panels {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            width: calc(100% - 40px);
            max-width: none;
            margin-top: 20px;
        }

        .notification-panel {
            background: linear-gradient(135deg, #e3eeff 20%, #F3E7E9, #ffffff);
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            text-align: center;
            height: 250px;
            transition: transform 0.3s ease;
            /* Add transition for transform */
        }

        .notification-panel:hover {
            transform: translateY(-12px);
            /* Move up slightly on hover */
        }

        .notification-panel h2 {
            font-size: 22px;
            /* Increased font size for the title */
            margin-bottom: 10px;
            /* Space below the title */
            font-weight: bold;
            /* Make title bold */
            color: #00205b;
            /* Set a color for better visibility */
        }

        .notification-panel p {
            font-size: 16px;
            /* Set font size for description */
            font-weight: bold;
            /* Keep the text bold */
            color: #0096C7;
            /* Change to white for better contrast */
            text-align: center;
            /* Center align the description */
        }

        .notify-icon {
            margin-top: 40px;
            width: 70px;
            height: 70px;
            border-radius: 50%;
            cursor: pointer;
        }

        .panel-link {
            text-decoration: none;
            color: inherit;
            /* Ensures it takes on the color of surrounding text */
        }
    </style>
</head>

<body>
    <?php include 'headernmenu.php'; ?>

    <!-- Main Content Area -->
    <div class="content" id="content">
        <div class="greeting-panel">
            <h1>Welcome to UniKL Serene</h1>
            <p>Your hub for positivity and support.</p>
        </div>

        <!-- Kindness Message Slideshow -->
        <div class="kindness-slideshow">
            <p id="kindness-message" class="kindness-message">
                <?php
                // Display a random kindness message
                $random_index = rand(0, $total_messages - 1);
                echo htmlspecialchars($kindness_messages[$random_index]);
                ?>
            </p>
        </div>

        <!-- Notification Panels -->
        <div class="notification-panels">
            <div class="notification-panel">
                <a href="lostnfound.php" class="panel-link">
                    <img src="images/lostnfound.png" alt="Lost Icon" class="notify-icon">
                    <h2>Lost Items</h2>
                    <p>Check out what's been reported missing!</p>
                </a>
            </div>
            <div class="notification-panel">
                <a href="marketplace.php" class="panel-link">
                    <img src="images/marketplace.png" alt="Marketplace Icon" class="notify-icon">
                    <h2>Marketplace</h2>
                    <p>Buy and sell your items here!</p>
                </a>
            </div>
            <div class="notification-panel">
                <a href="housing.php" class="panel-link">
                    <img src="images/housenroom.png" alt="Roommate Icon" class="notify-icon">
                    <h2>Find Roommates</h2>
                    <p>Looking for a place to stay? Find a roommate!</p>
                </a>
            </div>
            <div class="notification-panel">
                <a href="actpage.php" class="panel-link">
                    <img src="images/kindness.png" alt="Positive Icon" class="notify-icon">
                    <h2>Positive Messages</h2>
                    <p>Send or receive uplifting messages!</p>
                </a>
            </div>
        </div>
    </div>

    <script>
        const messages = <?php echo json_encode($kindness_messages); ?>; // Convert PHP array to JavaScript array
        let currentIndex = Math.floor(Math.random() * messages.length); // Start with a random index

        function updateMessage() {
            // Update the message to the next one in the array
            currentIndex = (currentIndex + 1) % messages.length; // Wrap around to the start
            document.getElementById('kindness-message').innerText = messages[currentIndex];
        }

        // Change the message every 5 seconds
        setInterval(updateMessage, 5000);

        ;
    </script>

</body>

</html>