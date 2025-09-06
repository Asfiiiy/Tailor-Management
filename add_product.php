<?php
// add_product.php

// Enable error reporting for debugging (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'db_connection.php';

// Initialize variables for error and success messages
$error_message = '';
$success_message = '';

// Check if the user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['store_id'])) {
    header("Location: login.php");
    exit();
}

$store_id = $_SESSION['store_id'];

// Function to generate a UUID (Version 4)
function generate_uuid_v4() {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

// Generate CSRF token if not set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = "Invalid CSRF token.";
    } else {
        // Retrieve and sanitize input
        $product_name = trim($_POST['product_name']);
        $unit_price = trim($_POST['unit_price']);
        $total_units = trim($_POST['total_units']);

        // Validate input
        if (empty($product_name)) {
            $error_message = "Please enter the product name.";
        } elseif (!filter_var($unit_price, FILTER_VALIDATE_FLOAT) || floatval($unit_price) < 0) {
            $error_message = "Please enter a valid non-negative number for unit price.";
        } elseif (!filter_var($total_units, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]])) {
            $error_message = "Please enter a valid non-negative integer for total units.";
        } elseif (!isset($_FILES['product_image']) || $_FILES['product_image']['error'] != UPLOAD_ERR_OK) {
            $error_message = "Please upload a valid product image.";
        } else {
            // Handle Image Upload
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            $max_size = 2 * 1024 * 1024; // 2MB

            $file_tmp_path = $_FILES['product_image']['tmp_name'];
            $file_name = basename($_FILES['product_image']['name']);
            $file_size = $_FILES['product_image']['size'];
            $file_type = mime_content_type($file_tmp_path);
            $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            // Validate file type and size
            if (!in_array($file_type, $allowed_types) || !in_array($file_extension, $allowed_extensions)) {
                $error_message = "Only JPG, PNG, and GIF files are allowed.";
            } elseif ($file_size > $max_size) {
                $error_message = "Image size should not exceed 2MB.";
            } else {
                // Define the upload directory
                $upload_dir = 'product_images/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                // Generate a unique file name to prevent overwriting
                $new_file_name = generate_uuid_v4() . '.' . $file_extension;
                $dest_path = $upload_dir . $new_file_name;

                // Move the uploaded file to the destination directory
                if (move_uploaded_file($file_tmp_path, $dest_path)) {
                    // Calculate total price on server-side
                    $unit_price = floatval($unit_price);
                    $total_units = intval($total_units);
                    $total_price = $unit_price * $total_units;

                    // Generate a unique product ID (UUID)
                    $product_id = generate_uuid_v4();

                    // Prepare SQL statement to insert product
                    $stmt = $conn->prepare("INSERT INTO products (product_id, store_id, product_name, unit_price, total_units, total_price, image_url, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
                    if ($stmt) {
                        $stmt->bind_param("sssdids", $product_id, $store_id, $product_name, $unit_price, $total_units, $total_price, $new_file_name);
                        if ($stmt->execute()) {
                            // Commit transaction
                            $conn->commit();

                            // Reset CSRF token
                            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                            // Redirect to product page with success message
                            header("Location: product.php?add=success");
                            exit();
                        } else {
                            $error_message = "Error adding product: " . htmlspecialchars($stmt->error, ENT_QUOTES, 'UTF-8');
                            // Delete the uploaded image if DB insertion fails
                            unlink($dest_path);
                        }
                        $stmt->close();
                    } else {
                        $error_message = "Database error: " . htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8');
                        // Delete the uploaded image if DB preparation fails
                        unlink($dest_path);
                    }
                } else {
                    $error_message = "Failed to move uploaded image.";
                }
            }
        }

        // Generate a new CSRF token for the next form
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tags -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product</title>
    <!-- Bootstrap CSS (Using Bootstrap 5) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for Icons (Optional) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        /* Custom Styles */
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f7fb;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            margin: 50px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        h1 {
            font-size: 2em;
            font-weight: bold;
            color: #28a745;
            text-align: center;
            margin-bottom: 30px;
        }

        .btn-primary {
            background-color: #28a745;
            border: none;
        }

        .btn-primary:hover {
            background-color: #218838;
        }

        .form-group label {
            font-weight: bold;
            color: #333;
        }

        .error-message {
            color: red;
            text-align: center;
            margin-bottom: 15px;
        }

        .success-message {
            color: green;
            text-align: center;
            margin-bottom: 15px;
        }

        /* Responsive Image Preview */
        #image-preview {
            margin-top: 15px;
            max-width: 100%;
            height: auto;
            display: none;
            position: relative;
        }

        #cancel-image {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255, 255, 255, 0.7);
            border: none;
            border-radius: 50%;
            padding: 5px;
            cursor: pointer;
            display: none;
        }
    </style>
    <script>
        function calculateTotalPrice() {
            const unitPrice = parseFloat(document.getElementById('unit_price').value) || 0;
            const totalUnits = parseInt(document.getElementById('total_units').value) || 0;
            const totalPrice = unitPrice * totalUnits;
            document.getElementById('total_price').value = totalPrice.toFixed(2);
        }

        // Image Preview Function
        function previewImage(event) {
            const file = event.target.files[0];
            const preview = document.getElementById('image-preview');
            const cancelBtn = document.getElementById('cancel-image');
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    cancelBtn.style.display = 'block';
                }
                reader.readAsDataURL(file);
            } else {
                preview.src = '';
                preview.style.display = 'none';
                cancelBtn.style.display = 'none';
            }
        }

        // Cancel Image Selection
        function cancelImage() {
            const fileInput = document.getElementById('product_image');
            const preview = document.getElementById('image-preview');
            const cancelBtn = document.getElementById('cancel-image');
            fileInput.value = '';
            preview.src = '';
            preview.style.display = 'none';
            cancelBtn.style.display = 'none';
        }
    </script>
