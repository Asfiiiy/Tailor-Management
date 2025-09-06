<?php
// Enable error reporting (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'db_connection.php';

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch user details directly from the users table
$user_id = $_SESSION['user_id'];
$query = $conn->prepare(
    "SELECT username, store_id, store_name 
     FROM users 
     WHERE id = ?"
);

if (!$query) {
    die("<p style='color: red;'>Database query preparation failed: " . $conn->error . "</p>");
}

$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();

if ($result->num_rows === 0) {
    echo "<p style='color: red;'>User not found. Please contact support.</p>";
    exit();
}

$user = $result->fetch_assoc();
$username = htmlspecialchars($user['username']);
$store_id = $user['store_id'];
$store_name = htmlspecialchars($user['store_name']);

$query->close();

// Fetch dynamic counts for the cards

// 1. Number of Products
$product_count_query = $conn->prepare("SELECT COUNT(*) AS total_products FROM products WHERE store_id = ?");
if (!$product_count_query) {
    die("<p style='color: red;'>Product count query preparation failed: " . $conn->error . "</p>");
}
$product_count_query->bind_param("s", $store_id);
$product_count_query->execute();
$product_count_result = $product_count_query->get_result();
$product_count = $product_count_result->fetch_assoc()['total_products'];
$product_count_query->close();

// 2. Total Sales
$sales_count_query = $conn->prepare("SELECT SUM(amount) AS total_sales FROM sales WHERE store_id = ?");
if (!$sales_count_query) {
    die("<p style='color: red;'>Sales count query preparation failed: " . $conn->error . "</p>");
}
$sales_count_query->bind_param("s", $store_id);
$sales_count_query->execute();
$sales_count_result = $sales_count_query->get_result();
$total_sales = $sales_count_result->fetch_assoc()['total_sales'];
$total_sales = $total_sales ? $total_sales : 0.00;
$sales_count_query->close();

// 3. Inventory - Last Updated
$inventory_query = $conn->prepare("SELECT MAX(updated_at) AS last_updated FROM products WHERE store_id = ?");
if (!$inventory_query) {
    die("<p style='color: red;'>Inventory query preparation failed: " . $conn->error . "</p>");
}
$inventory_query->bind_param("s", $store_id);
$inventory_query->execute();
$inventory_result = $inventory_query->get_result();
$last_updated = $inventory_result->fetch_assoc()['last_updated'];
$inventory_query->close();

