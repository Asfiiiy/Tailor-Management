<?php
include 'db_connection.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Retrieve and sanitize email
    $email = trim($_POST['email']);

    // Check if the email exists in the database
    $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Generate a unique token and expiration time (1 hour)
        $token = bin2hex(random_bytes(50));
        $expires = time() + 3600; // 1 hour expiry
        
        // Store token and expiration in the password_resets table
        $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $email, $token, $expires);
        $stmt->execute();
        
        // Send the reset link to the user's email
        $resetLink = "http://yourwebsite.com/reset_password.php?token=$token";
        $subject = "Password Reset Request";
        $message = "Click the link below to reset your password:\n\n$resetLink";
        $headers = "From: no-reply@yourwebsite.com";

        if (mail($email, $subject, $message, $headers)) {
            $success_message = "A password reset link has been sent to your email address.";
        } else {
            $error_message = "There was an error sending the email. Please try again.";
        }
    } else {
        $error_message = "No account found with that email.";
    }
}
?>
<!-- HTML Form -->
<div class="screen">
    <div class="screen__content">
        <?php if (isset($error_message)) { echo "<p class='error-message'>" . htmlspecialchars($error_message) . "</p>"; } ?>
        <?php if (isset($success_message)) { echo "<p class='success-message'>" . htmlspecialchars($success_message) . "</p>"; } ?>

        <form class="forgot-password" action="forgot_password.php" method="POST">
            <div class="forgot-password__field">
                <i class="forgot-password__icon fas fa-envelope"></i>
                <input type="email" class="forgot-password__input" placeholder="Email" name="email" required>
            </div>
            <button class="button forgot-password__submit" type="submit">
                <span class="button__text">Reset Password</span>
                <i class="button__icon fas fa-chevron-right"></i>
            </button>
        </form>
    </div>
</div>
