<?php
// product.php

// Enable error reporting (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'db_connection.php';

// Check if session variables are set
if (!isset($_SESSION['user_id']) || !isset($_SESSION['store_id'])) {
    header("Location: login.php");
    exit();
}

$store_id = $_SESSION['store_id'];

// Fetch user details
$query = $conn->prepare("SELECT username, store_name FROM users WHERE id = ?");
if (!$query) {
    die("Database query preparation failed: " . $conn->error);
}
$query->bind_param("i", $_SESSION['user_id']);
$query->execute();
$result = $query->get_result();

if ($result->num_rows === 0) {
    echo "<p style='color: red;'>User not found. Please contact support.</p>";
    exit();
}

$user = $result->fetch_assoc();
$username = htmlspecialchars($user['username']);
$store_name = htmlspecialchars($user['store_name']);
$query->close();

// Fetch products for the current store
$product_query = "SELECT * FROM products WHERE store_id = ?";
$stmt = $conn->prepare($product_query);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("s", $store_id); // Change "s" to "i" if 'store_id' is an integer
$stmt->execute();
$result = $stmt->get_result();

// Check if query was successful
if (!$result) {
    die("Query failed: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Meta Tags -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products</title>
    <!-- Bootstrap CSS (Updated to Bootstrap 5) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Iconscout CSS -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" integrity="sha512-Fo3rlrZj/k7ujTTXRN5qpY1Rq7V1RvQiUKVrH9tO2p49J5pe2PFk+P6zF0kh8s05E5Qa5e3CQ6gxV3jE/E+/BA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css">
    <style>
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
            margin-bottom: 30px;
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
        @media (max-width: 1200px) {
            /* Adjust sidebar and dashboard for medium screens */
            nav {
                width: 200px;
            }

            nav.close {
                width: 60px;
            }

            .dashboard {
                left: 200px;
                width: calc(100% - 200px);
            }

            nav.close ~ .dashboard {
                left: 60px;
                width: calc(100% - 60px);
            }

            .dashboard .top {
                left: 200px;
                width: calc(100% - 200px);
            }

            nav.close ~ .dashboard .top {
                left: 60px;
                width: calc(100% - 60px);
            }
        }

        @media (max-width: 992px) {
            /* Bootstrap's lg breakpoint */
            .dash-content .boxes .box {
                width: calc(50% - 15px);
            }
        }

        @media (max-width: 768px) {
            /* Bootstrap's md breakpoint */
            /* Remove display: none; to allow sidebar toggle */
            nav {
                position: fixed;
                left: -250px; /* Hide sidebar off-screen */
                width: 250px;
                transition: left var(--tran-05);
            }

            nav.close {
                left: 0;
            }

            .dashboard {
                left: 0;
                width: 100%;
            }

            .dashboard .top {
                left: 0;
                width: 100%;
            }

            .dashboard .top .sidebar-toggle {
                display: block;
                z-index: 1001; /* Ensure it's above the sidebar */
            }

            .dashboard .dash-content .container {
                padding: 0 10px;
            }

            .dash-content .boxes .box {
                width: 100%;
            }
        }

        @media (max-width: 576px) {
            /* Bootstrap's sm breakpoint */
            .top .search-box {
                margin: 0 10px;
            }

            .dashboard .top .search-box input {
                padding: 0 15px 0 40px;
            }

            .dash-content .title .text {
                font-size: 20px;
            }

            .dash-content .boxes .box {
                padding: 15px;
            }

            .dash-content .boxes .box .text {
                font-size: 16px;
            }

            .dash-content .boxes .box .number {
                font-size: 30px;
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
            width: 250px;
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

        /* Responsive Profile Sidebar */
        @media (max-width: 768px) {
            .profile-sidebar {
                width: 200px;
                right: 10px;
                top: 70px;
            }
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
        <div class="top d-flex align-items-center">
            <i class="uil uil-bars sidebar-toggle me-3"></i>
            <div class="search-box flex-grow-1">
                <i class="uil uil-search"></i>
                <input type="text" placeholder="Search here...">
            </div>
            <!-- Profile Icon -->
            <div class="profile-icon ms-3">
                <img src="https://i.pravatar.cc/150?img=<?php echo rand(1,70); ?>" alt="Avatar" class="rounded-circle" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Profile">
            </div>
        </div>

        <!-- Dashboard Content -->
        <div class="dash-content">
            <div class="container-fluid">
                <h1 class="mb-4">Manage Products</h1>
                <div class="text-end mb-3">
                    <a href="add_product.php" class="btn btn-primary">Add New Product <i class="fas fa-plus"></i></a>
                </div>
                <?php
                // Display success message if redirected after adding a product
                if (isset($_GET['add']) && $_GET['add'] === 'success') {
                    echo "<div class='alert alert-success alert-dismissible fade show' role='alert'>
                            Product added successfully.
                            <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                          </div>";
                }

                // Display success message if redirected after editing a product
                if (isset($_GET['edit']) && $_GET['edit'] === 'success') {
                    echo "<div class='alert alert-success alert-dismissible fade show' role='alert'>
                            Product updated successfully.
                            <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                          </div>";
                }

                // Display success message if redirected after deleting a product
                if (isset($_GET['delete']) && $_GET['delete'] === 'success') {
                    echo "<div class='alert alert-success alert-dismissible fade show' role='alert'>
                            Product deleted successfully.
                            <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                          </div>";
                }
                ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Product Name</th>
                                <th>Stock</th>
                                <th>Unit Price</th>
                                <th>Total Price</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['total_units']); ?></td>
                                        <td>$<?php echo htmlspecialchars(number_format($row['unit_price'], 2)); ?></td>
                                        <td>$<?php echo htmlspecialchars(number_format($row['total_price'], 2)); ?></td>
                                        <td>
                                            <a href="edit_product.php?id=<?php echo urlencode($row['product_id']); ?>" class="btn btn-sm btn-success">Edit</a>
                                            <a href="delete_product.php?id=<?php echo urlencode($row['product_id']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this product?');">Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">No products found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="back-button mt-3">
                    <button class="btn btn-secondary" onclick="window.location.href='dashboard.php'">Back to Dashboard</button>
                </div>
            </div>
        </div>
    </section>

    <!-- Profile Sidebar with Dropdown -->
    <div class="profile-sidebar">
        <img src="https://i.pravatar.cc/150?img=<?php echo rand(1,70); ?>" alt="Avatar" class="mb-3">
        <h4><?php echo htmlspecialchars($username); ?></h4>
        <p><?php echo htmlspecialchars($store_name); ?></p>
        
        <!-- Dropdown Menu -->
        <div class="dropdown mt-3">
            <button class="btn btn-secondary dropdown-toggle w-100" type="button" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                Account
            </button>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileDropdown">
                <li><a class="dropdown-item" href="#">Settings</a></li>
                <li><a class="dropdown-item" href="#">Profile</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </div>

    <!-- Bootstrap JS and Dependencies (Updated to Bootstrap 5) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Font Awesome for icons -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/js/all.min.js" integrity="sha512-Fo3rlrZj/k7ujTTXRN5qpY1Rq7V1RvQiUKVrH9tO2p49J5pe2PFk+P6zF0kh8s05E5Qa5e3CQ6gxV3jE/E+/BA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <!-- Custom JavaScript -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Initialize Bootstrap tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            });

            // Toggle Dark Mode
            const body = document.body,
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
                    // For small screens, toggle sidebar position
                    if(window.innerWidth <= 768){
                        if(sidebar.style.left === '0px'){
                            sidebar.style.left = '-250px';
                        } else{
                            sidebar.style.left = '0px';
                        }
                    } else{
                        sidebar.classList.toggle("close");
                        if(sidebar.classList.contains("close")){
                            localStorage.setItem("status", "close");
                        } else{
                            localStorage.setItem("status", "open");
                        }
                    }
                });
            }

            // Handle window resize to reset sidebar styles
            window.addEventListener('resize', () => {
                if(window.innerWidth > 768){
                    // Reset sidebar position for larger screens
                    sidebar.style.left = '';
                }
            });
        });
    </script>
</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
