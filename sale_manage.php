<?php
// sale_manage.php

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

// Fetch user details with proper error handling
$stmt = $conn->prepare("SELECT username, store_name FROM users WHERE id = ?");
if (!$stmt) {
    error_log("Prepare failed in sale_manage.php: " . $conn->error);
    die("An unexpected error occurred. Please try again later.");
}
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p style='color: red;'>User not found. Please contact support.</p>";
    exit();
}

$user = $result->fetch_assoc();
$username = htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8');
$store_name = htmlspecialchars($user['store_name'], ENT_QUOTES, 'UTF-8');
$stmt->close();

// Determine the active page for sidebar highlighting
$activePage = 'sale_manage';

// Initialize variables for messages
$success_messages = [];
$error_messages = [];

// Handle Form Submission with CSRF Protection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_messages[] = "Invalid CSRF token. Please try again.";
    } else {
        // Check if products are submitted
        if (isset($_POST['products']) && is_array($_POST['products'])) {
            foreach ($_POST['products'] as $product_id => $values) {
                // Sanitize and validate inputs
                $unit_profit = isset($values['unit_profit']) ? floatval($values['unit_profit']) : 0.00;
                $on_sale = isset($values['on_sale']) ? 1 : 0;

                // Validate unit_profit (ensure it's non-negative)
                if ($unit_profit < 0) {
                    $error_messages[] = "Unit profit for Product ID {$product_id} cannot be negative.";
                    continue;
                }

                // Update the product in the database using prepared statements
                $update_stmt = $conn->prepare("UPDATE products SET unit_profit = ?, on_sale = ? WHERE product_id = ? AND store_id = ?");
                if ($update_stmt) {
                    $update_stmt->bind_param("diss", $unit_profit, $on_sale, $product_id, $store_id);
                    if ($update_stmt->execute()) {
                        $success_messages[] = "Sale settings updated for Product ID {$product_id}.";
                    } else {
                        $error_messages[] = "Error updating Product ID {$product_id}: " . htmlspecialchars($update_stmt->error, ENT_QUOTES, 'UTF-8');
                    }
                    $update_stmt->close();
                } else {
                    $error_messages[] = "Database error: " . htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8');
                }
            }

            // Provide a summary of the operation
            if (!empty($success_messages)) {
                // Optionally, you can aggregate these messages
                $success_message = implode("<br>", $success_messages);
            }

            if (!empty($error_messages)) {
                // Optionally, you can aggregate these messages
                $error_message = implode("<br>", $error_messages);
            }
        } else {
            $error_message = "No products selected for update.";
        }
    }
}