// Close the database connection
$conn->close();
?>
<!DOCTYPE html>
<!-- Coding By CodingNepal - codingnepalweb.com -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!----======== CSS ======== -->
    <link rel="stylesheet" href="style.css">
     
    <!----===== Iconscout CSS ===== -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <title>Admin Dashboard Panel</title>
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
        /* --box1-color:rgb(202, 255, 77); */
        --box2-color: #FFE6AC;
        --box3-color: #E7D1FC;
        --title-icon-color: #fff;
        
        /* ====== Transition ====== */
        --tran-05: all 0.5s ease;
        --tran-03: all 0.3s ease;
    }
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
        --box1-color: #3A3B3C;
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
        width: 90px;
        /* height:50px; */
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
        /* margin-top: 15px; */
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
    body.dark li a:hover:before{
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
        transition: var(--tran-03);
    }
    body.dark .switch:before{
        left: 20px;
    }
    /* Dashboard Styling */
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
    /* Removed the Performance box (box4) as it's tied to the 'analytics' table */
    .dash-content .activity{
        /* Removed activity section as it's tied to 'activitiesHide' table */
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


   

    </style>
</head>
<body>
    <!-- Decorative Circles -->
    <div class="decorative-circle large"></div>
    <div class="decorative-circle medium"></div>
    <div class="decorative-circle small"></div>

    <?php
session_start();

// Assuming you have $store_name already set earlier, like from session or database
?>

<!-- Sidebar -->
<nav>
    <div class="logo-name">
        <div class="logo-image">
            <!-- Replace 'images/logo.png' with your actual logo path -->
            <img src="images/tailer 2.png" alt="Logo">
        </div>
        <span class="logo_name"><?php echo htmlspecialchars($store_name); ?></span>
    </div>

    <div class="menu-items">
        <ul class="nav-links">
            <li><a href="dashboard.php">
                <i class="uil uil-estate"></i>
                <span class="link-name">Dashboard</span>
            </a></li>
            <li><a href="product.php">
                <i class="uil uil-box"></i>
                <span class="link-name">Products</span>
            </a></li>
            <li><a href="inventory.php">
                <i class="uil uil-chart"></i>
                <span class="link-name">Inventory</span>
            </a></li>
            <li><a href="sale_manage.php">
                <i class="uil uil-chart-pie"></i>
                <span class="link-name">Sales Admin</span>
            </a></li>
            <li><a href="sale.php">
                <i class="uil uil-money-insert"></i>
                <span class="link-name">Sales</span>
            </a></li>

            <li><a href="tail.php">
                <i class="uil uil-money-insert"></i>
                <span class="link-name">Tailer</span>
            </a></li>

            <!-- Add Profile Link -->
    <!-- <li><a href="profile.php">
        <i class="uil uil-user"></i>
        <span class="link-name">Profile</span>
    </a></li> -->

        </ul>

        <ul class="logout-mode">
            <li><a href="logout.php">
                <i class="uil uil-signout"></i>
                <span class="link-name">Logout</span>
            </a></li>
            <li class="mode">
                <a href="#">
                    <i class="uil uil-moon"></i>
                    <span class="link-name">Dark Mode</span>
                </a>
                <div class="mode-toggle">
                    <span class="switch"></span>
                </div>
            </li>
        </ul>
    </div>

    <!-- Display User Info and Avatar -->
    <!-- <div class="user-info">
        <?php if (isset($_SESSION['username'])): ?>
            <div class="user-details">
                
                <span class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>

              
                <?php if (isset($_SESSION['avatar'])): ?>
                   
                    <img src="<?php echo $_SESSION['avatar']; ?>" alt="User Avatar" width="40" height="40">
                <?php else: ?>
                    
                    <img src="images/default-avatar.png" alt="Default Avatar" width="40" height="40">
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div> -->
</nav>


    <!-- Dashboard Section -->
    <section class="dashboard">
        <!-- Top Navigation Bar -->
        <div class="top">
            <i class="uil uil-bars sidebar-toggle"></i>
            <div class="search-box">
                <i class="uil uil-search"></i>
                <input type="text" placeholder="Search here...">
            </div>
            <!-- Profile Icon (Optional) -->
            <div class="profile-icon">
                <!-- You can add a profile image or additional dropdown here if needed -->
            </div>
        </div>

        <!-- Dashboard Content -->
        <div class="dash-content">
            <!-- Overview Section -->
            <div class="overview">
                <div class="title">
                    <i class="uil uil-tachometer-fast-alt"></i>
                    <span class="text">Dashboard</span>
                </div>
                <div class="boxes">
                    <div class="box box1 ">
                        <i class="uil uil-box"></i>
                        <span class="text">Products</span>
                        <span class="number"><?php echo $product_count; ?></span>
                    </div>
                    <div class="box box2">
                        <i class="uil uil-money-insert"></i>
                        <span class="text">Sales</span>
                        <span class="number">$<?php echo number_format($total_sales, 2); ?></span>
                    </div>
                    <div class="box box3">
                        <i class="uil uil-chart-line"></i>
                        <span class="text">Inventory Last Updated</span>
                        <span class="number"><?php echo htmlspecialchars($last_updated); ?></span>
                    </div>
                    <!-- Removed Performance box (box4) as it's tied to the 'analytics' table -->
                </div>
            </div>

            <!-- Removed Recent Activity Section as it's tied to the 'activitiesHide' table -->
        </div>
    </section>

    <!-- Profile Sidebar with Dropdown -->
    <div class="profile-sidebar">
        <!-- <img src="https://i.pravatar.cc/150?img=<?php echo rand(1,70); ?>" alt="Avatar"> -->
        <!-- <h4><?php echo htmlspecialchars($username); ?></h4>
        <p><?php echo htmlspecialchars($store_name); ?></p> -->
        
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
    <script>
        // Toggle Dark Mode
        const body = document.querySelector("body"),
              modeToggle = body.querySelector(".mode-toggle"),
              sidebar = body.querySelector("nav"),
              sidebarToggle = body.querySelector(".sidebar-toggle");

        // Get mode from localStorage
        let getMode = localStorage.getItem("mode");
        if(getMode && getMode === "dark"){
            body.classList.toggle("dark");
        }

        // Get sidebar status from localStorage
        let getStatus = localStorage.getItem("status");
        if(getStatus && getStatus === "close"){
            sidebar.classList.toggle("close");
        }

        // Dark mode toggle
        modeToggle.addEventListener("click", () =>{
            body.classList.toggle("dark");
            if(body.classList.contains("dark")){
                localStorage.setItem("mode", "dark");
            } else{
                localStorage.setItem("mode", "light");
            }
        });

        // Sidebar toggle
        sidebarToggle.addEventListener("click", () => {
            sidebar.classList.toggle("close");
            if(sidebar.classList.contains("close")){
                localStorage.setItem("status", "close");
            } else{
                localStorage.setItem("status", "open");
            }
        });
    </script>
</body>
</html>  
