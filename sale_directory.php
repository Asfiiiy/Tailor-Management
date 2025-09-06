<?php
// sale_directory.php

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

// Fetch all stores with proper error handling
$query = "SELECT store_id, store_name, store_image FROM stores";
$result = $conn->query($query);

if (!$result) {
    // Log the error and display a user-friendly message
    error_log("Database query failed in sale_directory.php: " . $conn->error);
    $error_message = "An error occurred while fetching the stores. Please try again later.";
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stores on Sale</title>
    <!-- Bootstrap CSS -->
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for Icons (Optional) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <style>
        body { 
            font-family: 'Poppins', sans-serif; 
            background-color: #f5f7fb; 
            padding: 20px; 
        }
        .store-card { 
            margin-bottom: 20px; 
            transition: transform 0.2s;
        }
        .store-card:hover { 
            transform: scale(1.05); 
        }
        .store-card img { 
            height: 200px; 
            object-fit: cover; 
            border-radius: 10px; 
        }
        .store-card .card-body { 
            text-align: center; 
        }
        .header {
            margin-bottom: 30px;
            text-align: center;
        }
        .header h1 {
            color: #28a745;
        }
        .error-message {
            color: red;
            text-align: center;
            margin-bottom: 20px;
        }
        .no-stores {
            text-align: center;
            font-size: 1.2em;
            color: #555;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1>Available Stores on Sale</h1>
    </div>

    <!-- Display Error Message if Exists -->
    <?php if (isset($error_message)): ?>
        <div class="error-message">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>

    <div class="container">
        <div class="row">
            <?php if (isset($result) && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="col-lg-4 col-md-6 col-sm-12">
                        <div class="card store-card shadow-sm">
                            <!-- Display store-specific image if available, else default -->
                            <img src="<?php echo !empty($row['store_image']) ? 'store_images/' . htmlspecialchars($row['store_image']) : 'store_images/default_store.png'; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($row['store_name']); ?>" loading="lazy">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($row['store_name']); ?></h5>
                                <a href="sale.php?store_id=<?php echo urlencode($row['store_id']); ?>" class="btn btn-primary">
                                    <i class="fas fa-shopping-cart"></i> View Sale
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php elseif (!isset($error_message)): ?>
                <div class="col-12">
                    <p class="no-stores">No stores available at the moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap JS and Dependencies -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js" 
            integrity="sha384-DfXd6PEytba7f8qCayPAkLj3Nq1QZzyhsYXtmFH25Q9sIHY8GxrBr7IpGpK5iO9r" 
            crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js" 
            integrity="sha384-9/reFTGAW83EW2RDu7Xc7gRFHqIW9PPZnF/fnJ3PVlY1AzVb1tbw7XyqPUuVZclQ" 
            crossorigin="anonymous"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js" 
            integrity="sha384-B4gt1jrGC7Jh4AgxUgi+6TXNix6bZdYkzRSF8ITATqv8VvMZfGF28c+WnS1MK09A" 
            crossorigin="anonymous"></script>
    <!-- Font Awesome JS for Icons -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</body>
</html>
