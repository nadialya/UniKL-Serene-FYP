<?php
session_start(); // Start the session

// Redirect to login if the user is not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection
include 'db_connection.php';

// Fetch messages from the database and check for errors
$sql = "SELECT user_name, message, note_color, font_size, text_align, font_family, created_at 
        FROM message 
        ORDER BY created_at DESC";

$result = $con->query($sql);

if (!$result) {
    die("Error fetching messages: " . $con->error); // Graceful error handling
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Messages - UniKL Serene</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        html,
        body {
            overflow-x: hidden;
            margin: 0;
            width: 100%;
        }

        body {
            display: flex;
            min-height: 100vh;
            background: linear-gradient(135deg, #d3e3fc, #f5e6e8);
            color: #333;
        }

        .content {
            margin-left: 250px;
            padding: 30px;
            flex: 1;
            margin-top: 5px;
            transition: margin-left 0.3s ease, width 0.3s ease;

        }

        .content.expanded {
            margin-left: 0;
            width: 100%;
        }

        h1 {
            font-size: 30px;
            margin-bottom: 20px;
            color: #58afc9;
        }

        /* Message Grid - 7 Notes Per Row */
        .message-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 15px;
            width: 100%;
        }

        .message-box {
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
            cursor: pointer;
            transition: transform 0.3s;
            overflow: hidden;
            height: 150px;
            position: relative;
        }

        .message-box:hover {
            transform: translateY(-5px);
        }

        .message-content {
            max-height: 80px;
            /* Limit height */
            overflow: hidden;
            /* Hide overflow */
            word-spacing: normal;
            line-height: 1.5;
            text-align: left;
        }

        .message-user {
            font-weight: bold;
            margin-bottom: 5px;
            font-size: 12px;
            color: #555;
            text-align: left;
            /* Force username to remain left-aligned */
        }


        .message-timestamp {
            position: absolute;
            bottom: 5px;
            right: 10px;
            font-size: 10px;
            color: #777;
        }

        /* Floating Button */
        .write-button {
            position: fixed;
            bottom: 30px;
            height: 60px;
            right: 30px;
            background: rgb(95, 185, 236);
            color: #fff;
            padding: 15px 20px;
            border-radius: 50px;
            font-size: 22px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: background-color 0.3s;
        }

        .write-button:hover {
            background-color: rgb(74, 130, 176);
        }

        /* Popup Overlay */
        .popup-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(233, 230, 250, 0.9);
            backdrop-filter: blur(1px);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .popup-content {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
            position: relative;
            text-align: justify;
            overflow-y: auto;
            max-height: 80%;
        }

        .close-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #f44336;
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            cursor: pointer;
            font-weight: bold;
            line-height: 30px;
            text-align: center;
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
    </style>
</head>

<body>
    <?php include 'headernmenu.php'; ?>

    <div class="content" id="content">
        <div class="header-banner">
            <h1>Random Acts of Kindness</h1>
            <p>Discover messages of kindness and positivity shared by others. Take a moment to read and feel inspired!</p>
        </div>
        <!-- Messages Grid -->
        <div class="message-grid">
            <?php
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $user = htmlspecialchars($row['user_name']);
                    $message = nl2br(htmlspecialchars($row['message']));
                    $note_color = htmlspecialchars($row['note_color'] ?? '#FFFFFF');
                    $font_size = htmlspecialchars($row['font_size'] ?? '16');
                    $text_align = htmlspecialchars($row['text_align'] ?? 'justify');
                    $font_family = htmlspecialchars($row['font_family'] ?? 'Arial, sans-serif');
                    $timestamp = htmlspecialchars($row['created_at']);
            ?>
                    <div class="message-box"
                        style="
                        background-color: <?php echo $note_color; ?>;
                        font-size: <?php echo $font_size; ?>px;
                        text-align: <?php echo ($text_align == 'justify') ? 'left' : $text_align; ?>;
                        font-family: <?php echo $font_family; ?>;"
                        data-user="<?php echo htmlspecialchars($user); ?>"
                        data-message="<?php echo htmlspecialchars($row['message']); ?>"
                        data-timestamp="<?php echo date("j F, Y", strtotime($timestamp)); ?>"
                        data-note-color="<?php echo $note_color; ?>"
                        data-font-size="<?php echo $font_size; ?>"
                        data-text-align="<?php echo $text_align; ?>"
                        data-font-family="<?php echo $font_family; ?>"
                        onclick="openPopup(this)">
                        <div class="message-user"><?php echo $user; ?></div><br>
                        <div class="message-content">
                            <?php echo nl2br(htmlspecialchars($row['message'])); ?>
                        </div>
                        <div class="message-timestamp"><?php echo date("j F, Y", strtotime($timestamp)); ?></div>
                    </div>


            <?php
                }
            } else {
                echo "<p>No kindness messages to display yet. Be the first to spread kindness!</p>";
            }
            ?>
        </div>
    </div>

    <!-- Popup Modal -->
    <div class="popup-overlay" id="popupOverlay">
        <div class="popup-content">
            <button class="close-btn" onclick="closePopup()">X</button>
            <h2 id="popupUser"></h2><br>
            <p id="popupMessage"></p><br>
            <small id="popupTimestamp"></small>
        </div>
    </div>


    <!-- Floating Button -->
    <a href="writemess.php" class="write-button">+ New Message</a>

    <script>
        const popupOverlay = document.getElementById('popupOverlay');
        const popupUser = document.getElementById('popupUser');
        const popupMessage = document.getElementById('popupMessage');
        const popupTimestamp = document.getElementById('popupTimestamp');

        // Open Popup with Styling
        function openPopup(element) {
            const user = element.getAttribute('data-user');
            const message = element.getAttribute('data-message');
            const timestamp = element.getAttribute('data-timestamp');
            const noteColor = element.getAttribute('data-note-color');
            const fontSize = element.getAttribute('data-font-size');
            const textAlign = element.getAttribute('data-text-align');
            const fontFamily = element.getAttribute('data-font-family');

            // Apply content and styles
            popupUser.textContent = `From: ${user}`;
            popupMessage.innerHTML = message.replace(/\n/g, '<br>');
            popupMessage.style.fontSize = `${fontSize}px`;
            popupMessage.style.textAlign = textAlign;
            popupMessage.style.fontFamily = fontFamily;

            // Apply background color to the entire popup-content
            const popupContent = document.querySelector('.popup-content');
            popupContent.style.backgroundColor = noteColor;

            popupTimestamp.textContent = `Posted on: ${timestamp}`;
            popupOverlay.style.display = 'flex';
        }


        // Close Popup
        function closePopup() {
            popupOverlay.style.display = 'none';
        }

        document.addEventListener("DOMContentLoaded", function() {
            const messageContents = document.querySelectorAll(".message-content");

            messageContents.forEach(function(content) {
                // Save the original full text
                const fullText = content.textContent;

                // Measure and check if content overflows
                if (content.scrollHeight > content.clientHeight || content.scrollWidth > content.clientWidth) {
                    let truncatedText = fullText;

                    // Truncate text character by character until it fits
                    while (content.scrollHeight > content.clientHeight || content.scrollWidth > content.clientWidth) {
                        truncatedText = truncatedText.slice(0, -1);
                        content.textContent = truncatedText + "...";
                    }
                }
            });
        });
    </script>

</body>

</html>