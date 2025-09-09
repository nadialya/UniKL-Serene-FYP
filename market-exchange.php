<?php
// Start the session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection file
include 'db_connection.php';

// Initialize variables
$error_message = '';
$form_submitted = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_name'], $_POST['description'])) {
    // Retrieve form data
    $item_name = $_POST['item_name'];
    $item_category = $_POST['category'];
    $condition_rating = (int)$_POST['condition_rating'];
    $item_status = $_POST['item_status'];
    $item_value = $_POST['price']; // Item worth
    $description = $_POST['description'];

    $req_name = $_POST['req_name'];
    $req_category = $_POST['req_category'];
    $req_status = $_POST['req_status'];
    $req_desc = $_POST['req_desc'];

    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phonenum'];

    $user_id = $_SESSION['user_id'];

    if (
        empty($item_name) || empty($item_category) || empty($condition_rating) || empty($item_status) ||
        empty($description) || empty($req_name) || empty($req_category) || empty($req_status) || empty($req_desc) ||
        empty($name) || empty($email) || empty($phone)
    ) {
        $error_message = 'Please fill in all the required fields.';
    } elseif (!is_numeric($condition_rating) || $condition_rating < 1 || $condition_rating > 10) {
        $error_message = 'Condition rating must be between 1 and 10.';
    } elseif (!is_numeric($item_value)) {
        $error_message = 'Please enter a valid estimated item value.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } elseif (!preg_match('/^[0-9]{9,15}$/', $phone)) {
        $error_message = 'Please enter a valid phone number.';
    } else {

        // Store the form data in session instead of inserting it
        $_SESSION['form_type'] = 'exchange';
        $_SESSION['exchange_data'] = [
            'item_name'   => $item_name,
            'item_category'    => $item_category,
            'condition_rating' => $condition_rating,
            'item_status' => $item_status,
            'item_value'      => $item_value,
            'description' => $description,
            'req_name'    => $req_name,
            'req_category' => $req_category,
            'req_status'  => $req_status,
            'req_desc'    => $req_desc,
            'name'        => $name,
            'email'       => $email,
            'phonenum'       => $phone,
            'user_id'     => $user_id
        ];

        header("Location: upload.php");
        exit();
    }
}
$con->close();

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Item - UniKL Serene</title>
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

        .content {
            margin-left: 250px;
            padding: 30px;
            flex: 1;
            background-color: #f5f8fa;
            margin-top: 75px;
            transition: margin-left 0.3s ease;
        }

        .form-section {
            width: 100%;
            max-width: 1000px;
            margin: -60px auto 100px;
            padding: 40px;
            background: rgba(255, 255, 255, 0.85);
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        h1 {
            color: #58afc9;
            margin-bottom: 20px;
            text-align: center;
            font-size: 26px;
        }

        h2 {
            color: #58afc9;
            margin-bottom: 20px;
            text-align: center;
            font-size: 26px;
        }

        label {
            display: block;
            margin-top: 20px;
            margin-bottom: 8px;
            font-weight: bold;
            font-size: 18px;
        }

        input[type="text"],
        input[type="email"],
        input[type="date"],
        select {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 16px;
        }

        .post-type {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }

        .post-button {
            flex: 1;
        }

        .post-button button {
            width: 100%;
            padding: 10px;
            background-color: #58afc9;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s, color 0.3s;
        }

        .post-button button.selected {
            background-color: #869fa7;
            /* Change to a selected color */
            color: white;
        }

        .post-button button:hover:not(.selected) {
            background-color: #cae5ee;
            /* Hover effect only for non-selected buttons */
            color: #f5f8fa;
        }

        .continue-button {
            display: flex;
            justify-content: center;
            margin-top: 30px;
        }

        button[type="submit"],
        .next-button {
            background-color: #58afc9;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 200px;
            font-size: 18px;
            transition: background-color 0.3s;
            margin-top: 20px;
        }

        button[type="submit"]:hover,
        .next-button:hover {
            background-color: #bdd5e7;
            color: #f5f8fa;
        }

        button[type="submit"]:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }

        .return-button {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #58afc9;
            text-decoration: none;
            cursor: pointer;
            padding: 10px 20px;
            background-color: white;
            /* Change background if needed */
            border: 1px solid #58afc9;
            border-radius: 5px;
            font-size: 16px;
            transition: background-color 0.3s, color 0.3s;
        }

        .return-button:hover {
            background-color: #58afc9;
            color: white;
        }

        .continue-button {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }

        .big-textarea {
            width: 100%;
            height: 150px;
            padding: 10px;
            font-size: 1rem;
            border: 1px solid #ccc;
            border-radius: 5px;
            resize: vertical;
            /* Allows the user to resize vertically only */
            box-sizing: border-box;
        }

        .input-wrapper {
            position: relative;
            width: 100%;
        }

        .rm-prefix {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1rem;
            color: #555;
        }

        .input-wrapper input {
            width: 100%;
            padding-left: 40px;
            /* Leave space for "RM" */
            height: 35px;
            font-size: 1rem;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }
    </style>
    <script>
        // Function to handle the selection of post type (Sell, Exchange, Buy)
        function selectMarketplacePostType(type, button) {
            document.getElementById('post_type').value = type;

            const buttons = document.querySelectorAll('.post-button button');
            buttons.forEach(btn => {
                btn.classList.remove('selected');
            });

            button.classList.add('selected');
        }

        // Handle form submission of "Marketplace Item" form
        window.onload = function() {
            const marketplaceForm = document.getElementById("marketplace-item-form");

            if (marketplaceForm) {
                marketplaceForm.addEventListener("submit", function(event) {
                    const isValid = [...this.elements].every(input => {
                        if (input.type !== "submit" && input.willValidate !== false) {
                            return input.checkValidity();
                        }
                        return true;
                    });

                    if (!isValid) {
                        event.preventDefault(); // Prevent submission if not valid
                        alert("Please complete all required fields correctly.");
                    } else {
                        // Optional: show a confirmation message
                        alert("Marketplace item submitted successfully!");
                        // Let the form submit naturally (no preventDefault here)
                    }
                });
            }
        };
    </script>

