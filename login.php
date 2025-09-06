<?php
// login.php
session_start();
include 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Retrieve and sanitize user input
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Fetch user data including avatar information
    $stmt = $conn->prepare("SELECT id, username, password, store_id, avatar_id, custom_avatar_path FROM users WHERE username = ?");
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);

        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['store_id'] = $user['store_id']; // Store the store_id

        // Handle avatar info
        if ($user['custom_avatar_path']) {
            // Custom avatar (uploaded by the user)
            $_SESSION['avatar'] = $user['custom_avatar_path'];
        } elseif ($user['avatar_id']) {
            // Predefined avatar (from the avatars table)
            $avatarQuery = "SELECT image_url FROM avatars WHERE id = ?";
            $avatarStmt = $conn->prepare($avatarQuery);
            $avatarStmt->bind_param("i", $user['avatar_id']);
            $avatarStmt->execute();
            $avatarResult = $avatarStmt->get_result();
            $avatar = $avatarResult->fetch_assoc();
            $_SESSION['avatar'] = $avatar['image_url'];
            $avatarStmt->close();
        } else {
            // No avatar set
            $_SESSION['avatar'] = null;
        }

        // Redirect user to the dashboard or the profile page
        header("Location: dashboard.php");
        exit();
    } else {
        $error_message = "Invalid credentials.";
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <!-- ===== Meta Tags ===== -->
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
   
    <!-- ===== Google Font Import ===== -->
    <link href="https://fonts.googleapis.com/css?family=Raleway:400,700&display=swap" rel="stylesheet">

    <!-- ===== Font Awesome for Icons ===== -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css" integrity="sha512-HK5fgLBL+xZ3MlQIKvXkJYYvZtCMoqOL4E4k5rL9CbbYJZkK9mE7aUxAEmwh5PnJ9iD4TzI5tY8D5F7rYg3i6A==" crossorigin="anonymous" />

    <title>Login</title>
    <style>
        /* ===== Reset and Base Styles ===== */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;	
            font-family: Raleway, sans-serif;
        }

        body {
            background: linear-gradient(90deg, #C7C5F4, #776BCC);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            overflow: hidden;
        }

        .screen {		
            background: linear-gradient(90deg, #5D54A4, #7C78B8);		
            position: relative;	
            width: 360px;
            max-width: 90%;
            padding: 40px 20px;
            box-shadow: 0px 0px 24px rgba(92, 86, 150, 0.5);
            border-radius: 15px;
            overflow: hidden;
        }

        .screen__content {
            z-index: 1;
            position: relative;	
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .screen__background {		
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 0;
            clip-path: circle(100% at 100% 0%);
            transform: rotate(45deg);
        }

        .screen__background__shape {
            transform: rotate(45deg);
            position: absolute;
        }

        .screen__background__shape1 {
            height: 520px;
            width: 520px;
            background: #FFF;	
            top: -50px;
            right: 120px;	
            border-radius: 0 72px 0 0;
        }

        .screen__background__shape2 {
            height: 220px;
            width: 220px;
            background: #6C63AC;	
            top: -172px;
            right: 0;	
            border-radius: 32px;
        }

        .screen__background__shape3 {
            height: 540px;
            width: 190px;
            background: linear-gradient(270deg, #5D54A4, #6A679E);
            top: -24px;
            right: 0;	
            border-radius: 32px;
        }

        .screen__background__shape4 {
            height: 400px;
            width: 200px;
            background: #7E7BB9;	
            top: 420px;
            right: 50px;	
            border-radius: 60px;
        }

        .login {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .login__field {
            width: 100%;
            padding: 10px 0px;	
            position: relative;	
            display: flex;
            align-items: center;
        }

        .login__icon {
            position: absolute;
            left: 10px;
            color: #7875B5;
            font-size: 18px;
        }

        .login__input {
            border: none;
            border-bottom: 2px solid #D1D1D4;
            background: none;
            padding: 10px 10px 10px 40px;
            font-weight: 700;
            width: 100%;
            transition: .2s;
            color: #4C489D;
            font-size: 16px;
        }

        .login__input::placeholder {
            color: #7875B5;
            font-weight: 500;
        }

        .login__input:active,
        .login__input:focus,
        .login__input:hover {
            outline: none;
            border-bottom-color: #6A679E;
        }

        .login__submit {
            background: #fff;
            font-size: 14px;
            margin-top: 30px;
            padding: 16px 20px;
            border-radius: 26px;
            border: 1px solid #D4D3E8;
            text-transform: uppercase;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            color: #4C489D;
            box-shadow: 0px 2px 2px rgba(92, 86, 150, 0.1);
            cursor: pointer;
            transition: .2s;
        }

        .login__submit:active,
        .login__submit:focus,
        .login__submit:hover {
            border-color: #6A679E;
            outline: none;
            transform: translateY(-2px);
            box-shadow: 0px 4px 8px rgba(92, 86, 150, 0.2);
        }

        .button__icon {
            font-size: 18px;
            margin-left: 10px;
            color: #7875B5;
            transition: transform 0.3s ease;
        }

        .login__submit:hover .button__icon {
            transform: translateX(5px);
        }

        .social-login {	
            width: 100%;
            margin-top: 40px;
            text-align: center;
            color: #fff;
        }

        .social-login h3 {
            margin-bottom: 10px;
            font-size: 16px;
            color: #7875B5;
        }

        .social-icons {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }

        .social-login__icon {
            padding: 10px;
            color: #fff;
            text-decoration: none;	
            text-shadow: 0px 0px 8px #7875B5;
            font-size: 18px;
            border-radius: 50%;
            transition: transform 0.3s ease, background-color 0.3s ease;
        }

        .social-login__icon:hover {
            transform: scale(1.2);
            background-color: rgba(255, 255, 255, 0.2);
        }

        /* ===== Error Message Styling ===== */
        .error-message {
            color: #FF4D4D;
            text-align: center;
            margin-bottom: 15px;
            font-weight: 600;
            font-size: 14px;
        }

        /* ===== Signup Link Styling ===== */
        .signup-link {
            text-align: center;
            margin-top: 20px;
            color: #fff;
            font-size: 14px;
        }

        .signup-link a {
            color: #FFD700;
            font-weight: 700;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .signup-link a:hover {
            color: #FFA500;
        }

        /* ===== Responsive Styling ===== */
        @media (max-width: 768px) {
            .screen {
                width: 320px;
                padding: 30px 15px;
            }

            .login__input {
                font-size: 14px;
            }

            .login__submit {
                padding: 14px 18px;
                font-size: 13px;
            }

            .button__icon {
                font-size: 16px;
            }

            .social-login h3 {
                font-size: 14px;
            }

            .social-login__icon {
                font-size: 16px;
                padding: 8px;
            }
        }

        @media (max-width: 480px) {
            .screen {
                width: 280px;
                padding: 25px 10px;
            }

            .login__input {
                font-size: 13px;
                padding: 8px 10px 8px 35px;
            }

            .login__submit {
                padding: 12px 16px;
                font-size: 12px;
            }

            .button__icon {
                font-size: 14px;
            }

            .social-login h3 {
                font-size: 12px;
            }

            .social-login__icon {
                font-size: 14px;
                padding: 6px;
            }
        }

        @media (max-width: 320px) {
            .screen {
                width: 240px;
                padding: 20px 5px;
            }

            .login__input {
                font-size: 12px;
                padding: 6px 8px 6px 30px;
            }

            .login__submit {
                padding: 10px 14px;
                font-size: 11px;
            }

            .button__icon {
                font-size: 12px;
            }

            .social-login h3 {
                font-size: 10px;
            }

            .social-login__icon {
                font-size: 12px;
                padding: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="screen">
        <div class="screen__content">
            <!-- Display Error Message if Exists -->
            <?php if (isset($error_message)) { echo "<p class='error-message'>" . htmlspecialchars($error_message) . "</p>"; } ?>

            <form class="login" action="login.php" method="POST">
                <div class="login__field">
                    <i class="login__icon fas fa-user"></i>
                    <input type="text" class="login__input" placeholder="User name / Email" name="username" required autofocus>
                </div>
                <div class="login__field">
                    <i class="login__icon fas fa-lock"></i>
                    <input type="password" class="login__input" placeholder="Password" name="password" required>
                </div>
                <button class="button login__submit" type="submit">
                    <span class="button__text">Log In Now</span>
                    <i class="button__icon fas fa-chevron-right"></i>
                </button>				
            </form>
            <div class="signup-link">
            <p><a href="forgot_password.php">Forgot your password?</a></p>
        </div>
            <div class="social-login">
                <h3>Log in via</h3>
                <div class="social-icons">
                    <a href="#" class="social-login__icon fab fa-instagram"></a>
                    <a href="#" class="social-login__icon fab fa-facebook-f"></a>
                    <a href="#" class="social-login__icon fab fa-twitter"></a>
                </div>
            </div>
            <div class="signup-link">
                <p>Don’t have an account? <a href="signup.php">Signup here</a></p>
            </div>
        </div>
        <div class="screen__background">
            <span class="screen__background__shape screen__background__shape4"></span>
            <span class="screen__background__shape screen__background__shape3"></span>		
            <span class="screen__background__shape screen__background__shape2"></span>
            <span class="screen__background__shape screen__background__shape1"></span>
        </div>		
    </div>  

    <!-- Optional: Remove Bootstrap JS and Dependencies if not used elsewhere -->
    <!--
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.4.4/dist/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    -->
</body>
</html>
