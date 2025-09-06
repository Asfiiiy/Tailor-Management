<?php
// Start session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include the database connection
include 'db_connection.php';

// Get staff ID from the URL
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $staff_id = $_GET['id'];
    $user_id = $_SESSION['user_id']; // Get logged-in user's ID
    $store_id = $_SESSION['store_id']; // Get store_id from the session

    // Prepare the delete query
    $query = "DELETE FROM staff WHERE id = ? AND store_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $staff_id, $store_id);

    // Execute the query
    if ($stmt->execute()) {
        // Redirect to list_staff.php with a success message
        header("Location: list_staff.php?msg=Staff member deleted successfully");
        exit();  // Ensure the script stops after the redirect
    } else {
        // Error occurred while deleting
        echo "Error deleting staff: " . $conn->error;
    }
} else {
    echo "Invalid staff ID.";
    exit();
}
