<?php  
// Start the session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) { // Ensure user_id is used consistently
    header("Location: login.php");
    exit();
}

// Include the database connection
include 'db_connection.php';
include 'OrderUpdater.php';
// include 'update_Status.php';

// $orderUpdater = new OrderUpdater($conn, $_SESSION['store_id'], $_SESSION['user_id']);

// Initialize OrderUpdater instance
$orderUpdater = new OrderUpdater($conn, $_SESSION['store_id'], $_SESSION['user_id']);
// Modify the query to ensure it fetches only orders associated with the logged-in store
$ordersQuery = "SELECT orders.*, 
                       customers.name AS customer_name, 
                       orders.status
                FROM orders 
                LEFT JOIN customers ON orders.customer_id = customers.id
                WHERE orders.store_id = '" . $_SESSION['store_id'] . "'"; // Ensure only the store's orders are selected
$ordersResult = mysqli_query($conn, $ordersQuery);


// Handle Delete Action via GET 'delete_id'
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']); // Use intval for security

    // Start a transaction to ensure consistency
    mysqli_begin_transaction($conn);
    try {
        // Step 1: Delete dependent rows from suit_delivered table
        $deleteChildQuery = "DELETE FROM suit_delivered WHERE order_id = '$delete_id'";
        if (!mysqli_query($conn, $deleteChildQuery)) {
            throw new Exception("Error Deleting Dependent Records: " . mysqli_error($conn));
        }

        // Step 2: Delete the order from orders table
        $deleteQuery = "DELETE FROM orders WHERE id = '$delete_id'";
        if (!mysqli_query($conn, $deleteQuery)) {
            throw new Exception("Error Deleting Order: " . mysqli_error($conn));
        }

        // Commit the transaction
        mysqli_commit($conn);
        echo "<script>alert('Order Deleted Successfully!'); window.location='list_order.php';</script>";
    } catch (Exception $e) {
        // Rollback the transaction on error
        mysqli_roll_back($conn);
        echo "<script>alert('" . $e->getMessage() . "');</script>";
    }
}

// Handle AJAX request for fetching updates
if (isset($_GET['action']) && $_GET['action'] === 'fetch_updates') {
    // Modify the query to include 'status' field
    // $ordersQuery = "SELECT orders.*, 
    //                        customers.name AS customer_name, 
    //                        orders.status
    //                 FROM orders 
    //                 LEFT JOIN customers ON orders.customer_id = customers.id";
    // $ordersResult = mysqli_query($conn, $ordersQuery);

    $ordersQuery = "SELECT orders.*, 
                       customers.name AS customer_name, 
                       orders.status
                FROM orders 
                LEFT JOIN customers ON orders.customer_id = customers.id
                WHERE orders.store_id = '" . $_SESSION['store_id'] . "'"; // Ensure only the store's orders are selected
$ordersResult = mysqli_query($conn, $ordersQuery);

    if (!$ordersResult) {
        echo json_encode(['success' => false, 'message' => 'Error fetching data: ' . mysqli_error($conn)]);
        exit();
    }

    $orders = [];
    while ($row = mysqli_fetch_assoc($ordersResult)) {
        $orders[] = $row;
    }

    echo json_encode(['success' => true, 'orders' => $orders]);
    exit();
}

