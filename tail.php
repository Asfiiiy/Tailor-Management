<?php  
// Start the session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection
include 'db_connection.php';

// Fetch store_id and user_id for the logged-in user
$user_id = $_SESSION['user_id']; // Get logged-in user's ID
$store_id = $_SESSION['store_id']; // Get the store ID from the session

// Fetch the store name for the logged-in store (store associated with the user)
$store_query = "SELECT store_name FROM stores WHERE store_id = ?";
$stmt = $conn->prepare($store_query);
$stmt->bind_param("i", $store_id);
$stmt->execute();
$stmt->bind_result($store_name);
$stmt->fetch();
$stmt->close();

// Update user balance and dues dynamically
if (isset($_GET['action']) && $_GET['action'] == 'updateBalance') {
    // Ensure we fetch the balance for the logged-in user
    $balanceQuery = "SELECT balance FROM users WHERE id = ? AND store_id = ?"; // Filter by user and store
    $stmt = $conn->prepare($balanceQuery);
    $stmt->bind_param("ii", $user_id, $store_id); // Ensure we fetch data for the correct user and their store
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Fetch balance (or set it to 0.00 if no balance exists)
    $balance = $result->fetch_assoc()['balance'] ?? '0.00';
    $stmt->close();
    
    // Return balance as JSON response
    echo json_encode(['balance' => $balance]);
    exit;
}

// Check if session variable 'user' is set and display default message if not
$user_name = isset($_SESSION['user']) ? $_SESSION['user'] : 'Guest'; // Default to 'Guest' if not set
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Tailor</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <!-- Custom Styles -->
    <link rel="stylesheet" href="style3.css">
    <style>
        /* Store class styles */
.store {
    font-size: 2rem;  /* Larger font size */
    font-weight: bold; /* Make it bold */
    color: royalblue;  /* Default text color */
    animation: blinkAnimation 1.5s infinite; /* Apply blinking animation */
}

/* Define the blinking animation */
@keyframes blinkAnimation {
    0% {
        color: royalblue; /* Start with royalblue */
    }
    50% {
        color: yellow; /* Halfway change to white */
    }
    100% {
        color: royalblue; /* Back to royalblue */
    }
}

    </style>
</head>
<body>
     <!-- Navbar -->
     <nav class="navbar navbar-expand-lg navbar-light bg-info ">
      <div class="container-fluid tie">
        <a class="navbar-brand" href="#">Tailor App</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-center" id="navbarSupportedContent" >
          <ul class="navbar-nav mb-2 mb-lg-0" class="dropdown-menu" aria-labelledby="navbarDropdown">
                    
          <li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle <?php echo in_array(basename($_SERVER['PHP_SELF']), ['tail.php', 'add_category.php', 'categories.php', 'expenditure.php', 'expenditure_list.php', 'unit_price_add.php', 'unit_price_list.php']) ? 'active' : ''; ?>" href="tail.php" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        Setting
    </a>
    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'tail.php' ? 'active' : ''; ?>" href="tail.php">Dashboard</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'add_category.php' ? 'active' : ''; ?>" href="add_category.php">Add Category</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>" href="categories.php">Categories List</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'expenditure.php' ? 'active' : ''; ?>" href="expenditure.php">Add Expense</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'expenditure_list.php' ? 'active' : ''; ?>" href="expenditure_list.php">Expense List</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'unit_price_add.php' ? 'active' : ''; ?>" href="unit_price_add.php">Add Unit Price</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'unit_price_list.php' ? 'active' : ''; ?>" href="unit_price_list.php">Unit Price List</a>
        </li>
    </ul>
</li>


