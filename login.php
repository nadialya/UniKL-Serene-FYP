<?php
// Start the session at the very top
session_start();

// Include database connection file
include 'db_connection.php';

// Initialize error message variable
$error_message = '';

// Check if form is submitted
if (isset($_POST['login'])) {
    // Get email and password from form input
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Validate email and password
    if (empty($email) || empty($password)) {
        $error_message = "Email and password are required.";
    }
    // Check if email has the required domain "@s.unikl.edu.my"
    elseif (!preg_match('/@s\.unikl\.edu\.my$/', $email)) {
        $error_message = "Only UniKL student emails (@s.unikl.edu.my) are allowed.";
    } else {
        // Check if the connection was successful
        if ($con) {
            // Prepare the SQL query
            $sql = "SELECT * FROM users WHERE email = ?";
            $stmt = $con->prepare($sql);

            if ($stmt) {
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();

                // Check if user exists
                if ($result->num_rows === 1) {
                    $user = $result->fetch_assoc();

                    // Check user account status before verifying password
                    if ($user['status'] === 'banned') {
                        $error_message = "Your account has been permanently banned due to violation of our terms of service.";
                    } elseif ($user['status'] === 'suspended') {
                        $error_message = "Your account has been temporarily suspended. Please contact the system administrator to reactivate your account.";
                    }
                    // Only proceed with login if account is active
                    elseif ($user['status'] === 'active' || empty($user['status'])) {
                        // Verify password
                        if (password_verify($password, $user['password'])) {
                            // Update the last login timestamp
                            $update_sql = "UPDATE users SET last_login = NOW() WHERE user_id = ?";
                            $update_stmt = $con->prepare($update_sql);
                            $update_stmt->bind_param("i", $user['user_id']);
                            $update_stmt->execute();

                            // Store session variables
                            $_SESSION['user_id'] = $user['user_id'];
                            $_SESSION['user_name'] = $user['user_name'];
                            $_SESSION['role'] = $user['role'];

                            // Redirect to homepage
                            header("Location: homepage.php");
                            exit();
                        } else {
                            $error_message = "Incorrect password."; // Set error message
                        }
                    } else {
                        $error_message = "Account status is unknown. Please contact support.";
                    }
                } else {
                    $error_message = "No user found with that email."; // Set error message
                }

                // Close the prepared statement
                $stmt->close();
            } else {
                $error_message = "Database query failed."; // Set error message
            }
        } else {
            $error_message = "Database connection failed."; // Set error message
        }

        // Close the database connection
        $con->close();
    }
}

// Show a message if the user deleted their account
if (isset($_GET['deleted']) && $_GET['deleted'] == 1) {
    $success_message = "Your account has been successfully deleted. We're sorry to see you go!";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Page</title>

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

        .login-container {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            height: 100%;
        }

        .login-box {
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
            background: linear-gradient(45deg, #FFF0E0, #FFD1C1, #FFE4A6, #F0E4FF);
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
            /* UniKL Blue for text */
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
            background-color: #e5f3fd;
            /* Hover effect using UniKL Yellow */
            color: #00205b;
        }

        .left-panel .btn:before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            width: 60px;
            height: 100%;

            border-radius: 0 100px 100px 0;
            z-index: -1;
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
            /* UniKL Blue */
        }

        form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .input-box {
            position: relative;
            margin-bottom: 20px;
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

        .forgot-password {
            display: block;
            text-align: center;
            margin-bottom: 20px;
            color: #00205b;
            text-decoration: none;
            font-size: 15px;
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        .login-btn {
            width: 100%;
            padding: 14px;
            background-color: #00205b;
            /* UniKL Blue */
            color: #fff;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }

        .error-message {
            color: red;
            /* Error message color */
            font-size: 16px;
            margin-top: 30px;
            /* Adjust position as needed */
        }

        .login-btn:hover {
            background-color: #f29900;
            /* UniKL Yellow Hover */
        }

        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>

    <div class="login-container">
        <div class="login-box">
            <div class="left-panel">
                <div class="logo">
                    <img src="images/uniklLogo.png" alt="Logo">
                    <img src="images/SEAARENE.png" alt="SEAARENE Logo" class="logo-image-serene">

                </div>
                <div class="btn-container">
                    <button onclick="window.location.href='signup.php'" class="btn">SIGN UP</button>
                    <button onclick="window.location.href='admin_login.php'" class="btn">ADMIN LOGIN</button>
                </div>
            </div>
            <div class="right-panel">
                <div class="logo">
                    <h3>WELCOME TO UNIKL SERENE</h3>
                </div>
                <?php if (isset($success_message)): ?>
                    <div class="success-message">
                        <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>
                <form action="login.php" method="post">
                    <div class="input-box">
                        <p>Email</p>
                        <input type="email" name="email" id="email" placeholder="Enter your UniKL student email">
                    </div>
                    <div class="input-box">
                        <p>Password</p>
                        <input type="password" name="password" id="password" placeholder="Enter your password">
                        <?php if (!empty($error_message)): ?>
                            <div class="error-message"><?php echo $error_message; ?></div>
                        <?php endif; ?>
                    </div>
                    <a href="forgot_password.php" class="forgot-password">Forgot Password?</a>
                    <button type="submit" name="login" class="login-btn">LOGIN</button>
                </form>
            </div>
        </div>
    </div>
</body>

</html>