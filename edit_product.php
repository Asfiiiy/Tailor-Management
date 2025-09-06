<?php
// edit_product.php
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

// Check if product ID is provided via GET
if (!isset($_GET['id']) || empty(trim($_GET['id']))) {
    header("Location: product.php?error=invalid_id");
    exit();
}

$product_id = trim($_GET['id']);

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch existing product details
$stmt = $conn->prepare("SELECT product_name, unit_price, total_units, total_price FROM products WHERE product_id = ? AND store_id = ?");
if ($stmt) {
    $stmt->bind_param("ss", $product_id, $store_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows !== 1) {
        header("Location: product.php?error=product_not_found");
        exit();
    }
    $product = $result->fetch_assoc();
    $stmt->close();
} else {
    error_log("Database error in edit_product.php: " . $conn->error);
    header("Location: product.php?error=database_error");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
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
        } else {
            // Calculate total price on server-side
            $unit_price = floatval($unit_price);
            $total_units = intval($total_units);
            $total_price = $unit_price * $total_units;

            // Prepare update statement
            $update_stmt = $conn->prepare("UPDATE products SET product_name = ?, unit_price = ?, total_units = ?, total_price = ?, updated_at = NOW() WHERE product_id = ? AND store_id = ?");
            if ($update_stmt) {
                $update_stmt->bind_param("siddss", $product_name, $unit_price, $total_units, $total_price, $product_id, $store_id);
                if ($update_stmt->execute()) {
                    $success_message = "Product updated successfully.";
                    // Update local variables to reflect changes
                    $product['product_name'] = $product_name;
                    $product['unit_price'] = $unit_price;
                    $product['total_units'] = $total_units;
                    $product['total_price'] = $total_price;
                } else {
                    error_log("Error updating product in edit_product.php: " . $update_stmt->error);
                    $error_message = "An error occurred while updating the product.";
                }
                $update_stmt->close();
            } else {
                error_log("Database error in edit_product.php: " . $conn->error);
                $error_message = "An error occurred while updating the product.";
            }
        }
    }

    // Regenerate CSRF token after form submission
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tags -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product</title>
    <!-- Bootstrap CSS (Using Bootstrap 5) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for Icons (Optional) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        /* Custom Styles */
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f7fb;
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
            color: #6a11cb;
            text-align: center;
            margin-bottom: 30px;
        }

        .btn-primary {
            background-color: #6a11cb;
            border: none;
        }

        .btn-primary:hover {
            background-color: #2575fc;
        }

        .form-group label {
            font-weight: bold;
            color: #6a11cb;
        }

        @media (max-width: 768px) {
            .container {
                margin: 20px;
            }

            h1 {
                font-size: 1.5em;
            }
        }

        /* Additional styles for error and success messages */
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
    </style>
    <script>
        function calculateTotalPrice() {
            const unitPrice = parseFloat(document.getElementById('unit_price').value) || 0;
            const totalUnits = parseInt(document.getElementById('total_units').value) || 0;
            const totalPrice = unitPrice * totalUnits;
            document.getElementById('total_price').value = totalPrice.toFixed(2);
        }
    </script>
</head>
<body>
    <div class="container">
        <h1>Edit Product</h1>
        <?php
        if (!empty($error_message)) {
            echo "<div class='alert alert-danger error-message'>" . htmlspecialchars($error_message) . "</div>";
        }
        if (!empty($success_message)) {
            echo "<div class='alert alert-success success-message'>" . htmlspecialchars($success_message) . "</div>";
        }
        ?>
        <form action="edit_product.php?id=<?php echo urlencode($product_id); ?>" method="POST">
            <!-- CSRF Token -->
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <div class="mb-3">
                <label for="product_name" class="form-label">Product Name:</label>
                <input type="text" class="form-control" id="product_name" name="product_name" value="<?php echo htmlspecialchars($product['product_name']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="unit_price" class="form-label">Unit Price ($):</label>
                <input type="number" class="form-control" id="unit_price" name="unit_price" step="0.01" min="0" value="<?php echo htmlspecialchars($product['unit_price']); ?>" oninput="calculateTotalPrice()" required>
            </div>

            <div class="mb-3">
                <label for="total_units" class="form-label">Total Units:</label>
                <input type="number" class="form-control" id="total_units" name="total_units" min="0" value="<?php echo htmlspecialchars($product['total_units']); ?>" oninput="calculateTotalPrice()" required>
            </div>

            <div class="mb-3">
                <label for="total_price" class="form-label">Total Price ($):</label>
                <input type="text" class="form-control" id="total_price" name="total_price" value="<?php echo htmlspecialchars(number_format($product['total_price'], 2)); ?>" readonly>
            </div>

            <button type="submit" class="btn btn-primary w-100">Update Product <i class="fas fa-check"></i></button>
            <a href="product.php" class="btn btn-secondary w-100 mt-2">Back to Manage Products</a>
        </form>
    </div>

    <!-- Bootstrap JS and Dependencies (Using Bootstrap 5) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Font Awesome for Icons (Optional) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/js/all.min.js"></script>
</body>
</html>