<li class="nav-item dropdown <?php echo in_array(basename($_SERVER['PHP_SELF']), ['add_staff.php', 'list_staff.php', 'staff_payment.php', 'staff_ledger.php']) ? 'active' : ''; ?>">
    <a class="nav-link dropdown-toggle <?php echo in_array(basename($_SERVER['PHP_SELF']), ['add_staff.php', 'list_staff.php', 'staff_payment.php', 'staff_ledger.php']) ? 'active' : ''; ?>" href="add_staff.php" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        Staff Order
    </a>
    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'add_staff.php' ? 'active' : ''; ?>" href="add_staff.php">Add Staff</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'list_staff.php' ? 'active' : ''; ?>" href="list_staff.php">List Staff</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'staff_payment.php' ? 'active' : ''; ?>" href="staff_payment.php">Staff Payment</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'staff_ledger.php' ? 'active' : ''; ?>" href="staff_ledger.php">Staff Ledger</a>
        </li>
    </ul>
</li>



<li class="nav-item dropdown <?php echo in_array(basename($_SERVER['PHP_SELF']), ['add_order.php', 'list_order.php', 'sale_point.php', 'search_ByOrder_no.php', 'suit_staff.php', 'list_assign_order_staff.php', 'suit_ready.php', 'suit_ready_list.php', 'order_deliverd.php', 'order_delivered_list.php']) ? 'active' : ''; ?>">
    <a class="nav-link dropdown-toggle <?php echo in_array(basename($_SERVER['PHP_SELF']), ['add_order.php', 'list_order.php', 'sale_point.php', 'search_ByOrder_no.php', 'suit_staff.php', 'list_assign_order_staff.php', 'suit_ready.php', 'suit_ready_list.php', 'order_deliverd.php', 'order_delivered_list.php']) ? 'active' : ''; ?>" href="add_order.php" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        Order
    </a>
    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'add_order.php' ? 'active' : ''; ?>" href="add_order.php">Add Order</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'list_order.php' ? 'active' : ''; ?>" href="list_order.php">List Order</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'sale_point.php' ? 'active' : ''; ?>" href="sale_point.php">Sale Point</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'search_ByOrder_no.php' ? 'active' : ''; ?>" href="search_ByOrder_no.php">Search By Order No</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'suit_staff.php' ? 'active' : ''; ?>" href="suit_staff.php">Suit Assign to Staff</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'list_assign_order_staff.php' ? 'active' : ''; ?>" href="list_assign_order_staff.php">List Assign to Staff</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'suit_ready.php' ? 'active' : ''; ?>" href="suit_ready.php">Order Ready</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'suit_ready_list.php' ? 'active' : ''; ?>" href="suit_ready_list.php">Order Ready List</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'order_deliverd.php' ? 'active' : ''; ?>" href="order_deliverd.php">Order Delivered</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'order_delivered_list.php' ? 'active' : ''; ?>" href="order_delivered_list.php">Order Delivered List</a>
        </li>
    </ul>
</li>


<li class="nav-item dropdown <?php echo in_array(basename($_SERVER['PHP_SELF']), ['add_customer.php', 'list_customer.php', 'customer_payment.php', 'list_customer_payment.php', 'customer_ledger_history.php', 'all_customer_dues.php']) ? 'active' : ''; ?>">
    <a class="nav-link dropdown-toggle <?php echo in_array(basename($_SERVER['PHP_SELF']), ['add_customer.php', 'list_customer.php', 'customer_payment.php', 'list_customer_payment.php', 'customer_ledger_history.php', 'all_customer_dues.php']) ? 'active' : ''; ?>" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        Customer
    </a>
    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'add_customer.php' ? 'active' : ''; ?>" href="add_customer.php">Add Customer</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'list_customer.php' ? 'active' : ''; ?>" href="list_customer.php">List Customer</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'customer_payment.php' ? 'active' : ''; ?>" href="customer_payment.php">Customer Payment</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'list_customer_payment.php' ? 'active' : ''; ?>" href="list_customer_payment.php">Customer Payment List</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'customer_ledger_history.php' ? 'active' : ''; ?>" href="customer_ledger_history.php">Customer Ledger</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'all_customer_dues.php' ? 'active' : ''; ?>" href="all_customer_dues.php">All Customer Dues List</a>
        </li>
    </ul>
