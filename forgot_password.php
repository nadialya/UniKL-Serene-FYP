<?php
// Start the session
session_start();

// Set a consistent timezone
date_default_timezone_set('Asia/Kuala_Lumpur'); // Set to Malaysia timezone

// Include database connection
include 'db_connection.php';

// Use PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Load Composer's autoloader
require 'vendor/autoload.php';

$message = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    
    // Verify email is from UniKL domain or gmail.com
    if (!preg_match('/@(s\.unikl\.edu\.my|gmail\.com)$/', $email)) {
        $error = "Only UniKL student emails (@s.unikl.edu.my) or Gmail (@gmail.com) are allowed.";
    } else {
        // Check if email exists in database
        $sql = "SELECT user_id, user_name FROM users WHERE email = ?";
        $stmt = $con->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Generate token
            $token = bin2hex(random_bytes(32));
            
            // Explicitly create timestamps using the same method
            $current_time = date('Y-m-d H:i:s');
            $expires_time = date('Y-m-d H:i:s', strtotime('+60 minutes'));
            
            // Delete any existing tokens for this user
            $delete_sql = "DELETE FROM password_reset_tokens WHERE user_id = ?";
            $delete_stmt = $con->prepare($delete_sql);
            $delete_stmt->bind_param("i", $user['user_id']);
            $delete_stmt->execute();
            
            // Store token in database with explicit created_at timestamp
            $sql = "INSERT INTO password_reset_tokens (user_id, token, created_at, expires_at) VALUES (?, ?, ?, ?)";
            $stmt = $con->prepare($sql);
            $stmt->bind_param("isss", $user['user_id'], $token, $current_time, $expires_time);
            
            if ($stmt->execute()) {
                // Verify timestamps were stored correctly
                $verify_sql = "SELECT created_at, expires_at FROM password_reset_tokens WHERE token = ?";
                $verify_stmt = $con->prepare($verify_sql);
                $verify_stmt->bind_param("s", $token);
                $verify_stmt->execute();
                $verify_result = $verify_stmt->get_result();
                $token_data = $verify_result->fetch_assoc();
                
                // Send email
                $mail = new PHPMailer(true);
                
                try {
                    // Server settings
                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = 'uniklserene@gmail.com'; // Replace with your Gmail
                    $mail->Password = 'ypxv gsgp dhgg edoz'; // Replace with your app password
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = 587;
                    
                    // Recipients
                    $mail->setFrom('uniklserene@gmail.com', 'UniKL SERENE');
                    $mail->addAddress($email, $user['user_name']);
                    
                    // Content
                    $mail->isHTML(true);
                    $mail->Subject = 'Reset Your UniKL SERENE Password';
                    
                    $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/FYP/reset_password.php?token=" . $token;
                    
                    $mail->Body = "
                        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                            <div style='background-color: #00205b; color: white; padding: 20px; text-align: center;'>
                                <h1>UniKL SERENE Password Reset</h1>
                            </div>
                            <div style='padding: 20px; border: 1px solid #ddd; background-color: #f9f9f9;'>
                                <p>Hello {$user['user_name']},</p>
                                <p>We received a request to reset your password. If you didn't make this request, you can safely ignore this email.</p>
                                <p>To reset your password, click the button below:</p>
                                <div style='text-align: center; margin: 30px 0;'>
                                    <a href='{$reset_link}' style='background-color: #00205b; color: white; padding: 12px 20px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Reset Password</a>
                                </div>
                                <p>Or copy and paste this link into your browser:</p>
                                <p>{$reset_link}</p>
                                <p>This link will expire in 1 hour.</p>
                                <p>Regards,<br>The UniKL SERENE Team</p>
                            </div>
                        </div>
                    ";
                    
                    $mail->AltBody = "Hello {$user['user_name']},\n\nWe received a request to reset your password. To reset your password, please visit this link: {$reset_link}\n\nThis link will expire in 1 hour.\n\nRegards,\nThe UniKL SERENE Team";
                    
                    $mail->send();
                    $message = "Password reset link has been sent to your email. Please check your inbox.";
                } catch (Exception $e) {
                    $error = "Error sending email: {$mail->ErrorInfo}";
                }
            } else {
                $error = "Error creating password reset token.";
            }
        } else {
            // Don't reveal if email exists or not for security
            $message = "If your email exists in our system, you will receive a password reset link shortly.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - UniKL SERENE</title>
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
            text-align: center;
        }

        h2 {
            color: #00205b;
            margin-bottom: 20px;
        }

        p {
            color: #666;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .input-box {
            margin-bottom: 20px;
            text-align: left;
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
            margin-top: 10px;
        }

        .reset-btn:hover {
            background-color: #f29900;
        }

        .back-link {
            display: inline-block;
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
        }

        .error {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            color: #721c24;
            background-color: #f8d7da;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Forgot Password</h2>
        
        <p>Enter your UniKL student email address and we'll send you a link to reset your password.</p>
        
        <?php if (!empty($message)): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form action="" method="post">
            <div class="input-box">
                <p>Email</p>
                <input type="email" name="email" placeholder="Enter your UniKL student email" required>
            </div>
            
            <button type="submit" class="reset-btn">Send Reset Link</button>
        </form>
        
        <a href="login.php" class="back-link">← Back to Login</a>
    </div>
</body>
</html>