</head>
<body>
    <div class="container">
        <h1>Add Product</h1>
        <?php
        if (!empty($error_message)) {
            echo "<div class='alert alert-danger error-message'>" . htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') . "</div>";
        }
        if (!empty($success_message)) {
            echo "<div class='alert alert-success success-message'>" . htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8') . "</div>";
        }
        ?>
        <form action="add_product.php" method="POST" enctype="multipart/form-data">
            <!-- CSRF Token -->
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

            <div class="mb-3">
                <label for="product_name" class="form-label">Product Name:</label>
                <input type="text" class="form-control" id="product_name" name="product_name" required value="<?php echo isset($_POST['product_name']) ? htmlspecialchars($_POST['product_name'], ENT_QUOTES, 'UTF-8') : ''; ?>">
            </div>

            <div class="mb-3">
                <label for="unit_price" class="form-label">Unit Price ($):</label>
                <input type="number" class="form-control" id="unit_price" name="unit_price" step="0.01" min="0" required oninput="calculateTotalPrice()" value="<?php echo isset($_POST['unit_price']) ? htmlspecialchars($_POST['unit_price'], ENT_QUOTES, 'UTF-8') : ''; ?>">
            </div>

            <div class="mb-3">
                <label for="total_units" class="form-label">Total Units:</label>
                <input type="number" class="form-control" id="total_units" name="total_units" min="0" required oninput="calculateTotalPrice()" value="<?php echo isset($_POST['total_units']) ? htmlspecialchars($_POST['total_units'], ENT_QUOTES, 'UTF-8') : ''; ?>">
            </div>

            <div class="mb-3">
                <label for="total_price" class="form-label">Total Price ($):</label>
                <input type="text" class="form-control" id="total_price" name="total_price" readonly>
            </div>

            <div class="mb-3 position-relative">
                <label for="product_image" class="form-label">Product Image:</label>
                <input type="file" class="form-control" id="product_image" name="product_image" accept="image/*" required onchange="previewImage(event)">
                <img id="image-preview" src="#" alt="Image Preview">
                <button type="button" id="cancel-image" class="btn btn-sm btn-danger" onclick="cancelImage()"><i class="fas fa-times"></i></button>
            </div>

            <button type="submit" class="btn btn-primary w-100">Add Product <i class="fas fa-plus"></i></button>
            <a href="product.php" class="btn btn-secondary w-100 mt-2">Back to Products</a>
        </form>
    </div>

    <!-- Bootstrap JS and Dependencies (Using Bootstrap 5) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Font Awesome for Icons (Optional) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/js/all.min.js" integrity="sha512-Fo3rlrZj/k7ujTTXRN5qpY1Rq7V1RvQiUKVrH9tO2p49J5pe2PFk+P6zF0kh8s05E5Qa5e3CQ6gxV3jE/E+/BA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
</body>
</html>
