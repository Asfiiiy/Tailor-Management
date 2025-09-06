<?php
// signup.php
session_start();
include 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Retrieve and sanitize user input
    $store_name = trim($_POST['store_name']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Basic validation
    if (empty($store_name) || empty($email) || empty($username) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Check for existing user
        $checkUser = $conn->prepare("SELECT id FROM users WHERE username = ?");
        if (!$checkUser) {
            die("Prepare failed: " . htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8'));
        }
        $checkUser->bind_param("s", $username);
        $checkUser->execute();
        $result = $checkUser->get_result();

        if ($result->num_rows > 0) {
            $error = "Username already exists.";
        } else {
            // Hash the password securely
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);

            // Begin transaction to ensure both inserts succeed or fail together
            $conn->begin_transaction();

            try {
                // Insert into 'stores' table
                $insertStore = $conn->prepare("INSERT INTO stores (store_name, email) VALUES (?, ?)");
                if (!$insertStore) {
                    throw new Exception("Prepare failed for stores table: " . htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8'));
                }
                $insertStore->bind_param("ss", $store_name, $email);
                if (!$insertStore->execute()) {
                    throw new Exception("Execute failed for stores table: " . htmlspecialchars($insertStore->error, ENT_QUOTES, 'UTF-8'));
                }
                $store_id = $insertStore->insert_id;
                $insertStore->close();

                // Insert into 'users' table
                $stmt = $conn->prepare("INSERT INTO users (store_id, store_name, email, username, password) VALUES (?, ?, ?, ?, ?)");
                if (!$stmt) {
                    throw new Exception("Prepare failed for users table: " . htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8'));
                }
                $stmt->bind_param("issss", $store_id, $store_name, $email, $username, $hashed_password);
                if (!$stmt->execute()) {
                    throw new Exception("Execute failed for users table: " . htmlspecialchars($stmt->error, ENT_QUOTES, 'UTF-8'));
                }
                $stmt->close();

                // Commit transaction
                $conn->commit();

                // Redirect to login page with success message
                header("Location: login.php?signup=success");
                exit();
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                // Log the error for debugging (consider logging to a file in production)
                error_log("Signup Error: " . $e->getMessage());
                $error = "An error occurred during signup. Please try again later.";
            }
        }
        $checkUser->close();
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

    <title>Signup</title>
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

        .signup {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .signup__field {
            width: 100%;
            padding: 10px 0px;	
            position: relative;	
            display: flex;
            align-items: center;
        }

        .signup__icon {
            position: absolute;
            left: 10px;
            color: #7875B5;
            font-size: 18px;
        }

        .signup__input {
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

        .signup__input::placeholder {
            color: #7875B5;
            font-weight: 500;
        }

        .signup__input:active,
        .signup__input:focus,
        .signup__input:hover {
            outline: none;
            border-bottom-color: #6A679E;
        }

        .signup__submit {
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

        .signup__submit:active,
        .signup__submit:focus,
        .signup__submit:hover {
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

        .signup__submit:hover .button__icon {
            transform: translateX(5px);
        }

        .social-signup {	
            width: 100%;
            margin-top: 40px;
            text-align: center;
            color: #fff;
        }

        .social-signup h3 {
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

        .social-signup__icon {
            padding: 10px;
            color: #fff;
            text-decoration: none;	
            text-shadow: 0px 0px 8px #7875B5;
            font-size: 18px;
            border-radius: 50%;
            transition: transform 0.3s ease, background-color 0.3s ease;
        }

        .social-signup__icon:hover {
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

        /* ===== Login Link Styling ===== */
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #fff;
            font-size: 14px;
        }

        .login-link a {
            color: #FFD700;
            font-weight: 700;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .login-link a:hover {
            color: #FFA500;
        }

        /* ===== Responsive Styling ===== */
        @media (max-width: 768px) {
            .screen {
                width: 320px;
                padding: 30px 15px;
            }

            .signup__input {
                font-size: 14px;
            }

            .signup__submit {
                padding: 14px 18px;
                font-size: 13px;
            }

            .button__icon {
                font-size: 16px;
            }

            .social-signup h3 {
                font-size: 14px;
            }

            .social-signup__icon {
                font-size: 16px;
                padding: 8px;
            }
        }

        @media (max-width: 480px) {
            .screen {
                width: 280px;
                padding: 25px 10px;
            }

            .signup__input {
                font-size: 13px;
                padding: 8px 10px 8px 35px;
            }

            .signup__submit {
                padding: 12px 16px;
                font-size: 12px;
            }

            .button__icon {
                font-size: 14px;
            }

            .social-signup h3 {
                font-size: 12px;
            }

            .social-signup__icon {
                font-size: 14px;
                padding: 6px;
            }
        }

        @media (max-width: 320px) {
            .screen {
                width: 240px;
                padding: 20px 5px;
            }

            .signup__input {
                font-size: 12px;
                padding: 6px 8px 6px 30px;
            }

            .signup__submit {
                padding: 10px 14px;
                font-size: 11px;
            }

            .button__icon {
                font-size: 12px;
            }

            .social-signup h3 {
                font-size: 10px;
            }

            .social-signup__icon {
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
            <?php
            if (isset($error)) {
                echo "<p class='error-message'>" . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . "</p>";
            }
            ?>

            <form class="signup" action="signup.php" method="POST">
                <div class="signup__field">
                    <i class="signup__icon fas fa-store"></i>
                    <input type="text" class="signup__input" placeholder="Store Name" name="store_name" required>
                </div>
                <div class="signup__field">
                    <i class="signup__icon fas fa-envelope"></i>
                    <input type="email" class="signup__input" placeholder="Email" name="email" required>
                </div>
                <div class="signup__field">
                    <i class="signup__icon fas fa-user"></i>
                    <input type="text" class="signup__input" placeholder="Username" name="username" required>
                </div>
                <div class="signup__field">
                    <i class="signup__icon fas fa-lock"></i>
                    <input type="password" class="signup__input" placeholder="Password" name="password" required>
                </div>
                <button class="button signup__submit" type="submit">
                    <span class="button__text">Signup Now</span>
                    <i class="button__icon fas fa-chevron-right"></i>
                </button>				
            </form>
            <div class="social-signup">
                <h3>Sign up via</h3>
                <div class="social-icons">
                    <a href="#" class="social-signup__icon fab fa-instagram"></a>
                    <a href="#" class="social-signup__icon fab fa-facebook-f"></a>
                    <a href="#" class="social-signup__icon fab fa-twitter"></a>
                </div>
            </div>
            <div class="login-link">
                <p>Already have an account? <a href="login.php">Login here</a></p>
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