// Generate a new CSRF token
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Fetch all products for the current store with proper error handling
$stmt = $conn->prepare("SELECT product_id, product_name, unit_price, total_units, unit_profit, on_sale, image_url FROM products WHERE store_id = ?");
if ($stmt) {
    $stmt->bind_param("s", $store_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    error_log("Prepare failed in sale_manage.php: " . $conn->error);
    die("An unexpected error occurred. Please try again later.");
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tags -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Sales - Inventory Management</title>
    <!-- Bootstrap CSS -->
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Iconscout CSS -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <!-- Font Awesome for Icons (optional) -->
    <link rel="stylesheet" href="https://kit.fontawesome.com/a076d05399.css" crossorigin="anonymous">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css">
    <style>
        /* Additional styles specific to sale_manage.php can go here */
        .container {
            margin-top: 80px; /* Adjust based on navbar height */
        }

        /* Responsive table adjustments */
        @media (max-width: 576px) {
            .table-responsive-sm {
                overflow-x: auto;
            }
        }
        /* ===== Google Font Import - Poppins ===== */
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600&display=swap');

*{
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

:root{
    /* ===== Colors ===== */
    --primary-color: #20c997; /* Teal Color */
    --panel-color: #FFF;
    --text-color: #000;
    --black-light-color: #707070;
    --border-color: #e6e5e5;
    --toggle-color: #DDD;
    --box2-color: #FFE6AC;
    --box3-color: #E7D1FC;
    --title-icon-color: #fff;
    
    /* ====== Transition ====== */
    --tran-05: all 0.5s ease;
    --tran-03: all 0.3s ease;
}

/* ===== Body Styling ===== */
body{
    min-height: 100vh;
    background-color: var(--primary-color);
    position: relative;
    overflow-x: hidden;
}

body.dark{
    --primary-color: #3A3B3C;
    --panel-color: #242526;
    --text-color: #CCC;
    --black-light-color: #CCC;
    --border-color: #4D4C4C;
    --toggle-color: #FFF;
    --box2-color: #3A3B3C;
    --box3-color: #3A3B3C;
    --title-icon-color: #CCC;
}

/* === Custom Scroll Bar CSS === */
::-webkit-scrollbar {
    width: 8px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
}

::-webkit-scrollbar-thumb {
    background: var(--primary-color);
    border-radius: 12px;
    transition: all 0.3s ease;
}

::-webkit-scrollbar-thumb:hover {
    background: #0b3cc1;
}

body.dark::-webkit-scrollbar-thumb:hover,
body.dark .activity-data::-webkit-scrollbar-thumb:hover{
    background: #3A3B3C;
}

/* ===== Sidebar Styling ===== */
nav{
    position: fixed;
    top: 0;
    left: 0;
    height: 100%;
    width: 250px;
    padding: 20px 14px;
    background-color: var(--panel-color);
    border-right: 1px solid var(--border-color);
    transition: var(--tran-05);
    z-index: 1000;
}

nav.close{
    width: 73px;
}

nav .logo-name{
    display: flex;
    align-items: center;
}

nav .logo-image{
    display: flex;
    justify-content: center;
    min-width: 45px;
}

nav .logo-image img{
    width: 40px;
    object-fit: cover;
    border-radius: 50%;
}

nav .logo-name .logo_name{
    font-size: 22px;
    font-weight: 600;
    color: var(--text-color);
    margin-left: 14px;
    transition: var(--tran-05);
}

nav.close .logo_name{
    opacity: 0;
    pointer-events: none;
}

nav .menu-items{
    margin-top: 40px;
    height: calc(100% - 90px);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.menu-items li{
    list-style: none;
}

.menu-items li a{
    display: flex;
    align-items: center;
    height: 50px;
    text-decoration: none;
    position: relative;
    color: var(--black-light-color);
    transition: color var(--tran-03);
}

.nav-links li a:hover:before{
    content: "";
    position: absolute;
    left: -7px;
    height: 5px;
    width: 5px;
    border-radius: 50%;
    background-color: var(--primary-color);
}

body.dark .nav-links li a:hover:before{
    background-color: var(--text-color);
}

.menu-items li a i{
    font-size: 24px;
    min-width: 45px;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--black-light-color);
}

.menu-items li a .link-name{
    font-size: 18px;
    font-weight: 400;
    color: var(--black-light-color);    
    transition: var(--tran-05);
}

nav.close li a .link-name{
    opacity: 0;
    pointer-events: none;
}

.nav-links li a:hover i,
.nav-links li a:hover .link-name{
    color: var(--primary-color);
}

body.dark .nav-links li a:hover i,
body.dark .nav-links li a:hover .link-name{
    color: var(--text-color);
}

.menu-items .logout-mode{
    padding-top: 10px;
    border-top: 1px solid var(--border-color);
}

.menu-items .mode{
    display: flex;
    align-items: center;
    white-space: nowrap;
}

.menu-items .mode-toggle{
    position: absolute;
    right: 14px;
    height: 50px;
    min-width: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

.mode-toggle .switch{
    position: relative;
    display: inline-block;
    height: 22px;
    width: 40px;
    border-radius: 25px;
    background-color: var(--toggle-color);
    transition: background-color var(--tran-03);
}

.switch:before{
    content: "";
    position: absolute;
    left: 5px;
    top: 50%;
    transform: translateY(-50%);
    height: 15px;
    width: 15px;
    background-color: var(--panel-color);
    border-radius: 50%;
    transition: left var(--tran-03);
}

body.dark .switch:before{
    left: 20px;
}

/* ===== Dashboard Styling ===== */
.dashboard{
    position: relative;
    left: 250px;
    background-color: var(--panel-color);
    min-height: 100vh;
    width: calc(100% - 250px);
    padding: 10px 14px;
    transition: var(--tran-05);
}

nav.close ~ .dashboard{
    left: 73px;
    width: calc(100% - 73px);
}

.dashboard .top{
    position: fixed;
    top: 0;
    left: 250px;
    display: flex;
    width: calc(100% - 250px);
    justify-content: space-between;
    align-items: center;
    padding: 10px 14px;
    background-color: var(--panel-color);
    transition: var(--tran-05);
    z-index: 10;
}

nav.close ~ .dashboard .top{
    left: 73px;
    width: calc(100% - 73px);
}

.dashboard .top .sidebar-toggle{
    font-size: 26px;
    color: var(--text-color);
    cursor: pointer;
    transition: color var(--tran-03);
}

.dashboard .top .sidebar-toggle:hover{
    color: var(--primary-color);
}

.dashboard .top .search-box{
    position: relative;
    height: 45px;
    max-width: 600px;
    width: 100%;
    margin: 0 30px;
}

.top .search-box input{
    position: absolute;
    border: 1px solid var(--border-color);
    background-color: var(--panel-color);
    padding: 0 25px 0 50px;
    border-radius: 5px;
    height: 100%;
    width: 100%;
    color: var(--text-color);
    font-size: 15px;
    font-weight: 400;
    outline: none;
}

.top .search-box i{
    position: absolute;
    left: 15px;
    font-size: 22px;
    z-index: 10;
    top: 50%;
    transform: translateY(-50%);
    color: var(--black-light-color);
}

.top img{
    width: 40px;
    border-radius: 50%;
}

.dashboard .dash-content{
    padding-top: 60px;
}

.dash-content .title{
    display: flex;
    align-items: center;
    margin: 60px 0 30px 0;
}

.dash-content .title i{
    position: relative;
    height: 35px;
    width: 35px;
    background-color: var(--primary-color);
    border-radius: 6px;
    color: var(--title-icon-color);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.dash-content .title .text{
    font-size: 24px;
    font-weight: 500;
    color: var(--text-color);
    margin-left: 10px;
}

.dash-content .boxes{
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
}

.dash-content .boxes .box{
    display: flex;
    flex-direction: column;
    align-items: center;
    border-radius: 12px;
    width: calc(33.333% - 15px);
    padding: 20px;
    margin-bottom: 20px;
    background-color: var(--panel-color);
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    transition: var(--tran-05);
}

.dash-content .boxes .box i{
    font-size: 35px;
    color: var(--text-color);
    margin-bottom: 10px;
}

.dash-content .boxes .box .text{
    white-space: nowrap;
    font-size: 18px;
    font-weight: 500;
    color: var(--text-color);
    margin-bottom: 5px;
}

.dash-content .boxes .box .number{
    font-size: 40px;
    font-weight: 500;
    color: var(--text-color);
}

.dash-content .boxes .box.box2{
    background-color: var(--box2-color);
}

.dash-content .boxes .box.box3{
    background-color: var(--box3-color);
}

/* Decorative Circle Elements */
.decorative-circle {
    position: absolute;
    border-radius: 50%;
    opacity: 0.2;
    z-index: -1;
}

.decorative-circle.large {
    width: 300px;
    height: 300px;
    background-color: var(--primary-color);
    top: 100px;
    left: -150px;
    animation: float 10s ease-in-out infinite;
}

.decorative-circle.medium {
    width: 200px;
    height: 200px;
    background-color: var(--primary-color);
    bottom: 200px;
    right: -100px;
    animation: float 8s ease-in-out infinite;
}

.decorative-circle.small {
    width: 150px;
    height: 150px;
    background-color: var(--primary-color);
    top: 400px;
    right: -75px;
    animation: float 12s ease-in-out infinite;
}

@keyframes float {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-20px);
    }
}

/* Responsive Styling */
@media (max-width: 1000px) {
    nav{
        width: 73px;
    }
    nav.close{
        width: 250px;
    }
    nav .logo_name{
        opacity: 0;
        pointer-events: none;
    }
    nav.close .logo_name{
        opacity: 1;
        pointer-events: auto;
    }
    nav li a .link-name{
        opacity: 0;
        pointer-events: none;
    }
    nav.close li a .link-name{
        opacity: 1;
        pointer-events: auto;
    }
    nav ~ .dashboard{
        left: 73px;
        width: calc(100% - 73px);
    }
    nav.close ~ .dashboard{
        left: 250px;
        width: calc(100% - 250px);
    }
    nav ~ .dashboard .top{
        left: 73px;
        width: calc(100% - 73px);
    }
    nav.close ~ .dashboard .top{
        left: 250px;
        width: calc(100% - 250px);
    }
}

@media (max-width: 780px) {
    .dash-content .boxes .box{
        width: calc(50% - 15px);
        margin-top: 15px;
    }
}

@media (max-width: 560px) {
    .dash-content .boxes .box{
        width: 100%;
    }
}

@media (max-width: 400px) {
    nav{
        width: 0px;
    }
    nav.close{
        width: 73px;
    }
    nav .logo_name{
        opacity: 0;
        pointer-events: none;
    }
    nav.close .logo_name{
        opacity: 0;
        pointer-events: none;
    }
    nav li a .link-name{
        opacity: 0;
        pointer-events: none;
    }
    nav.close li a .link-name{
        opacity: 0;
        pointer-events: none;
    }
    nav ~ .dashboard{
        left: 0;
        width: 100%;
    }
    nav.close ~ .dashboard{
        left: 73px;
        width: calc(100% - 73px);
    }
    nav ~ .dashboard .top{
        left: 0;
        width: 100%;
    }
    nav.close ~ .dashboard .top{
        left: 0;
        width: 100%;
    }
}

/* Active Link Styling */
.nav-links li.active a {
    color: var(--primary-color);
}

.nav-links li.active a i {
    color: var(--primary-color);
}

/* Additional Styles for Profile Sidebar */
.profile-sidebar {
    position: fixed;
    top: 80px; /* Adjust based on navbar height */
    right: 20px;
    background-color: var(--panel-color);
    padding: 20px;
    border: 1px solid var(--border-color);
    border-radius: 10px;
    display: none; /* Hidden by default */
    z-index: 1001;
}

.profile-sidebar img {
    width: 100px;
    border-radius: 50%;
    margin-bottom: 10px;
}

.profile-sidebar h4 {
    margin-bottom: 5px;
    color: var(--text-color);
}

.profile-sidebar p {
    margin-bottom: 15px;
    color: var(--black-light-color);
}

.profile-sidebar .dropdown {
    width: 100%;
}
    </style>
</head>
<body>
    <!-- Decorative Circles -->
    <div class="decorative-circle large"></div>
    <div class="decorative-circle medium"></div>
    <div class="decorative-circle small"></div>

    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Dashboard Section -->
    <section class="dashboard">
        <!-- Top Navigation Bar -->
        <div class="top">
            <i class="uil uil-bars sidebar-toggle"></i>
            <div class="search-box">
                <i class="uil uil-search"></i>
                <input type="text" placeholder="Search here..." disabled>
            </div>
            <!-- Profile Icon (Optional) -->
            <div class="profile-icon">
                <img src="https://i.pravatar.cc/150?img=<?php echo rand(1,70); ?>" alt="Avatar" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <div class="dropdown-menu dropdown-menu-right">
                    <a class="dropdown-item" href="#">Settings</a>
                    <a class="dropdown-item" href="#">Profile</a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="logout.php">Logout</a>
                </div>
            </div>
        </div>

        <!-- Dashboard Content -->
        <div class="dash-content">
            <div class="container">
                <h1 class="mb-4">Manage Sales</h1>

                <!-- Display Success or Error Messages -->
                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success text-center">
                        <?php echo $success_message; // Already sanitized and formatted ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger text-center">
                        <?php echo $error_message; // Already sanitized and formatted ?>
                    </div>
                <?php endif; ?>

                <!-- Sales Management Form -->
                <form action="sale_manage.php" method="POST">
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                    <div class="table-responsive-sm">
                        <table class="table table-bordered table-striped">
                            <thead class="thead-dark">
                                <tr>
                                    <th>Product Image</th>
                                    <th>Product Name</th>
                                    <th>Unit Price ($)</th>
                                    <th>Total Units</th>
                                    <th>Unit Profit ($)</th>
                                    <th>On Sale</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result->num_rows > 0): ?>
                                    <?php while ($row = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <img src="product_images/<?php echo htmlspecialchars($row['image_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($row['product_name'], ENT_QUOTES, 'UTF-8'); ?>" width="50" height="50" loading="lazy">
                                            </td>
                                            <td><?php echo htmlspecialchars($row['product_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo number_format($row['unit_price'], 2); ?></td>
                                            <td><?php echo htmlspecialchars($row['total_units'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>
                                                <input type="number" step="0.01" min="0" name="products[<?php echo $row['product_id']; ?>][unit_profit]" value="<?php echo htmlspecialchars($row['unit_profit'], ENT_QUOTES, 'UTF-8'); ?>" class="form-control" required>
                                            </td>
                                            <td class="text-center">
                                                <input type="checkbox" name="products[<?php echo $row['product_id']; ?>][on_sale]" <?php if ($row['on_sale']) echo 'checked'; ?>>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center">No products found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <button type="submit" class="btn btn-primary">Update Sales Settings</button>
                    <a href="inventory.php" class="btn btn-secondary">Back to Inventory</a>
                </form>
            </div>
        </div>
    </section>

    <!-- Profile Sidebar with Dropdown (Optional) -->
    <div class="profile-sidebar">
        <img src="https://i.pravatar.cc/150?img=<?php echo rand(1,70); ?>" alt="Avatar">
        <h4><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></h4>
        <p><?php echo htmlspecialchars($store_name, ENT_QUOTES, 'UTF-8'); ?></p>
        
        <!-- Dropdown Menu -->
        <div class="dropdown mt-3">
            <button class="btn btn-secondary dropdown-toggle" type="button" id="profileDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                Account
            </button>
            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="profileDropdown">
                <a class="dropdown-item" href="#">Settings</a>
                <a class="dropdown-item" href="#">Profile</a>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="logout.php">Logout</a>
            </div>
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
    <!-- Font Awesome for icons -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <!-- Custom JavaScript -->
    <script>
        // Toggle Dark Mode
        const body = document.querySelector("body"),
              modeToggle = document.querySelector(".mode-toggle"),
              sidebar = document.querySelector("nav"),
              sidebarToggle = document.querySelector(".sidebar-toggle");

        // Get mode from localStorage
        let getMode = localStorage.getItem("mode");
        if(getMode && getMode === "dark"){
            body.classList.add("dark");
        }

        // Get sidebar status from localStorage
        let getStatus = localStorage.getItem("status");
        if(getStatus && getStatus === "close"){
            sidebar.classList.add("close");
        }

        // Dark mode toggle
        if(modeToggle){
            modeToggle.addEventListener("click", () =>{
                body.classList.toggle("dark");
                if(body.classList.contains("dark")){
                    localStorage.setItem("mode", "dark");
                } else{
                    localStorage.setItem("mode", "light");
                }
            });
        }

        // Sidebar toggle
        if(sidebarToggle){
            sidebarToggle.addEventListener("click", () => {
                sidebar.classList.toggle("close");
                if(sidebar.classList.contains("close")){
                    localStorage.setItem("status", "close");
                } else{
                    localStorage.setItem("status", "open");
                }
            });
        }
    </script>
</body>
</html>
