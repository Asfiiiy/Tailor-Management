<?php
// Start the session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if the store_id is set in the session
if (!isset($_SESSION['store_id'])) {
    echo "<script>alert('Store ID is missing from the session. Please log in again.'); window.location.href = 'login.php';</script>";
    exit();
}

// Include the database connection
include 'db_connection.php';

// Check if the 'id' parameter is present in the URL
if (isset($_GET['id'])) {
    $customer_id = mysqli_real_escape_string($conn, $_GET['id']);
    $store_id = $_SESSION['store_id'];

    // Delete query
    $deleteQuery = "DELETE FROM customers WHERE id = '$customer_id' AND store_id = '$store_id'";

    // Execute the delete query
    if (mysqli_query($conn, $deleteQuery)) {
        // Redirect to the customer list page after successful deletion
        header("Location: list_customer.php");
        exit();
    } else {
        echo "<div class='alert alert-danger'>Error deleting customer: " . mysqli_error($conn) . "</div>";
    }
} else {
    echo "<div class='alert alert-danger'>Customer ID is missing. Unable to delete.</div>";
}
?>