</li>


<li class="nav-item dropdown <?php echo in_array(basename($_SERVER['PHP_SELF']), ['new_measurement_cot_wscotByCustomer.php', 'List_measurement_cot_wscotByCustomer.php']) ? 'active' : ''; ?>">
    <a class="nav-link dropdown-toggle <?php echo in_array(basename($_SERVER['PHP_SELF']), ['new_measurement_cot_wscotByCustomer.php', 'List_measurement_cot_wscotByCustomer.php']) ? 'active' : ''; ?>" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        Coat & Was-Coat
    </a>
    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'new_measurement_cot_wscotByCustomer.php' ? 'active' : ''; ?>" href="new_measurement_cot_wscotByCustomer.php">Add Measurements</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'List_measurement_cot_wscotByCustomer.php' ? 'active' : ''; ?>" href="List_measurement_cot_wscotByCustomer.php">List Measurements</a>
        </li>
    </ul>
</li>


<li class="nav-item dropdown <?php echo in_array(basename($_SERVER['PHP_SELF']), ['new_measurement_pant_ByCustomer.php', 'pant_list.php']) ? 'active' : ''; ?>">
    <a class="nav-link dropdown-toggle <?php echo in_array(basename($_SERVER['PHP_SELF']), ['new_measurement_pant_ByCustomer.php', 'pant_list.php']) ? 'active' : ''; ?>" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        Pant
    </a>
    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'new_measurement_pant_ByCustomer.php' ? 'active' : ''; ?>" href="new_measurement_pant_ByCustomer.php">Add Measurements</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'pant_list.php' ? 'active' : ''; ?>" href="pant_list.php">List Measurements</a>
        </li>
    </ul>
</li>




<li class="nav-item dropdown <?php echo in_array(basename($_SERVER['PHP_SELF']), ['report_outstanding.php', 'report_all_dues.php', 'report_staff.php', 'report_delivered.php', 'report_pending.php', 'report_ready.php']) ? 'active' : ''; ?>">
    <a class="nav-link dropdown-toggle <?php echo in_array(basename($_SERVER['PHP_SELF']), ['report_outstanding.php', 'report_all_dues.php', 'report_staff.php', 'report_delivered.php', 'report_pending.php', 'report_ready.php']) ? 'active' : ''; ?>" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        Reports
    </a>
    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'report_outstanding.php' ? 'active' : ''; ?>" href="report_outstanding.php">Outstanding Report (Date Wise)</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'report_all_dues.php' ? 'active' : ''; ?>" href="report_all_dues.php">All Dues Report</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'report_staff.php' ? 'active' : ''; ?>" href="report_staff.php">Staff Report</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'report_delivered.php' ? 'active' : ''; ?>" href="report_delivered.php">Delivered Report</a>
        </li>
        
    </ul>
</li>

           



             <!-- Logout -->
             <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                  <a class="nav-link text-danger" href="dashboard.php">
                    <i class="fas fa-sign-out-alt"></i> Home
                    </a>
                </li>
                </ul>
            
          </ul>
          
        </div>
      </div>
    </nav>
<!-- Content -->
<!-- Content -->
<div class="container mt-4">
    <h3>Welcome, <?php echo htmlspecialchars($user_name); ?>!</h3>
    <p class="store">Store: <?php echo htmlspecialchars($store_name); ?></p>
    <!-- <p>This is your dashboard. Add functionalities like order tracking, measurements, etc.</p> -->
</div>

<!-- Cards -->
<div class="container mt-4">
    <div class="row g-3">

        <!-- Card 1: Total Customers -->
      <!-- Card 1: Total Customers (Hidden) -->
