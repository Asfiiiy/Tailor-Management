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

// Check if the ID is passed in the URL
if (isset($_GET['id'])) {
    $pant_id = $_GET['id'];
    $store_id = $_SESSION['store_id'];

    // Prepare the SQL query to delete the pant measurement from the database
    $delete_query = "DELETE FROM pant_measurements WHERE id = '$pant_id' AND store_id = '$store_id'";

    // Execute the query
    if (mysqli_query($conn, $delete_query)) {
        // Redirect to the pant list page with a success message
        echo "<script>alert('Pant measurement deleted successfully.'); window.location.href = 'pant_list.php';</script>";
    } else {
        // Show error message if the query fails
        echo "<script>alert('Error deleting pant measurement: " . mysqli_error($conn) . "'); window.location.href = 'pant_list.php';</script>";
    }
} else {
    // If the ID is not set, show an error message and redirect to the pant list
    echo "<script>alert('Invalid request.'); window.location.href = 'pant_list.php';</script>";
}
?>
