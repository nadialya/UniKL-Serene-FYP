<?php
// Start the session at the very top
session_start();

// Include database connection file
include 'db_connection.php';

// Initialize error message variable
$error_message = '';
$success_message = '';

// Check if form is submitted
if (isset($_POST['signup'])) {
    // Get email and password from form input
    $admin_name = trim($_POST['admin_name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $admin_key = trim($_POST['admin_key']);

    // This is a simple security measure - in production you would use a more secure approach
    $valid_admin_key = "UNIKL_ADMIN_2025"; // This should be stored securely in a real application

    // Validate inputs
    if (empty($admin_name) || empty($email) || empty($password) || empty($admin_key)) {
        $error_message = "All fields are required.";
    } elseif ($admin_key !== $valid_admin_key) {
        $error_message = "Invalid admin key. Please contact system administrator.";
    } else {
        // Check if the connection was successful
        if ($con) {
            // Check if email already exists
            $check_sql = "SELECT * FROM users WHERE email = ?";
            $check_stmt = $con->prepare($check_sql);
            $check_stmt->bind_param("s", $email);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();

            if ($check_result->num_rows > 0) {
                $error_message = "Email already exists. Please use a different email.";
            } else {
                // Hash the password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Prepare SQL to insert new admin into users table
                $sql = "INSERT INTO users (user_name, email, password, role) VALUES (?, ?, ?, 'admin')";
                $stmt = $con->prepare($sql);
                $stmt->bind_param("sss", $admin_name, $email, $hashed_password);

                if ($stmt->execute()) {
                    $success_message = "Admin account created successfully!";
                    // Redirect after 2 seconds
                    header("refresh:2;url=admin_login.php");
                } else {
                    $error_message = "Error creating admin account: " . $stmt->error;
                }
            }
        } else {
            $error_message = "Database connection failed.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Signup</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            background: linear-gradient(45deg, #C7E3FF, #D0E1FF, #FFE6D1, #FFFFFF);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .signup-container {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            height: 100%;
        }

        .signup-box {
            display: flex;
            width: 1000px;
            height: 700px;
            background-color: #fff;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            overflow: hidden;
        }

        .left-panel {
            width: 40%;
            background: linear-gradient(45deg, #004080, #00205b, #001030, #00336E);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: #fff;
            padding: 20px;
            margin-top: -100px;
        }

        .left-panel h2 {
            font-size: 32px;
            margin-bottom: 20px;
            text-align: center;
        }

        .left-panel .btn-container {
            position: relative;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
        }

        .left-panel .btn {
            width: 150px;
            padding: 15px 0;
            background-color: white;
            color: #00205b;
            border: none;
            border-radius: 25px;
            margin: 10px 0;
            font-size: 18px;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            z-index: 1;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .left-panel .btn:hover {
            background-color: #f29900;
            color: white;
        }

        .right-panel {
            width: 60%;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo img {
            width: 200px;
            margin-bottom: 10px;
            margin-top: -100px;
        }

        .logo h3 {
            font-size: 30px;
            color: #00205b;
        }

        form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .input-box {
            position: relative;
            margin-bottom: 15px;
        }

        .input-box p {
            margin-bottom: 8px;
            font-size: 16px;
            color: #333;
        }

        .input-box input {
            width: 100%;
            border: 2px solid #ddd;
            border-radius: 5px;
            padding: 12px;
            font-size: 16px;
            outline: none;
            transition: border-color 0.3s;
        }

        .input-box input:focus {
            border-color: #00205b;
        }

        .signup-btn {
            width: 100%;
            padding: 14px;
            background-color: #00205b;
            color: #fff;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
            margin-top: 10px;
        }

        .message {
            text-align: center;
            margin-top: 15px;
            padding: 10px;
            border-radius: 5px;
        }

        .error-message {
            color: #721c24;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
        }

        .success-message {
            color: #155724;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
        }

        .signup-btn:hover {
            background-color: #f29900;
        }

        .admin-badge {
            background-color: #f29900;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            display: inline-block;
            margin-top: 10px;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <div class="signup-container">
        <div class="signup-box">
            <div class="left-panel">
                <div class="logo">
                    <img src="images/uniklLogo.png" alt="Logo">
                </div>
                <div class="btn-container">
                    <button onclick="window.location.href='admin_login.php'" class="btn">LOGIN</button>
                    <button onclick="window.location.href='admin_signup.php'" class="btn">SIGN UP</button>
                </div>
            </div>
            <div class="right-panel">
                <div class="logo">
                    <h3>ADMIN REGISTRATION</h3>
                    <span class="admin-badge">Authorized Personnel Only</span>
                </div>
                <?php if (!empty($success_message)): ?>
                    <div class="message success-message"><?php echo $success_message; ?></div>
                <?php endif; ?>
                <?php if (!empty($error_message)): ?>
                    <div class="message error-message"><?php echo $error_message; ?></div>
                <?php endif; ?>
                <form action="admin_signup.php" method="post">
                    <div class="input-box">
                        <p>Admin Name</p>
                        <input type="text" name="admin_name" id="admin_name" placeholder="Enter your full name" required>
                    </div>
                    <div class="input-box">
                        <p>Email</p>
                        <input type="email" name="email" id="email" placeholder="Enter your email" required>
                    </div>
                    <div class="input-box">
                        <p>Password</p>
                        <input type="password" name="password" id="password" placeholder="Enter your password" required>
                    </div>
                    <div class="input-box">
                        <p>Admin Key</p>
                        <input type="password" name="admin_key" id="admin_key" placeholder="Enter admin access key" required>
                    </div>
                    <button type="submit" name="signup" class="signup-btn">CREATE ADMIN ACCOUNT</button>
                </form>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="admin_login.php" style="color: #00205b; text-decoration: none;">Back to Admin Login</a>
                </div>
            </div>
        </div>
    </div>
</body>

</html>