<div class="col-md-3 d-none">
    <div class="card bg-info text-white">
        <div class="card-body">
            <div class="card-icon">
                <i class="bi bi-people-fill"></i>
            </div>
            <h5 class="card-title">Total Customers</h5>
            <?php
            $customer_query = "SELECT COUNT(*) AS total_customers FROM customers WHERE store_id = ?";
            $stmt = $conn->prepare($customer_query);
            $stmt->bind_param("i", $store_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $total_customers = $result->fetch_assoc()['total_customers'] ?? 0;
            $stmt->close();
            ?>
            <p class="card-text"><?php echo $total_customers; ?></p>
        </div>
    </div>
</div>

<!-- Card 2: Total Orders (Hidden) -->
<div class="col-md-3 d-none">
    <div class="card bg-danger text-white">
        <div class="card-body">
            <div class="card-icon">
                <i class="bi bi-cart-fill"></i>
            </div>
            <h5 class="card-title">Total Orders</h5>
            <?php
            $order_query = "SELECT COUNT(*) AS total_orders FROM orders WHERE store_id = ?";
            $stmt = $conn->prepare($order_query);
            $stmt->bind_param("i", $store_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $total_orders = $result->fetch_assoc()['total_orders'] ?? 0;
            $stmt->close();
            ?>
            <p class="card-text"><?php echo $total_orders; ?></p>
        </div>
    </div>
</div>

<!-- Card 3: Total Staff (Hidden) -->
<div class="col-md-3 d-none">
    <div class="card bg-success text-white">
        <div class="card-body">
            <div class="card-icon">
                <i class="bi bi-person-fill"></i>
            </div>
            <h5 class="card-title">Total Staff</h5>
            <?php
            $staff_query = "SELECT COUNT(*) AS total_staff FROM staff WHERE store_id = ?";
            $stmt = $conn->prepare($staff_query);
            $stmt->bind_param("i", $store_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $total_staff = $result->fetch_assoc()['total_staff'] ?? 0;
            $stmt->close();
            ?>
            <p class="card-text"><?php echo $total_staff; ?></p>
        </div>
    </div>
</div>

<!-- Card 4: Non Complete Orders (Hidden) -->
<div class="col-md-3 d-none">
    <div class="card bg-warning text-dark">
        <div class="card-body">
            <div class="card-icon">
                <i class="bi bi-list-check"></i>
            </div>
            <h5 class="card-title">Non Complete Orders</h5>
            <?php
            $incomplete_orders_query = "SELECT COUNT(*) AS incomplete_orders FROM orders WHERE store_id = ? AND remaining > 0";
            $stmt = $conn->prepare($incomplete_orders_query);
            $stmt->bind_param("i", $store_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $incomplete_orders = $result->fetch_assoc()['incomplete_orders'] ?? 0;
            $stmt->close();
            ?>
            <p class="card-text"><?php echo $incomplete_orders; ?></p>
        </div>
    </div>
</div>

<!-- Card 5: Total Amount Earned (Hidden) -->
<div class="col-md-3 ">
    <div class="card bg-primary text-white">
        <div class="card-body">
            <div class="card-icon">
                <i class="bi bi-currency-dollar"></i>
            </div>
            <h5 class="card-title">Total Amount Earned</h5>
            <?php
            $earned_query = "SELECT SUM(paid) AS total_earned FROM orders WHERE store_id = ? AND remaining = 0";
            $stmt = $conn->prepare($earned_query);
            $stmt->bind_param("i", $store_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $total_earned = $result->fetch_assoc()['total_earned'] ?? 0;
            $stmt->close();
            ?>
            <p class="card-text"><?php echo "$" . number_format($total_earned, 2); ?></p>
        </div>
    </div>
</div>

<!-- Card 6: Total Dues (Hidden) -->
<div class="col-md-3 ">
    <div class="card bg-secondary text-white">
        <div class="card-body">
            <div class="card-icon">
                <i class="bi bi-credit-card-fill"></i>
            </div>
            <h5 class="card-title">Total Dues</h5>
            <?php
            $dues_query = "SELECT SUM(remaining) AS total_dues FROM orders WHERE store_id = ? AND remaining > 0";
            $stmt = $conn->prepare($dues_query);
            $stmt->bind_param("i", $store_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $total_dues = $result->fetch_assoc()['total_dues'] ?? 0;
            $stmt->close();
            ?>
            <p class="card-text"><?php echo "$" . number_format($total_dues, 2); ?></p>
        </div>
    </div>
</div>




<!-- Add the Canvas for Chart.js -->
<div class="container mt-4">
    <h5>Store Data Overview</h5>
    <canvas id="dataChart" width="400" height="200"></canvas>
</div>


<!-- Add JavaScript for Chart.js -->
<!-- <script src="https://cdn.jsdelivr.net/npm/chart.js"></script> -->

<!-- Add JavaScript for Chart.js -->


<script>
    var ctx = document.getElementById('dataChart').getContext('2d');

    // Adjusted values for Total Earned and Total Dues for the chart display (scaled down)
    var totalEarnedAdjusted = <?php echo $total_earned; ?> / 1000;  // Display count
    var totalDuesAdjusted = <?php echo $total_dues; ?> / 1000;  // Display count

    // Actual values for tooltips (show total amount earned or due on hover)
    var totalEarnedActual = <?php echo $total_earned; ?>;  // Actual Total Earned
    var totalDuesActual = <?php echo $total_dues; ?>;  // Actual Total Dues

    var maxValue = Math.max(
        <?php echo $total_customers; ?>,
        <?php echo $total_orders; ?>,
        <?php echo $total_staff; ?>,
        <?php echo $incomplete_orders; ?>,
        totalEarnedAdjusted,
        totalDuesAdjusted
    );

    var dataChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: [
                'Total Customers',
                'Total Orders',
                'Total Staff',
                'Non Complete Orders',
                'Total Earned',
                'Total Dues'
            ],
            datasets: [{
                label: 'Amount / Count',
                data: [
                    <?php echo $total_customers; ?>,  // Count
                    <?php echo $total_orders; ?>,    // Count
                    <?php echo $total_staff; ?>,     // Count
                    <?php echo $incomplete_orders; ?>, // Count
                    totalEarnedAdjusted,  // Display as count for Total Earned
                    totalDuesAdjusted     // Display as count for Total Dues
                ],
                backgroundColor: [
                    'rgba(75, 192, 192, 0.5)',
                    'rgba(255, 159, 64, 0.5)',
                    'rgba(153, 102, 255, 0.5)',
                    'rgba(255, 99, 132, 0.5)',
                    'rgba(54, 162, 235, 0.5)',
                    'rgba(255, 159, 64, 0.5)'
                ],
                borderColor: [
                    'rgb(75, 192, 192)',
                    'rgb(255, 159, 64)',
                    'rgb(153, 102, 255)',
                    'rgb(255, 99, 132)',
                    'rgb(54, 162, 235)',
                    'rgb(255, 159, 64)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                datalabels: {
                    display: true,  // Enable labels on the chart
                    color: 'black', // Label color
                    align: 'top',   // Position of the label above the bars
                    font: {
                        weight: 'bold', // Make the font bold
                    },
                    formatter: function(value) {
                        return value.toLocaleString(); // Format to display number with commas
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: maxValue + 20,  // Dynamic Y-axis scaling
                    title: {
                        display: true,
                        text: 'Value ($) / Count'
                    }
                }
            },
            tooltips: {
                callbacks: {
                    label: function(tooltipItem, data) {
                        var label = tooltipItem.label;
                        var value = tooltipItem.raw;

                        // If hovering over Total Earned or Total Dues, show actual amount
                        if (label === 'Total Earned') {
                            return label + ': $' + totalEarnedActual.toLocaleString();  // Show actual amount
                        } else if (label === 'Total Dues') {
                            return label + ': $' + totalDuesActual.toLocaleString();  // Show actual amount
                        }

                        // For all other labels, show the count value
                        return label + ': ' + value.toLocaleString(); 
                    }
                }
            }
        }
    });
</script>



<!-- Add Bootstrap JS for responsiveness -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>