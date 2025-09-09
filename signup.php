<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Signup Page</title>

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

        .signup-btn {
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

        .signup-btn:hover {
            background-color: #f29900;
            /* UniKL Yellow Hover */
        }
    </style>
</head>

<body>
    <?php
    // Include database connection at the very beginning
    include 'db_connection.php';

    // Initialize an error message variable
    $error_message = "";

    // Process form data if the form is submitted
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        // Check if connection ($con) is successful before using it
        if ($con) {
            // Get user inputs and sanitize them
            $user_name = mysqli_real_escape_string($con, $_POST['user_name']);
            $email = mysqli_real_escape_string($con, $_POST['email']);
            $password = mysqli_real_escape_string($con, $_POST['password']);

            // Check if email has the required domain "@s.unikl.edu.my"
            if (!preg_match('/@s\.unikl\.edu\.my$/', $email)) {
                $error_message = "Only emails with @s.unikl.edu.my domain are allowed.";
            } else {
                // Check if email already exists in the database
                $check_email_query = "SELECT * FROM users WHERE email='$email'";
                $check_email_result = mysqli_query($con, $check_email_query);

                if (mysqli_num_rows($check_email_result) > 0) {
                    $error_message = "Email is already registered. Please use another email.";
                } else {
                    // Hash the password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    // Insert user data into the database
                    $sql = "INSERT INTO users (user_name, email, password) VALUES ('$user_name', '$email', '$hashed_password')";

                    if (mysqli_query($con, $sql)) {
                        echo "<script>alert('Account created successfully!'); window.location.href = 'login.php';</script>";
                    } else {
                        $error_message = "Error: " . mysqli_error($con);
                    }
                }
            }
        } else {
            $error_message = "Database connection failed.";
        }
    }

    // Close the database connection
    mysqli_close($con);
    ?>
    <div class="login-container">
        <div class="login-box">
            <div class="left-panel">
                <div class="logo">
                    <img src="images/uniklLogo.png" alt="Logo">
                </div>
                <div class="btn-container">
                    <button onclick="window.location.href='login.php'" class="btn">LOGIN</button>
                </div>
            </div>
            <div class="right-panel">
                <div class="logo">
                    <h3>Sign up</h3>
                </div>
                <form action="signup.php" method="post">
                    <div class="input-box">
                        <p>Name</p>
                        <input type="text" name="user_name" id="user_name" placeholder="Enter your name" required>
                    </div>
                    <div class="input-box">
                        <p>Email</p>
                        <input type="email" name="email" id="email" placeholder="Enter your UniKL student email (@s.unikl.edu.my)" required>
                    </div>
                    <div class="input-box">
                        <p>Password</p>
                        <input type="password" name="password" id="password" placeholder="Enter your password" required>
                    </div>
                    <?php if (!empty($error_message)): ?>
                        <div class="error-message"><?php echo $error_message; ?></div>
                    <?php endif; ?>
                    <button type="submit" name="signup" class="signup-btn">SIGN UP</button>
                </form>
            </div>
        </div>
    </div>

</body>

</html>