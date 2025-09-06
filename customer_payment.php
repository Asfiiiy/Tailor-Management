<?php
// customer_payment.php

// ---------------------------
// PHP Debugging Configuration
// ---------------------------

// Enable error reporting for debugging (disable in production)
ini_set('display_errors', 1); // Set to 0 in production
ini_set('display_startup_errors', 1); // Set to 0 in production
error_reporting(E_ALL);

// Custom error handler to log detailed errors
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    $errorMessage = "Error [$errno]: $errstr in $errfile on line $errline";
    error_log($errorMessage); // Log to server's error log

    // If the request expects JSON (AJAX), return JSON error
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        echo json_encode(['success' => false, 'message' => $errorMessage]);
    } else {
        // For non-AJAX requests, display a user-friendly message
        echo "<div style='color: red;'><strong>$errorMessage</strong></div>";
    }
    exit();
});

// Custom exception handler to log uncaught exceptions
set_exception_handler(function ($exception) {
    $errorMessage = "Uncaught Exception: " . $exception->getMessage() . 
                    " in " . $exception->getFile() . " on line " . $exception->getLine();
    error_log($errorMessage); // Log to server's error log

    // If the request expects JSON (AJAX), return JSON error
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        echo json_encode(['success' => false, 'message' => $errorMessage]);
    } else {
        // For non-AJAX requests, display a user-friendly message
        echo "<div style='color: red;'><strong>$errorMessage</strong></div>";
    }
    exit();
});

// Start the session
session_start();

// Function to log debug messages (optional)
function debug_log_message($message) {
    error_log("[DEBUG] " . $message);
}

// ---------------------------
// User Authentication Checks
// ---------------------------

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    debug_log_message("User not logged in. Redirecting to login.php");
    header("Location: login.php");
    exit();
}

// Check if the store_id is set in the session
if (!isset($_SESSION['store_id'])) {
    $errorMsg = 'Store ID is missing from the session. Please log in again.';
    debug_log_message($errorMsg);
    echo "<script>alert('" . addslashes($errorMsg) . "'); window.location.href = 'login.php';</script>";
    exit();
}

// Generate CSRF token if not set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    debug_log_message("Generated new CSRF token.");
}

// ---------------------------
// Include Dependencies
// ---------------------------

// Include the database connection
include 'db_connection.php';
if (!isset($conn)) {
    throw new Exception('Database connection not established.');
}
debug_log_message("Database connection established.");

// Include the OrderUpdater class
include 'OrderUpdater.php';

// Instantiate the OrderUpdater class
$orderUpdater = new OrderUpdater($conn, $_SESSION['store_id'], $_SESSION['user_id']);
if (!$orderUpdater) {
    throw new Exception('Failed to instantiate OrderUpdater.');
}
debug_log_message("OrderUpdater instantiated successfully.");

// ---------------------------
// Handle AJAX Request to Fetch Order Details
// ---------------------------

if (isset($_GET['fetch_order']) && isset($_GET['order_id'])) {
    try {
        $order_id = intval($_GET['order_id']);
        debug_log_message("Fetching details for Order ID: $order_id");
        $order = $orderUpdater->fetchOrderDetails($order_id);
        if ($order && !isset($order['error'])) {
            echo json_encode(['success' => true, 'order' => $order]);
            debug_log_message("Order details fetched successfully for Order ID: $order_id");
        } else {
            $errorMsg = $order['error'] ?? 'Order not found.';
            debug_log_message("Error fetching order details: $errorMsg");
            echo json_encode(['success' => false, 'message' => $errorMsg]);
        }
    } catch (Exception $e) {
        // This will be caught by the exception handler
        throw $e;
    }
    exit();
}

// ---------------------------
// Fetch Orders for Dropdown
// ---------------------------

try {
    $orders = $orderUpdater->fetchAllOrders();
    debug_log_message("Fetched orders for dropdown.");
} catch (Exception $e) {
    // Log the exception and show a user-friendly message
    error_log("Exception while fetching orders: " . $e->getMessage());
    $orders = null;
}

// ---------------------------
// Handle Form Submission (AJAX)
// ---------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate CSRF token
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $errorMsg = 'Invalid CSRF token.';
            debug_log_message($errorMsg);
            echo json_encode(['success' => false, 'message' => $errorMsg]);
            exit();
        }

        // Retrieve and sanitize POST data
        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
        $discount = isset($_POST['discount']) ? floatval($_POST['discount']) : 0.00;
        $payment = isset($_POST['payment']) ? floatval($_POST['payment']) : 0.00;
        $details = isset($_POST['details']) ? trim($_POST['details']) : '';

        debug_log_message("Recording payment: Order ID=$order_id, Discount=$discount, Payment=$payment, Details=$details");

        // Record the payment using the OrderUpdater class
        $result = $orderUpdater->recordPayment($order_id, $discount, $payment, $details);

        // Check for errors in the result
        if (isset($result['error'])) {
            debug_log_message("Error recording payment: " . $result['error']);
        } else {
            debug_log_message("Payment recorded successfully for Order ID: $order_id");
        }

        // Return JSON response with detailed error if any
        header('Content-Type: application/json');
        echo json_encode($result);
    } catch (Exception $e) {
        // This will be caught by the exception handler
        throw $e;
    }
    exit();
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Tailor</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <!-- Custom Styles -->
    <link rel="stylesheet" href="style3.css">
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
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'report_pending.php' ? 'active' : ''; ?>" href="report_pending.php">Pending/Confirm Report</a>
        </li>
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'report_ready.php' ? 'active' : ''; ?>" href="report_ready.php">Ready/Un-Delivered Report</a>
        </li>
    </ul>
