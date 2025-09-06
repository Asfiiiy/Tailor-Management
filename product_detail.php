<?php
// product_detail.php

// Enable error reporting for debugging (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'db_connection.php';

// Ensure the user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['store_id'])) {
    header("Location: login.php");
    exit();
}

$store_id = $_SESSION['store_id'];

// Check if 'id' parameter is set
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: inventory.php?error=invalid_product");
    exit();
}

$product_id = intval($_GET['id']);
if ($product_id <= 0) {
    header("Location: inventory.php?error=invalid_product");
    exit();
}

// Fetch product details ensuring it belongs to the user's store and is available for sale
$stmt = $conn->prepare("SELECT product_name, unit_price, total_units, unit_profit, image_url, created_at, updated_at 
                        FROM products 
                        WHERE product_id = ? AND store_id = ? AND on_sale = 1 AND total_units > 0");
if ($stmt) {
    $stmt->bind_param("is", $product_id, $store_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 0) {
        header("Location: inventory.php?error=product_not_found");
        exit();
    }
    $product = $result->fetch_assoc();
    $stmt->close();
} else {
    error_log("Prepare failed in product_detail.php: " . $conn->error);
    header("Location: inventory.php?error=database_error");
    exit();
}

// Fetch store information
$store_stmt = $conn->prepare("SELECT store_name FROM stores WHERE store_id = ?");
if ($store_stmt) {
    $store_stmt->bind_param("s", $store_id);
    $store_stmt->execute();
    $store_result = $store_stmt->get_result();
    if ($store_result->num_rows == 0) {
        header("Location: inventory.php?error=store_not_found");
        exit();
    }
    $store = $store_result->fetch_assoc();
    $store_name = htmlspecialchars($store['store_name']);
    $store_stmt->close();
} else {
    error_log("Prepare failed in product_detail.php: " . $conn->error);
    header("Location: inventory.php?error=database_error");
    exit();
}

$conn->close();

// Calculate selling price
$selling_price = $product['unit_price'] + $product['unit_profit'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tags -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['product_name']); ?> - <?php echo $store_name; ?> Sale</title>
    <!-- Bootstrap CSS (Using Bootstrap 5) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for Icons (Optional) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        /* Custom Styles */

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fb;
            margin: 0;
            padding: 0;
        }

        /* Header Styling */
        .header {
            background-color: #28a745;
            color: white;
            padding: 20px;
            text-align: center;
        }

        /* Product Detail Styling */
        .product-detail {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin: 30px auto;
            max-width: 800px;
        }

        .product-detail img {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
        }

        .product-info {
            margin-top: 20px;
        }

        .product-info h2 {
            color: #28a745;
            margin-bottom: 15px;
        }

        .product-info p {
            font-size: 1.1em;
            color: #555;
        }

        /* Responsive Adjustments */
        @media (max-width: 576px) {
            .product-detail {
                padding: 20px;
            }
        }

        /* Footer Styling */
        .footer {
            margin-top: 50px;
            text-align: center;
            color: #777;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1><?php echo $store_name; ?> - Sale</h1>
    </div>

    <!-- Product Detail -->
    <div class="container">
        <div class="product-detail">
            <div class="row">
                <div class="col-md-6">
                    <img src="product_images/<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                </div>
                <div class="col-md-6">
                    <div class="product-info">
                        <h2><?php echo htmlspecialchars($product['product_name']); ?></h2>
                        <p><strong>Stock:</strong> <?php echo htmlspecialchars($product['total_units']); ?></p>
                        <p><strong>Unit Price:</strong> $<?php echo number_format($product['unit_price'], 2); ?></p>
                        <p><strong>Unit Profit:</strong> $<?php echo number_format($product['unit_profit'], 2); ?></p>
                        <p><strong>Selling Price:</strong> $<?php echo number_format($selling_price, 2); ?></p>
                        <p><strong>Added On:</strong> <?php echo htmlspecialchars($product['created_at']); ?></p>
                        <p><strong>Last Updated:</strong> <?php echo htmlspecialchars($product['updated_at']); ?></p>
                        <!-- Add more details if necessary -->
                        <a href="sale.php" class="btn btn-secondary mt-3"><i class="fas fa-arrow-left"></i> Back to Sale</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p>&copy; <?php echo date("Y"); ?> <?php echo $store_name; ?>. All rights reserved.</p>
    </div>

    <!-- Bootstrap JS and Dependencies (Using Bootstrap 5) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Font Awesome JS for Icons -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</body>
</html>
