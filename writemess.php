<?php
session_start(); // Start the session

// Redirect to login if the user is not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection
include 'db_connection.php';

// Initialize variables
$error_message = '';
$success_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $message = trim($_POST['message']);
    $name = isset($_POST['anonymous']) ? "Anonymous Friend" : $_SESSION['user_name'];
    $note_color = $_POST['note_color'] ?? '#FFFFFF';
    $font_size = $_POST['font_size'] ?? 16;
    $text_align = $_POST['text_align'] ?? 'justify';
    $font_family = $_POST['font_family'] ?? 'Courier New';

    // Validate the input
    if (empty($message)) {
        $error_message = "Please write a kindness message.";
    } elseif (strlen($message) > 600) {
        $error_message = "Message cannot exceed 600 characters.";
    } else {
        // Insert into database with styles
        $sql = "INSERT INTO message (user_name, message, note_color, font_size, text_align, font_family) VALUES (?, ?, ?, ?, ?, ?)";
        if ($stmt = $con->prepare($sql)) {
            $stmt->bind_param("sssiss", $name, $message, $note_color, $font_size, $text_align, $font_family);

            if ($stmt->execute()) {
                $success_message = "Your kindness message has been shared!";
                // Redirect to viewmess.php after a delay
                echo "<script>
                        alert('$success_message');
                        window.location.href = 'viewmess.php';
                      </script>";
                exit();
            } else {
                $error_message = "Error: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error_message = "Failed to prepare the query: " . $con->error;
        }
    }
}

// Close the database connection
$con->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Write Kindness Message - UniKL Serene</title>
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
            background: linear-gradient(135deg, #d3e3fc, #f5e6e8);
            color: #333;
        }

        .content {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-left: 250px;
            padding: 20px;
            flex: 1;
            height: calc(100vh - 91px);
        }

        .notepad-container {
            display: flex;
            flex-direction: column;
            gap: 20px;
            align-items: center;
        }

        /* Style Box */
        .style-box {
            width: 100%;
            max-width: 800px;
            padding: 15px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            font-size: 14px;
            display: flex;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
        }

        .style-box div {
            display: flex;
            flex-direction: column;
        }

        .style-box label {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .style-box select,
        .style-box input[type="number"] {
            padding: 5px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        /* Notepad */
        .notepad {
            width: 800px;
            height: 650px;
            padding: 20px;
            background: #ffffff;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            border-radius: 15px;
            text-align: center;
        }

        .notepad h1 {
            font-size: 30px;
            color: #58afc9;
            margin-bottom: 20px;
        }

        .notepad textarea {
            width: 100%;
            height: 450px;
            padding: 15px;
            font-size: 16px;
            line-height: 45px;
            border: 2px solid #cde4f2;
            border-radius: 10px;
            resize: none;
            background: #fefefe;
            font-family: 'Courier New', Courier, monospace;
            background-image: linear-gradient(transparent 43px, rgb(130, 198, 240) 44px);
            background-size: 100% 45px;
            box-shadow: inset 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: text-align 0.3s ease;
        }

        .notepad button {
            margin-top: 20px;
            background: #58afc9;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-size: 18px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .notepad button:hover {
            background-color: #4aa0b0;
        }

        .options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 15px;
        }

        .options label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 16px;
            color: #444;
        }

        .counter {
            font-size: 14px;
            color: #666;
            margin-right: 10px;
        }
    </style>
</head>

<body>
    <?php include 'headernmenu.php'; ?>

    <div class="content">
        <form method="POST">

            <div class="notepad-container">

                <!-- Style Box -->
                <div class="style-box">
                    <div>
                        <label for="notepadColor">Notepad Color</label>
                        <select id="notepadColor" name="note_color">
                            <option value="#FFFFFF" selected>White</option> <!-- Default white color -->
                            <option value="#FDE5E5">Light Pink</option>
                            <option value="#FDF6E5">Peach</option>
                            <option value="#FDFDE5">Pastel Yellow</option>
                            <option value="#E5FDE5">Mint Green</option>
                            <option value="#E5FDFD">Light Cyan</option>
                            <option value="#FAF0E6">Almond</option>
                            <option value="#FFCCCB">Light Red</option>
                            <option value="#F5F5F5">Light Gray</option>
                            <option value="#F1F0E2">Cream</option>
                            <option value="#E5FAFD">Baby Blue</option>
                            <option value="#FAE5FD">Lilac</option>
                            <option value="#E7FDF9">Seafoam</option>
                        </select>
                    </div>

                    <div>
                        <label for="fontSize">Font Size</label>
                        <input type="number" id="fontSize" name="font_size" value="16" min="12" max="20">
                    </div>

                    <div>
                        <label for="fontType">Font Type</label>
                        <select id="fontType" name="font_family">
                            <option value="'Courier New', Courier, monospace">Courier New</option>
                            <option value="Arial, sans-serif">Arial</option>
                            <option value="'Times New Roman', Times, serif">Times New Roman</option>
                            <option value="Verdana, sans-serif">Verdana</option>
                            <option value="'Georgia', serif">Georgia</option>
                        </select>
                    </div>

                    <div>
                        <label for="textAlign">Text Alignment</label>
                        <select id="textAlign" name="text_align">
                            <option value="" selected>---</option>
                            <option value="justify">Justify</option>
                            <option value="center">Center</option>
                            <option value="right">Right</option>
                            <option value="left">Left</option>
                        </select>
                    </div>
                </div>

                <!-- Notepad Section -->
                <div class="notepad" id="notepad">
                    <h1>Write a Kindness Message</h1>
                    <textarea name="message" id="message" placeholder="Write something kind to brighten someone's day..."
                        maxlength="600" required></textarea>
                    <div class="options">
                        <label>
                            <input type="checkbox" id="anonymous" name="anonymous">
                            Send as Anonymous Friend
                        </label>
                        <span id="charCount" class="counter">600 characters remaining</span>
                    </div>
                    <button type="submit">Share Kindness</button>
        </form>
    </div>
    </div>
    </div>

    <script>
        const messageInput = document.getElementById("message");
        const charCount = document.getElementById("charCount");

        const notepadColor = document.getElementById("notepadColor");
        const fontSize = document.getElementById("fontSize");
        const fontType = document.getElementById("fontType");
        const textAlign = document.getElementById("textAlign");

        const maxChars = 600;

        // Update character counter
        messageInput.addEventListener("input", () => {
            const remaining = maxChars - messageInput.value.length;
            charCount.textContent = `${remaining} characters remaining`;
            charCount.style.color = remaining < 50 ? "red" : "#666";
        });

        // Change Notepad Background Color
        notepadColor.addEventListener("change", (e) => {
            messageInput.style.backgroundColor = e.target.value;
        });

        // Change Font Size
        fontSize.addEventListener("input", (e) => {
            messageInput.style.fontSize = `${e.target.value}px`;
        });

        // Change Font Type
        fontType.addEventListener("change", (e) => {
            messageInput.style.fontFamily = e.target.value;
        });

        // Change Text Alignment
        textAlign.addEventListener("change", (e) => {
            messageInput.style.textAlign = e.target.value;
        });
    </script>
</body>

</html>