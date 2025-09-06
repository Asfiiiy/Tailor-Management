<?php
// delete_product.php

// Start session and include database connection
session_start();
include 'db_connection.php';

// Initialize variables
$error_message = '';

// Check if the user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['store_id'])) {
    header("Location: login.php");
    exit();
}

$store_id = $_SESSION['store_id'];

// Handle POST request for deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = "Invalid CSRF token.";
    } else {
        // Retrieve and sanitize product_id
        $product_id = isset($_POST['product_id']) ? trim($_POST['product_id']) : '';

        // Validate product_id (assuming UUID as string)
        if (empty($product_id)) {
            $error_message = "Invalid product ID.";
        } else {
            // Prepare DELETE statement
            $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ? AND store_id = ?");
            if ($stmt) {
                $stmt->bind_param("ss", $product_id, $store_id);
                if ($stmt->execute()) {
                    if ($stmt->affected_rows > 0) {
                        // Optionally, delete the associated image file
                        // Fetch the image URL before deletion
                        $fetch_stmt = $conn->prepare("SELECT image_url FROM products WHERE product_id = ?");
                        if ($fetch_stmt) {
                            $fetch_stmt->bind_param("s", $product_id);
                            $fetch_stmt->execute();
                            $fetch_result = $fetch_stmt->get_result();
                            if ($fetch_result->num_rows === 1) {
                                $product = $fetch_result->fetch_assoc();
                                $image_path = 'product_images/' . $product['image_url'];
                                if (file_exists($image_path)) {
                                    unlink($image_path); // Delete the image file
                                }
                            }
                            $fetch_stmt->close();
                        }

                        // Redirect to product page with success message
                        header("Location: product.php?delete=success");
                        exit();
                    } else {
                        // No rows affected, product not found or not authorized
                        $error_message = "Product not found or you do not have permission to delete it.";
                    }
                } else {
                    // Log the error and set a generic error message
                    error_log("Error executing DELETE statement in delete_product.php: " . $stmt->error);
                    $error_message = "An error occurred while attempting to delete the product.";
                }
                $stmt->close();
            } else {
                // Log the error and set a generic error message
                error_log("Error preparing DELETE statement in delete_product.php: " . $conn->error);
                $error_message = "An error occurred while attempting to delete the product.";
            }
        }
    }
} else {
    // If not a POST request, redirect to product page
    header("Location: product.php");
    exit();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tags -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Product</title>
    <!-- Bootstrap CSS (Using Bootstrap 5) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for Icons (Optional) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        /* Custom Styles */
        body {
            font-family: Arial, sans-serif;
            background: #f5f7fb;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .container {
            max-width: 600px;
            width: 100%;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            text-align: center;
        }

        h1 {
            font-size: 2em;
            font-weight: bold;
            color: #dc3545;
            margin-bottom: 20px;
        }

        .btn-primary {
            background-color: #28a745;
            border: none;
        }

        .btn-primary:hover {
            background-color: #218838;
        }

        .btn-danger {
            background-color: #dc3545;
            border: none;
        }

        .btn-danger:hover {
            background-color: #c82333;
        }

        .error-message {
            color: red;
            margin-bottom: 15px;
        }

        .success-message {
            color: green;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Delete Product</h1>
        <?php
        if (!empty($error_message)) {
            echo "<div class='alert alert-danger error-message'>" . htmlspecialchars($error_message) . "</div>";
            echo "<a href='product.php' class='btn btn-primary'>Back to Products</a>";
        } else {
            // This block should not be reached as successful deletions redirect
            echo "<div class='alert alert-success success-message'>Product deleted successfully.</div>";
            echo "<a href='product.php' class='btn btn-primary'>Back to Products</a>";
        }
        ?>
    </div>

    <!-- Bootstrap JS and Dependencies (Using Bootstrap 5) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Font Awesome for Icons (Optional) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/js/all.min.js"></script>
</body>
</html>