</li>

           



             <!-- Logout -->
             <li class="nav-item">
              <a class="nav-link text-danger" href="dashboard.php">Home</a>
            </li>
            
          </ul>
          
        </div>
      </div>
    </nav>


 
    <!-- ---------------------------
         Content Section
    --------------------------- -->
    <div class="container mt-4">
        <h3 class="text-center mb-4">Customer Payment</h3>
        <div class="card p-4">
            <!-- Response Messages -->
            <div id="responseMessage"></div>
            
            <form method="POST" action="customer_payment.php" id="paymentForm">
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <!-- Order No -->
                <div class="mb-3">
                    <label for="order_id" class="form-label">Order No</label>
                    <select name="order_id" id="order_id" class="form-select" required>
    <option value="">Select Order</option>
    <?php if ($orders && $orders->num_rows > 0): ?>
        <?php while ($order = $orders->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($order['id']); ?>"><?= htmlspecialchars($order['id']); ?></option>
        <?php endwhile; ?>
    <?php else: ?>
        <option value="">No orders available</option>
    <?php endif; ?>
</select>

                </div>

                <!-- Customer Name -->
                <div class="mb-3">
                    <label for="customer_name" class="form-label">Customer Name</label>
                    <input type="text" id="customer_name" class="form-control" readonly>
                    <input type="hidden" name="customer_id" id="customer_id" required>
                </div>

                <!-- Financials -->
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="subtotal" class="form-label">Sub Total</label>
                        <input type="number" id="subtotal" name="subtotal" class="form-control" readonly>
                    </div>
                    <div class="col-md-4">
                        <label for="previous_discount" class="form-label">Previous Discount</label>
                        <input type="number" id="previous_discount" name="previous_discount" class="form-control" readonly>
                    </div>
                    <div class="col-md-4">
                        <label for="discount" class="form-label">Discount</label>
                        <input type="number" id="discount" name="discount" class="form-control" value="0" min="0" step="0.01">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="total" class="form-label">Total</label>
                        <input type="number" id="total" name="total" class="form-control" readonly>
                    </div>
                    <div class="col-md-4">
                        <label for="advance_payment" class="form-label">Advance Payment</label>
                        <input type="number" id="advance_payment" name="advance_payment" class="form-control" readonly>
                    </div>
                    <div class="col-md-4">
                        <label for="remaining" class="form-label">Remaining</label>
                        <input type="number" id="remaining" name="remaining" class="form-control" readonly>
                    </div>
                </div>

                <!-- Payment and Due -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="payment" class="form-label">Payment</label>
                        <input type="number" id="payment" name="payment" class="form-control" value="0" min="0" step="0.01">
                    </div>
                    <div class="col-md-6">
                        <label for="due" class="form-label">Due</label>
                        <input type="number" id="due" name="due" class="form-control" readonly>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="details" class="form-label">Details</label>
                    <textarea name="details" id="details" class="form-control" rows="3" placeholder="Enter payment details"></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-100">Submit</button>
            </form>
        </div>
    </div>

    <!-- ---------------------------
         JavaScript with Debugging
    --------------------------- -->
    <!-- Include Bootstrap JS and dependencies -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom Script -->
    <script>
        'use strict'; // Enable strict mode for better error handling

        // Select DOM elements
        const orderSelect = document.getElementById('order_id');
        const discountInput = document.getElementById('discount');
        const paymentInput = document.getElementById('payment');
        const form = document.getElementById('paymentForm');
        const responseDiv = document.getElementById('responseMessage');

        // Debugging: Ensure all elements are selected correctly
        if (!orderSelect) {
            console.error('Error: orderSelect element not found.');
        }
        if (!discountInput) {
            console.error('Error: discountInput element not found.');
        }
        if (!paymentInput) {
            console.error('Error: paymentInput element not found.');
        }
        if (!form) {
            console.error('Error: paymentForm element not found.');
        }
        if (!responseDiv) {
            console.error('Error: responseMessage element not found.');
        }

        // Fetch and populate order details when Order No changes
        orderSelect.addEventListener('change', function () {
            const orderId = this.value;
            debugLog(`Order selection changed. Selected Order ID: ${orderId}`);

            if (!orderId) {
                // Clear form fields if no order is selected
                debugLog('No Order ID selected. Clearing form fields.');
                clearFormFields();
                return;
            }

            // Fetch order details via AJAX
            fetch(`customer_payment.php?fetch_order=1&order_id=${orderId}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest' // To indicate AJAX request
                }
            })
                .then(response => {
                    debugLog(`Received response with status: ${response.status}`);
                    if (!response.ok) {
                        throw new Error(`Network response was not ok (${response.status})`);
                    }
                    return response.json();
                })
                .then(data => {
                    debugLog(`Fetched Order Data: ${JSON.stringify(data)}`);
                    if (data.success && data.order) {
                        populateFormFields(data.order);
                        calculateDue();
                    } else {
                        const errorMsg = data.message || 'An error occurred while fetching order details.';
                        alert(`Error: ${errorMsg}`);
                        clearFormFields();
                    }
                })
                .catch(error => {
                    console.error('Error fetching order details:', error);
                    alert('An error occurred while fetching order details. Please try again.');
                });
        });

        // Calculate Due whenever Discount or Payment changes
        discountInput.addEventListener('input', calculateDue);
        paymentInput.addEventListener('input', calculateDue);

        // Handle form submission via AJAX
        form.addEventListener('submit', function (event) {
            event.preventDefault(); // Prevent default form submission

            const csrfToken = this.csrf_token.value;
            const orderId = parseInt(document.getElementById('order_id').value, 10);
            const discount = parseFloat(document.getElementById('discount').value) || 0;
            const payment = parseFloat(document.getElementById('payment').value) || 0;
            const details = document.getElementById('details').value.trim();
            const remaining = parseFloat(document.getElementById('remaining').value) || 0;

            debugLog(`Form submitted. Order ID: ${orderId}, Discount: ${discount}, Payment: ${payment}, Details: ${details}, Remaining: ${remaining}`);

            // Validate payment does not exceed remaining
            if (payment > remaining) {
                alert('Payment exceeds the remaining balance. Please adjust the payment amount.');
                debugLog('Validation failed: Payment exceeds remaining balance.');
                return;
            }

            // Prepare data to send
            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('order_id', orderId);
            formData.append('discount', discount);
            formData.append('payment', payment);
            formData.append('details', details);

            // Send data via Fetch API
            fetch('customer_payment.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest' // To indicate AJAX request
                }
            })
                .then(response => {
                    debugLog(`Received response with status: ${response.status}`);
                    if (!response.ok) {
                        throw new Error(`Network response was not ok (${response.status})`);
                    }
                    return response.json();
                })
                .then(data => {
                    debugLog(`Payment Submission Response: ${JSON.stringify(data)}`);
                    if (data.success) {
                        responseDiv.innerHTML = `<div class="alert alert-success">${data.message || 'Payment recorded successfully.'}</div>`;
                        // Reset form fields
                        form.reset();
                        clearFormFields();
                    } else {
                        const errorMsg = data.message || 'An unknown error occurred.';
                        responseDiv.innerHTML = `<div class="alert alert-danger">Error: ${errorMsg}</div>`;
                        debugLog(`Payment recording failed: ${errorMsg}`);
                    }
                })
                .catch(error => {
                    console.error('Error recording payment:', error);
                    responseDiv.innerHTML = `<div class="alert alert-danger">An error occurred while recording the payment: ${error.message}</div>`;
                });
        });

        // Function to populate form fields with fetched data
        function populateFormFields(data) {
            document.getElementById('customer_id').value = data.customer_id;
            document.getElementById('customer_name').value = data.customer_name;
            document.getElementById('subtotal').value = data.subtotal;
            document.getElementById('previous_discount').value = data.previous_discount;
            document.getElementById('total').value = data.total;
            document.getElementById('advance_payment').value = data.advance_payment;
            document.getElementById('remaining').value = data.remaining;
            debugLog(`Form fields populated for Order ID: ${data.id}`);
        }

        // Function to clear form fields
        function clearFormFields() {
            document.getElementById('customer_id').value = '';
            document.getElementById('customer_name').value = '';
            document.getElementById('subtotal').value = '';
            document.getElementById('previous_discount').value = '';
            document.getElementById('total').value = '';
            document.getElementById('advance_payment').value = '';
            document.getElementById('remaining').value = '';
            document.getElementById('due').value = '';
            debugLog('Form fields cleared.');
        }

        // Function to calculate Due
        function calculateDue() {
            const subtotal = parseFloat(document.getElementById('subtotal').value) || 0;
            const previous_discount = parseFloat(document.getElementById('previous_discount').value) || 0;
            const discount = parseFloat(discountInput.value) || 0;
            const advance_payment = parseFloat(document.getElementById('advance_payment').value) || 0;
            const payment = parseFloat(paymentInput.value) || 0;

            const remaining = subtotal - previous_discount - discount - advance_payment;
            const due = remaining - payment;

            document.getElementById('remaining').value = remaining.toFixed(2);
            document.getElementById('due').value = due.toFixed(2);

            debugLog(`Calculated Due: Remaining = ${remaining.toFixed(2)}, Due = ${due.toFixed(2)}`);
        }

        // Function to log debug messages in JavaScript
        function debugLog(message) {
            console.log(`[DEBUG] ${message}`);
        }
    </script>

</body>
</html>
