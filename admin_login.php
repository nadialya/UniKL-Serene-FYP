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
    } else {
        // Check if the connection was successful
        if ($con) {
            // Prepare the SQL query to check in users table with admin role
            $sql = "SELECT * FROM users WHERE email = ? AND role = 'admin'";
            $stmt = $con->prepare($sql);

            if ($stmt) {
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();

                // Check if admin exists
                if ($result->num_rows === 1) {
                    $admin = $result->fetch_assoc();

                    // Check account status
                    if ($admin['status'] === 'banned') {
                        $error_message = "This admin account has been banned. Please contact the system super administrator.";
                    } elseif ($admin['status'] === 'suspended') {
                        $error_message = "This admin account has been suspended. Please contact the system super administrator.";
                    }
                    // Only proceed if account is active
                    elseif ($admin['status'] === 'active' || empty($admin['status'])) {
                        // Verify password
                        if (password_verify($password, $admin['password'])) {
                            // Update the last login timestamp
                            $update_sql = "UPDATE users SET last_login = NOW() WHERE user_id = ?";
                            $update_stmt = $con->prepare($update_sql);
                            $update_stmt->bind_param("i", $admin['user_id']);
                            $update_stmt->execute();

                            // Store session variables
                            $_SESSION['admin_id'] = $admin['user_id'];
                            $_SESSION['admin_name'] = $admin['user_name'];
                            $_SESSION['role'] = $admin['role'];
                            $_SESSION['is_admin'] = true;

                            // Redirect to admin dashboard
                            header("Location: admin_dashboard.php");
                            exit();
                        } else {
                            $error_message = "Incorrect password.";
                        }
                    } else {
                        $error_message = "Account status is unknown. Please contact super administrator.";
                    }
                } else {
                    $error_message = "No admin found with that email.";
                }

                // Close the prepared statement
                $stmt->close();
            } else {
                $error_message = "Database query failed.";
            }
        } else {
            $error_message = "Database connection failed.";
        }

        // Close the database connection
        $con->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>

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

        .login-btn {
            width: 100%;
            padding: 14px;
            background-color: #00205b;
            color: #fff;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }

        .error-message {
            color: red;
            font-size: 16px;
            margin-top: 10px;
        }

        .login-btn:hover {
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
    <div class="login-container">
        <div class="login-box">
            <div class="left-panel">
                <div class="logo">
                    <img src="images/uniklLogo.png" alt="Logo">
                    <img src="images/SEAARENE.png" alt="SEAARENE Logo" class="logo-image-serene">

                </div>
                <div class="btn-container">
                    <button onclick="window.location.href='admin_login.php'" class="btn">LOGIN</button>
                    <button onclick="window.location.href='admin_signup.php'" class="btn">SIGN UP</button>
                </div>
            </div>
            <div class="right-panel">
                <div class="logo">
                    <h3>ADMIN PORTAL</h3>
                    <span class="admin-badge">Restricted Access</span>
                </div>
                <form action="admin_login.php" method="post">
                    <div class="input-box">
                        <p>Email</p>
                        <input type="email" name="email" id="email" placeholder="Enter your admin email">
                    </div>
                    <div class="input-box">
                        <p>Password</p>
                        <input type="password" name="password" id="password" placeholder="Enter your password">
                        <?php if (!empty($error_message)): ?>
                            <div class="error-message"><?php echo $error_message; ?></div>
                        <?php endif; ?>
                    </div>
                    <button type="submit" name="login" class="login-btn">LOGIN</button>
                </form>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="login.php" style="color: #00205b; text-decoration: none;">Back to User Login</a>
                </div>
            </div>
        </div>
    </div>
</body>

</html>