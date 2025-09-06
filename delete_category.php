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

// Get category ID from the URL
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $category_id = $_GET['id'];
    $user_id = $_SESSION['user_id']; // Get logged-in user's ID

    // Check if the category exists and belongs to the logged-in user
    $check_query = "SELECT * FROM categories WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("ii", $category_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Category exists and belongs to the logged-in user, proceed with deletion
        $delete_query = "DELETE FROM categories WHERE id = ? AND user_id = ?";
        $delete_stmt = $conn->prepare($delete_query);
        $delete_stmt->bind_param("ii", $category_id, $user_id);
        if ($delete_stmt->execute()) {
            // Redirect back to categories list with a success message
            header("Location: categories.php?msg=Category deleted successfully");
        } else {
            // Error occurred while deleting
            echo "Error deleting category: " . $conn->error;
        }
    } else {
        echo "Category not found or you do not have permission to delete this category.";
    }
} else {
    // Invalid category ID
    echo "Invalid category ID.";
}

?>
