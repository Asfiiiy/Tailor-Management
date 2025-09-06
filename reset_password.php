<?php
include 'db_connection.php';
session_start();

// Check if the token is set in the URL
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    // Check if the token exists and is still valid
    $stmt = $conn->prepare("SELECT email, expires FROM password_resets WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $reset_request = $result->fetch_assoc();
        
        // If the token has expired, show an error
        if (time() > $reset_request['expires']) {
            $error_message = "This reset link has expired.";
        } else {
            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                // Retrieve and sanitize the new password
                $new_password = $_POST['password'];
                
                // Hash the new password
                $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

                // Update the user's password in the database
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
                $stmt->bind_param("ss", $hashed_password, $reset_request['email']);
                $stmt->execute();
                
                // Delete the reset token from the password_resets table
                $stmt = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
                $stmt->bind_param("s", $token);
                $stmt->execute();

                $success_message = "Your password has been reset successfully. You can now log in with your new password.";
            }
        }
    } else {
        $error_message = "Invalid or expired reset token.";
    }
}
?>
<!-- HTML Form -->
<div class="screen">
    <div class="screen__content">
        <?php if (isset($error_message)) { echo "<p class='error-message'>" . htmlspecialchars($error_message) . "</p>"; } ?>
        <?php if (isset($success_message)) { echo "<p class='success-message'>" . htmlspecialchars($success_message) . "</p>"; } ?>

        <form class="reset-password" action="reset_password.php?token=<?php echo htmlspecialchars($token); ?>" method="POST">
            <div class="reset-password__field">
                <i class="reset-password__icon fas fa-lock"></i>
                <input type="password" class="reset-password__input" placeholder="New Password" name="password" required>
            </div>
            <button class="button reset-password__submit" type="submit">
                <span class="button__text">Reset Password</span>
                <i class="button__icon fas fa-chevron-right"></i>
            </button>
        </form>
    </div>
</div>