</head>

<body>
    <?php include 'headernmenu.php'; ?>

    <!-- Main Content Area -->
    <div class="content" id="content">
        <!-- Marketplace Item Form Section -->
        <div class="form-section">
            <form id="marketplace-item-form" method="POST" action="market-exchange.php">
                <h1>Exchange Item Inquiry</h1>

                <!-- Category -->
                <label for="category">Category:</label>
                <select id="category" name="category" required>
                    <option value="" disabled selected>Select a category</option>
                    <option value="Electronic">Electronic</option>
                    <option value="Clothing">Clothing</option>
                    <option value="Book">Book</option>
                    <option value="Accessories">Accessories</option>
                    <option value="Others">Others</option>
                </select>

                <!-- Item Name -->
                &nbsp;<label for="item_name">Item Name:</label>
                <input type="text" id="item_name" name="item_name" required>

                <!-- Condition Rating -->
                <label for="condition_rating">Condition Rating:</label>
                <p>*1:Poor to 10:Excellent</p>
                <select id="condition_rating" name="condition_rating" required>
                    <option value="" disabled selected>Rate Number</option>
                    <option value="1">1</option>
                    <option value="2">2</option>
                    <option value="3">3</option>
                    <option value="4">4</option>
                    <option value="5">5</option>
                    <option value="6">6</option>
                    <option value="7">7</option>
                    <option value="8">8</option>
                    <option value="9">9</option>
                    <option value="10">10</option>
                </select>

                <!-- New or Used -->
                <label for="item_status">Item Status:</label>
                <select id="item_status" name="item_status" required>
                    <option value="" disabled selected>Select status</option>
                    <option value="new">New</option>
                    <option value="used">Used</option>
                </select>

                <!-- Price -->
                <div class="price-input">
                    <label for="price">Item Worth (RM):</label>
                    <div class="input-wrapper">
                        <span class="rm-prefix"><strong>RM</strong></span>
                        <input type="number" step="0.01" id="price" name="price" placeholder="00.00" required>
                    </div>
                </div>

                <!-- Description -->
                <label for="description">Description:</label>
                <textarea id="description" name="description" class="big-textarea" required></textarea>
        </div>

        <div class="form-section">
            <h2>Item You Are Looking For</h2>

            <!-- Requested Item -->
            <label for="req_category">Category:</label>
            <select id="req_category" name="req_category" required>
                <option value="" disabled selected>Select a category</option>
                <option value="Electronic">Electronic</option>
                <option value="Clothing">Clothing</option>
                <option value="Book">Book</option>
                <option value="Accessories">Accessories</option>
                <option value="Others">Others</option>
            </select>

            <label for="req_name">Item Name:</label>
            <input type="text" id="req_name" name="req_name" required>

            <label for="req_status">Preferred Condition:</label>
            <select id="req_status" name="req_status" required>
                <option value="" disabled selected>Select status</option>
                <option value="new">New</option>
                <option value="used">Used</option>
            </select>

            <label for="req_desc">Description:</label>
            <textarea id="req_desc" name="req_desc" class="big-textarea" required></textarea>

        </div>


        <div class="form-section">

            <h2>User Info</h2>
            <label for="name">Your Name:</label>
            <input type="text" id="name" name="name" required>

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>

            <label for="phonenum">Phone Number:</label>
            <input type="text" id="phonenum" name="phonenum" required>

            <button type="submit">Submit</button>
        </div>
        </form>
    </div>

    </div>
</body>

</html>