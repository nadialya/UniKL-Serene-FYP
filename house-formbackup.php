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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title'], $_POST['post_type'])) {
    $title = trim($_POST['title']);
    $post_type = trim($_POST['post_type']);
    $property_type = trim($_POST['property_type']);
    $preferred_gender = trim($_POST['preferred_gender']);
    $rental_price = $_POST['price'];
    $location = trim($_POST['location']);
    $facilities = trim($_POST['facilities']);
    $features = trim($_POST['features']);
    $description = trim($_POST['description']);
    $availability_date = $_POST['availability_date'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $user_id = $_SESSION['user_id'];

    // Convert date
    $date_obj = DateTime::createFromFormat('Y-m-d', $availability_date);
    $formatted_date = $date_obj ? $date_obj->format('Y-m-d') : null;

    // Validation
    if (
        empty($title) || empty($post_type) || empty($property_type) || empty($preferred_gender) ||
        empty($rental_price) || empty($location) || empty($facilities) || empty($features) || empty($description) || empty($availability_date) ||
        empty($name) || empty($email) || empty($phone)
    ) {
        $error_message = 'Please fill in all the required fields correctly.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } else {
        // Store the form data in session instead of inserting it
        $_SESSION['form_type'] = 'housing';
        $_SESSION['housing_data'] = [
            'title' => $title,
            'post_type' => $post_type,
            'property_type' => $property_type,
            'preferred_gender' => $preferred_gender,
            'rental_price' => $rental_price,
            'location' => $location,
            'facilities' => $facilities,
            'property_features' => $features,
            'description' => $description,
            'availability_date' => $formatted_date,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'user_id' => $user_id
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
        /* Basic reset and styling */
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
            font-size: 28px;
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
        // Function to handle the selection of post type (Find House / Find Room)
        function selectPostType(type, button) {
            document.getElementById('post_type').value = type;

            const buttons = document.querySelectorAll('.post-button button');
            buttons.forEach(btn => {
                btn.classList.remove('selected');
            });

            button.classList.add('selected');
        }


        // Handle form submission of housing form
        window.onload = function() {
            const housingForm = document.getElementById("housing-form");

            if (housingForm) {
                housingForm.addEventListener("submit", function(event) {
                    const isValid = [...this.elements].every(input => {
                        if (input.type !== "submit" && input.willValidate !== false) {
                            return input.checkValidity();
                        }
                        return true;
                    });

                    if (!isValid) {
                        event.preventDefault();
                        alert("Please complete all required fields correctly.");
                    } else {
                        // Optional confirmation
                        alert("Room and Housing form submitted successfully!");
                    }
                });
            }

        };
    </script>

</head>

<body>
    <?php include 'headernmenu.php'; ?>

    <div class="content" id="content">
        <div class="form-section">
            <form id="housing-form" action="housing-form.php" method="POST">
                <h1>Room and Housing Advertisement</h1>

                <label for="title">Title:</label>
                <input type="text" id="title" name="title" required>

                <label>Post Type:</label>
                <div>
                    <label>
                        <input type="radio" name="post_type" value="Find Ads" required> House Ads
                    </label>
                    <label>
                        <input type="radio" name="post_type" value="Room Ads" required> Room Ads
                    </label>
                </div><br>
                <label for="property_type">Property Type:</label>
                <select id="property_type" name="property_type" required>
                    <option value="" disabled selected>Select type</option>
                    <option value="Apartment">Apartment</option>
                    <option value="Condominium">Condominium</option>
                    <option value="Terraced House">Terraced House</option>
                    <option value="Studio">Studio</option>
                    <option value="Dormitory">Dormitory</option>

                </select>

                <!-- Price -->
                <div class="price-input">
                    <label for="price">Rental Price (RM):</label>
                    <div class="input-wrapper">
                        <span class="rm-prefix"><strong>RM</strong></span>
                        <input type="number" step="0.01" id="price" name="price" placeholder="00.00" required>
                    </div>
                </div>


                <label for="location">Location:</label>
                <input type="text" id="location" name="location" required>

                <label for="preferred_gender">Preferred Gender:</label>
                <select id="preferred_gender" name="preferred_gender" required>
                    <option value="" disabled selected>Select gender</option>
                    <option value="Any">Any</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>

                <label for="facilities">Facilities (comma separated):</label>
                <input type="text" id="facilities" name="facilities" placeholder="e.g., WiFi, Aircond, Laundry">

                <label for="features">Property Features (comma separated):</label>
                <input type="text" id="features" name="features" placeholder="e.g., Balcony, Kitchen, Private Bath">

                <label for="description">Description:</label>
                <textarea id="description" name="description" class="big-textarea" required></textarea>

                <label for="availability_date">Available From:</label>
                <input type="date" id="availability_date" name="availability_date" required>
        </div>

        <div class="form-section" id="user-info-form">
            <h2>Your Contact Info</h2>

            <label for="name">Name:</label>
            <input type="text" id="name" name="name" required>

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>

            <label for="phonenum">Phone:</label>
            <input type="text" id="phonenum" name="phonenum" required>

            <button type="submit">Submit</button>
        </div>
        </form>
    </div>
</body>

</html>