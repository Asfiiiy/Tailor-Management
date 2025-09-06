<?php 
// sale.php

// Enable error reporting for debugging (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start the session
session_start();

// Include the database connection file
include 'db_connection.php';

// Check if the user is logged in by verifying session variables
if (!isset($_SESSION['user_id']) || !isset($_SESSION['store_id'])) {
    // User is not logged in; redirect to login page
    header("Location: login.php");
    exit();
}

// Retrieve store_id from the session
$store_id = $_SESSION['store_id'];

// Validate 'store_id' format to prevent invalid input
if (!preg_match('/^[a-zA-Z0-9_-]+$/', $store_id)) {
    die("Invalid store ID format.");
}

// Fetch store details from the 'stores' table using prepared statements
$store_query = "SELECT store_name FROM stores WHERE store_id = ?";
$store_stmt = $conn->prepare($store_query);

if ($store_stmt) {
    $store_stmt->bind_param("s", $store_id);
    $store_stmt->execute();
    $store_result = $store_stmt->get_result();

    if ($store_result->num_rows == 0) {
        die("Invalid store ID.");
    }

    $store = $store_result->fetch_assoc();
    $store_name = htmlspecialchars($store['store_name'], ENT_QUOTES, 'UTF-8');
    $store_stmt->close();
} else {
    die("Database error: " . htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8'));
}

// Get selected category from GET parameters, if any
$selected_category = isset($_GET['category']) ? trim($_GET['category']) : '';

// Fetch products based on store_id and selected category using prepared statements
$product_query = "SELECT product_id, product_name, unit_price, total_units, unit_profit, image_url 
                  FROM products 
                  WHERE store_id = ? AND on_sale = 1 AND total_units > 0";

if ($selected_category) {
    $product_query .= " AND category = ?";
    $product_stmt = $conn->prepare($product_query);
    if ($product_stmt) {
        $product_stmt->bind_param("ss", $store_id, $selected_category);
    }
} else {
    $product_stmt = $conn->prepare($product_query);
    if ($product_stmt) {
        $product_stmt->bind_param("s", $store_id);
    }
}

if ($product_stmt) {
    $product_stmt->execute();
    $product_result = $product_stmt->get_result();
    $product_stmt->close();
} else {
    die("Database error: " . htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8'));
}

// Fetch distinct categories for the dropdown using prepared statements
$category_query = "SELECT DISTINCT category FROM products WHERE store_id = ? AND on_sale = 1 AND total_units > 0";
$category_stmt = $conn->prepare($category_query);

if ($category_stmt) {
    $category_stmt->bind_param("s", $store_id);
    $category_stmt->execute();
    $category_result = $category_stmt->get_result();
    $category_stmt->close();
} else {
    die("Database error: " . htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8'));
}

// Close the database connection
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tags -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $store_name; ?> - Sale</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <!-- Font Awesome for Icons (Optional) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <!-- Custom CSS -->
    <style>
        /* ===== Google Font Import - Poppins ===== */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: #f5f7fb;
        }

        /* ===== Navbar Styling ===== */
        .navbar {
            background-color: #20c997; /* Teal Color */
        }

        .navbar-brand {
            font-weight: 600;
            color: #fff !important;
        }

        .navbar-nav .nav-link {
            color: #fff !important;
            font-weight: 500;
        }

        .navbar-nav .nav-link.active {
            background-color: #138496;
            border-radius: 5px;
        }

        /* ===== Carousel Styling ===== */
        .carousel-item img {
            height: 500px;
            object-fit: cover;
        }

        /* ===== Product Card Styling ===== */
        .product-card {
            transition: transform 0.2s;
        }

        .product-card:hover {
            transform: scale(1.05);
        }

        .product-card img {
            height: 200px;
            object-fit: cover;
            border-top-left-radius: 5px;
            border-top-right-radius: 5px;
        }

        .product-card .card-body {
            padding: 15px;
        }

        .product-card .card-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }

        .product-card .card-text {
            font-size: 14px;
            color: #555;
        }

        /* ===== Footer Styling ===== */
        .footer-basic {
            padding: 40px 0;
            background-color: #ffffff;
            color: #6c757d;
        }

        .footer-basic ul {
            padding: 0;
            list-style: none;
            text-align: center;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 0;
        }

        .footer-basic li {
            display: inline;
            margin: 0 10px;
        }

        .footer-basic ul a {
            color: inherit;
            text-decoration: none;
            opacity: 0.7;
            transition: opacity 0.2s;
        }

        .footer-basic ul a:hover {
            opacity: 1;
        }

        .footer-basic .social {
            text-align: center;
            padding-bottom: 25px;
        }

        .footer-basic .social > a {
            font-size: 24px;
            width: 40px;
            height: 40px;
            line-height: 40px;
            display: inline-block;
            text-align: center;
            border-radius: 50%;
            border: 1px solid #ccc;
            margin: 0 8px;
            color: inherit;
            opacity: 0.7;
            transition: opacity 0.2s;
        }

        .footer-basic .social > a:hover {
            opacity: 1;
        }

        .footer-basic .copyright {
            margin-top: 15px;
            text-align: center;
            font-size: 14px;
            color: #6c757d;
            margin-bottom: 0;
        }

        /* ===== Responsive Adjustments ===== */
        @media (max-width: 768px) {
            .carousel-item img {
                height: 300px;
            }
        }

        @media (max-width: 576px) {
            .carousel-item img {
                height: 200px;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <a class="navbar-brand" href="#"><?php echo $store_name; ?></a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarCategories" 
                aria-controls="navbarCategories" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarCategories">
            <ul class="navbar-nav mr-auto">
                <li class="nav-item <?php echo (!$selected_category) ? 'active' : ''; ?>">
                    <a class="nav-link" href="sale.php">Home <?php echo (!$selected_category) ? '<span class="sr-only">(current)</span>' : ''; ?></a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php echo ($selected_category) ? 'active' : ''; ?>" href="#" id="navbarDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        Category <?php echo ($selected_category) ? '<span class="sr-only">(current)</span>' : ''; ?>
                    </a>
                    <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                        <a class="dropdown-item <?php echo (!$selected_category) ? 'active' : ''; ?>" href="sale.php">All Categories</a>
                        <div class="dropdown-divider"></div>
                        <?php
                        // Fetch categories from the database
                        $categories = [];
                        while ($cat = $category_result->fetch_assoc()) {
                            $categories[] = $cat['category'];
                        }

                        foreach ($categories as $category) {
                            // Highlight the selected category
                            $active_class = (strtolower($category) == strtolower($selected_category)) ? 'active' : '';
                            echo '<a class="dropdown-item ' . $active_class . '" href="sale.php?category=' . urlencode(strtolower($category)) . '">' . htmlspecialchars($category, ENT_QUOTES, 'UTF-8') . '</a>';
                        }
                        ?>
                    </div>
                </li>
            </ul>
        </div>
    </nav>


   <!-- Products Grid -->
<div class="container">
    <div class="row">
        <?php if ($product_result->num_rows > 0): ?>
            <?php while ($row = $product_result->fetch_assoc()): ?>
                <?php
                    // Calculate the selling price with unit profit
                    $selling_price = $row['unit_price'] + $row['unit_profit'];
                    // Sanitize product data
                    $product_id = htmlspecialchars($row['product_id'], ENT_QUOTES, 'UTF-8');
                    $product_name = htmlspecialchars($row['product_name'], ENT_QUOTES, 'UTF-8');
                    $unit_price = number_format($row['unit_price'], 2);
                    $total_units = htmlspecialchars($row['total_units'], ENT_QUOTES, 'UTF-8');
                    $selling_price_formatted = number_format($selling_price, 2);
                    $image_url = htmlspecialchars($row['image_url'], ENT_QUOTES, 'UTF-8');
                    // Fallback to placeholder if image is missing
                    $image_path = file_exists("product_images/$image_url") && !empty($image_url) 
                        ? "product_images/$image_url" 
                        : "product_images/default_placeholder.jpg";
                ?>
                <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                    <div class="card product-card h-100 shadow-sm">
                        <a href="product_detail.php?id=<?php echo urlencode($row['product_id']); ?>">
                            <img src="<?php echo $image_path; ?>" class="card-img-top" alt="<?php echo $product_name; ?>" loading="lazy">
                        </a>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php echo $product_name; ?></h5>
                            <p class="card-text"><strong>Stock:</strong> <?php echo $total_units; ?></p>
                            <p class="card-text"><strong>Selling Price:</strong> $<?php echo $selling_price_formatted; ?></p>
                            <div class="mt-auto">
                                <a href="product_detail.php?id=<?php echo urlencode($row['product_id']); ?>" class="btn btn-primary btn-sm"><i class="fas fa-info-circle"></i> Details</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <p class="text-center">No products available for sale in this category at the moment.</p>
            </div>
        <?php endif; ?>
    </div>
</div>