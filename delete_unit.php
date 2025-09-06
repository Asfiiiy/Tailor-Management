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

// Get unit ID from the URL
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $unit_id = $_GET['id'];
    $user_id = $_SESSION['user_id']; // Get logged-in user's ID
    $store_id = $_SESSION['store_id']; // Get store_id from the session

    // Prepare the delete query
    $query = "DELETE FROM unit_prices WHERE id = ? AND store_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $unit_id, $store_id);

    // Execute the query
    if ($stmt->execute()) {
        // Redirect to unit_price_list.php after successful deletion with a success message
        header("Location: unit_price_list.php?msg=Unit deleted successfully");
        exit();  // Ensure the script stops after the redirect
    } else {
        // Error occurred while deleting
        echo "Error deleting unit: " . $conn->error;
    }
} else {
    echo "Invalid unit ID.";
    exit();
}