// Handle AJAX request for deleting order via POST 'action=delete_order'
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_order') {
    // Ensure user is authenticated
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
        exit();
    }

    $order_id = intval($_POST['order_id']);

    if ($order_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid Order ID.']);
        exit();
    }

    // Start a transaction
    mysqli_begin_transaction($conn);
    try {
        // Step 1: Delete dependent rows from suit_delivered table
        $deleteChildQuery = "DELETE FROM suit_delivered WHERE order_id = '$order_id'";
        if (!mysqli_query($conn, $deleteChildQuery)) {
            throw new Exception("Error Deleting Dependent Records: " . mysqli_error($conn));
        }

        // Step 2: Delete the order from orders table
        $deleteQuery = "DELETE FROM orders WHERE id = '$order_id'";
        if (!mysqli_query($conn, $deleteQuery)) {
            throw new Exception("Error Deleting Order: " . mysqli_error($conn));
        }

        // Commit the transaction
        mysqli_commit($conn);
        echo json_encode(['success' => true, 'message' => 'Order Deleted Successfully!']);
    } catch (Exception $e) {
        // Rollback the transaction on error
        mysqli_roll_back($conn);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

// The initial fetch of orders is handled via AJAX, so the following query is redundant
// Remove it if not needed
/*
$query = "SELECT orders.*, 
                 customers.name AS customer_name, 
                 CASE 
                     WHEN orders.remaining <= 0 THEN 'Paid'
                     ELSE 'No'
                 END AS payment_status
          FROM orders 
          LEFT JOIN customers ON orders.customer_id = customers.id";
$result = mysqli_query($conn, $query);
if (!$result) {
    die("SQL Error: " . mysqli_error($conn));
}
*/
?>

<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Categories List - Tailor</title>
   <!-- Bootstrap CSS -->
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <!-- Custom Styles -->
    <link rel="stylesheet" href="style3.css">
    <style>
        /* Blinking effect */
        @keyframes blinker {
            50% { opacity: 0; }
        }
        .blink {
            animation: blinker 1s linear infinite;
            color: red; /* Optional: Change text color when blinking */
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-info ">
      <div class="container-fluid tie">
        <a class="navbar-brand" href="#">Tailor App</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-center" id="navbarSupportedContent" >
          <ul class="navbar-nav mb-2 mb-lg-0" class="dropdown-menu" aria-labelledby="navbarDropdown">
                    
          <li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle <?php echo in_array(basename($_SERVER['PHP_SELF']), ['dashboard.php', 'add_category.php', 'categories.php', 'expenditure.php', 'expenditure_list.php', 'unit_price_add.php', 'unit_price_list.php']) ? 'active' : ''; ?>" href="dashboard.php" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        Setting
    </a>
    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
        <li>
            <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">Dashboard</a>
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


    <div class="container mt-4">
        <h3 class="mb-4">List Orders</h3>
        <p>Total Orders: <span id="totalOrders">0</span></p>
        <table id="ordersTable" class="table table-hover table-striped table-bordered shadow-sm">
            <thead class="table-primary">
                <tr>
                    <th class="text-center">S.No</th>
                    <th class="text-center">Order No</th>
                    <th>Customer Name</th>
                    <th>Sub Total</th>
                    <th>Discount</th>
                    <th>Total</th>
                    <th>Advance</th>
                    <th>Remaining</th>
                    <th>Delivery Date</th>
                    <th>Status</th>
                    <th>Details</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody id="orderTableBody">
                <!-- Dynamic Rows Will Be Loaded Here -->
            </tbody>
        </table>
    </div>

    <!-- jQuery 3.7.0 -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function () {
            // Initialize DataTable
            const ordersTable = $('#ordersTable').DataTable({
                "ordering": true,
                "pageLength": 10,
                "lengthChange": true,
                "searching": true,
                "destroy": true // Allow re-initialization
            });

            // Function to fetch and update orders dynamically
            function fetchOrders() {
                $.ajax({
                    url: 'list_order.php', // PHP endpoint handling order fetching
                    type: 'GET',
                    data: { action: 'fetch_updates' }, // Add an action parameter for clarity
                    dataType: 'json',
                    success: function (data) {
                        if (data.success) {
                            const orders = data.orders;
                            ordersTable.clear(); // Clear existing DataTable entries
                            let totalOrders = 0;

                            orders.forEach((order, index) => {
                                totalOrders++;
                                // Determine if the status should blink
                                const blinkClass = (order.status !== 'Order Completed') ? 'blink' : '';
                                ordersTable.row.add([
                                    index + 1,
                                    order.id,
                                    order.customer_name,
                                    parseFloat(order.subtotal).toFixed(2),
                                    parseFloat(order.discount).toFixed(2),
                                    parseFloat(order.total).toFixed(2),
                                    parseFloat(order.paid).toFixed(2),
                                    parseFloat(order.remaining).toFixed(2),
                                    order.delivery_date ? order.delivery_date : 'N/A',
                                    `<span class="${blinkClass}">${order.status}</span>`,
                                    order.details,
                                    `<button class='btn btn-danger btn-sm delete-order' data-id='${order.id}'>Delete</button>`
                                ]);
                            });

                            ordersTable.draw(); // Redraw DataTable
                            $('#totalOrders').text(totalOrders);
                        } else {
                            alert('Error fetching orders: ' + data.message);
                        }
                    },
                    error: function () {
                        alert('An error occurred while fetching orders.');
                    }
                });
            }

            // Function to handle order deletion
            $(document).on('click', '.delete-order', function () {
                const orderId = $(this).data('id');

                if (confirm('Are you sure you want to delete this order?')) {
                    $.ajax({
                        url: 'list_order.php',
                        type: 'POST',
                        data: { action: 'delete_order', order_id: orderId },
                        dataType: 'json',
                        success: function (data) {
                            if (data.success) {
                                alert(data.message);
                                fetchOrders(); // Refresh orders
                            } else {
                                alert('Error deleting order: ' + data.message);
                            }
                        },
                        error: function () {
                            alert('An error occurred while deleting the order.');
                        }
                    });
                }
            });

            // Initial fetch
            fetchOrders();

            // Refresh orders every 60 seconds (optional)
            setInterval(fetchOrders, 60000);
        });
    </script>
</body>
</html>
