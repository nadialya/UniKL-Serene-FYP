<?php
// Start the session
session_start();

// Include database connection
include 'db_connection.php';

$message = '';
$error = '';
$token_valid = false;

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    // Verify token is valid and not expired
    $sql = "SELECT prt.*, u.email, u.user_name 
            FROM password_reset_tokens prt 
            JOIN users u ON prt.user_id = u.user_id 
            WHERE prt.token = ? AND prt.used = 0 AND prt.expires_at > NOW()";
    
    $stmt = $con->prepare($sql);
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $token_data = $result->fetch_assoc();
        $token_valid = true;
    } else {
        $error = "Invalid or expired token. Please request a new password reset link.";
    }
} else {
    $error = "No token provided. Please request a password reset link.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && $token_valid) {
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $token = $_POST['token'];
    
    // Validate password
    if (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Verify token again (double-check)
        $sql = "SELECT * FROM password_reset_tokens 
                WHERE token = ? AND used = 0 AND expires_at > NOW()";
        
        $stmt = $con->prepare($sql);
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $token_data = $result->fetch_assoc();
            
            // Update password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET password = ? WHERE user_id = ?";
            $stmt = $con->prepare($sql);
            $stmt->bind_param("si", $hashed_password, $token_data['user_id']);
            
            if ($stmt->execute()) {
                // Mark token as used
                $sql = "UPDATE password_reset_tokens SET used = 1 WHERE token = ?";
                $stmt = $con->prepare($sql);
                $stmt->bind_param("s", $token);
                $stmt->execute();
                
                $message = "Your password has been reset successfully. You can now <a href='login.php'>login</a> with your new password.";
            } else {
                $error = "Error updating password. Please try again.";
            }
        } else {
            $error = "Invalid or expired token. Please request a new password reset link.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - UniKL SERENE</title>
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

        .container {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
            width: 500px;
            padding: 40px;
        }

        h2 {
            color: #00205b;
            margin-bottom: 20px;
            text-align: center;
        }

        p {
            color: #666;
            margin-bottom: 30px;
            line-height: 1.6;
            text-align: center;
        }

        .input-box {
            margin-bottom: 20px;
        }

        .input-box p {
            margin-bottom: 8px;
            font-size: 16px;
            color: #333;
            text-align: left;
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

        .reset-btn {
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

        .reset-btn:hover {
            background-color: #f29900;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #00205b;
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            color: #155724;
            background-color: #d4edda;
            text-align: center;
        }

        .error {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            color: #721c24;
            background-color: #f8d7da;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Reset Your Password</h2>
        
        <?php if (!empty($message)): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="error"><?php echo $error; ?></div>
            <a href="forgot_password.php" class="back-link">Request a new reset link</a>
        <?php endif; ?>
        
        <?php if ($token_valid): ?>
            <p>Hello <?php echo htmlspecialchars($token_data['user_name']); ?>, please create a new password for your account.</p>
            
            <form action="" method="post">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                
                <div class="input-box">
                    <p>New Password</p>
                    <input type="password" name="password" placeholder="Enter new password" required>
                </div>
                
                <div class="input-box">
                    <p>Confirm Password</p>
                    <input type="password" name="confirm_password" placeholder="Confirm new password" required>
                </div>
                
                <button type="submit" class="reset-btn">Reset Password</button>
            </form>
        <?php endif; ?>
        
        <?php if (empty($message)): ?>
            <a href="login.php" class="back-link">← Back to Login</a>
        <?php endif; ?>
    </div>
</body>
</html>
