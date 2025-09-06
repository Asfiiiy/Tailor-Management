<?php 
// Start the session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include the database connection
include 'db_connection.php';
include 'OrderUpdater.php';

// Instantiate OrderUpdater
$orderUpdater = new OrderUpdater($conn, $_SESSION['store_id'], $_SESSION['user_id']);

// Fetch Order Numbers for the logged-in user
try {
    $stmtOrders = $conn->prepare("SELECT id FROM orders WHERE user_id = ?");
    $stmtOrders->bind_param("i", $_SESSION['user_id']);
    $stmtOrders->execute();
    $orderResult = $stmtOrders->get_result();
    if (!$orderResult) {
        throw new Exception("Error fetching orders: " . $conn->error);
    }
} catch (Exception $e) {
    die($e->getMessage());
}

// Fetch Customer Names for the logged-in user
try {
    $stmtCustomers = $conn->prepare("SELECT id, name FROM customers WHERE user_id = ?");
    $stmtCustomers->bind_param("i", $_SESSION['user_id']);
    $stmtCustomers->execute();
    $customerResult = $stmtCustomers->get_result();
    if (!$customerResult) {
        throw new Exception("Error fetching customers: " . $conn->error);
    }
} catch (Exception $e) {
    die($e->getMessage());
}

// Initialize variables for search
$selectedOrder = $_GET['order_no'] ?? '';
$selectedCustomer = $_GET['customer_id'] ?? '';
$searchResults = [];

// Search Logic
if ($_SERVER['REQUEST_METHOD'] === 'GET' && (!empty($selectedOrder) || !empty($selectedCustomer))) {
    try {
        $searchQuery = "
            SELECT orders.*, customers.name AS customer_name 
            FROM orders 
            LEFT JOIN customers ON orders.customer_id = customers.id
            WHERE orders.user_id = ?";
        
        $params = [$_SESSION['user_id']];
        $types = "i";

        // Append filters dynamically
        if (!empty($selectedOrder)) {
            $searchQuery .= " AND orders.id = ?";
            $params[] = $selectedOrder;
            $types .= "i";
        }

        if (!empty($selectedCustomer)) {
            $searchQuery .= " AND customers.id = ?";
            $params[] = $selectedCustomer;
            $types .= "i";
        }

        // Prepare statement
        $stmtSearch = $conn->prepare($searchQuery);
        $stmtSearch->bind_param($types, ...$params);
        $stmtSearch->execute();
        $searchResultQuery = $stmtSearch->get_result();

        if ($searchResultQuery) {
            while ($row = $searchResultQuery->fetch_assoc()) {
                $searchResults[] = $row;
            }
        } else {
            throw new Exception("Error executing search query: " . $conn->error);
        }
    } catch (Exception $e) {
        die($e->getMessage());
    }
}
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

            <!-- <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                Backup
              </a>
              <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                <li><a class="dropdown-item" href="#">Backup</a></li>
               
              </ul>
            </li> -->

           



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
        <h2 class="text-center">Search Order by Order No</h2>
        <form method="GET" action="search_ByOrder_no.php" class="row g-3">
            <!-- Order No Dropdown -->
            <div class="col-md-6">
                <label for="order_no" class="form-label">Order No</label>
                <select id="order_no" name="order_no" class="form-select" onchange="fetchCustomerDetails(this.value)">
                    <option value="">Select Order</option>
                    <?php while ($order = mysqli_fetch_assoc($orderResult)) { ?>
                        <option value="<?php echo $order['id']; ?>" <?php echo ($selectedOrder == $order['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($order['id']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <!-- Customer Name Dropdown -->
            <div class="col-md-6">
                <label for="customer_id" class="form-label">Customer Name</label>
                <select id="customer_id" name="customer_id" class="form-select" disabled>
                    <option value="">Select Customer</option>
                    <?php while ($customer = mysqli_fetch_assoc($customerResult)) { ?>
                        <option value="<?php echo $customer['id']; ?>" <?php echo ($selectedCustomer == $customer['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($customer['name']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <!-- Submit Button -->
            <div class="col-12 text-center">
                <button type="submit" class="btn btn-primary">Search</button>
            </div>
        </form>

        <!-- Display Search Results -->
        <?php if (!empty($searchResults)) { ?>
            <h3 class="mt-4">Search Results</h3>
            <table class="table table-striped table-bordered" id="resultsTable">
                <thead class="table-primary">
                    <tr>
                        <th>Order No</th>
                        <th>Customer Name</th>
                        <th>Subtotal</th>
                        <th>Discount</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Remaining</th>
                        <th>Delivery Date</th>
                        <th>Details</th>
                        <th>Status</th>
                        <th>Update Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($searchResults as $result) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($result['id']); ?></td>
                            <td><?php echo htmlspecialchars($result['customer_name']); ?></td>
                            <td><?php echo htmlspecialchars($result['subtotal']); ?></td>
                            <td><?php echo htmlspecialchars($result['discount']); ?></td>
                            <td><?php echo htmlspecialchars($result['total']); ?></td>
                            <td><?php echo htmlspecialchars($result['paid']); ?></td>
                            <td><?php echo htmlspecialchars($result['remaining']); ?></td>
                            <td><?php echo htmlspecialchars($result['delivery_date']); ?></td>
                            <td><?php echo htmlspecialchars($result['details']); ?></td>
                            <td>
                                <span class="<?php echo ($result['status'] !== 'Order Completed') ? 'blink' : ''; ?>">
                                    <?php echo htmlspecialchars($result['status']); ?>
                                </span>
                            </td>
                            <td>
                                <select class="form-select form-select-sm update-status-dropdown" data-order-id="<?php echo $result['id']; ?>">
                                    <option value="">Select Status</option>
                                    <option value="New Order" <?php echo ($result['status'] == 'New Order') ? 'selected' : ''; ?>>New Order</option>
                                    <option value="Assigned to Staff" <?php echo ($result['status'] == 'Assigned to Staff') ? 'selected' : ''; ?>>Assigned to Staff</option>
                                    <option value="Order Ready" <?php echo ($result['status'] == 'Order Ready') ? 'selected' : ''; ?>>Order Ready</option>
                                    <option value="Order Completed" <?php echo ($result['status'] == 'Order Completed') ? 'selected' : ''; ?>>Order Completed</option>
                                </select>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && (!empty($selectedOrder) || !empty($selectedCustomer))) { ?>
            <div class="alert alert-warning mt-4 text-center" role="alert">
                No orders found matching your criteria.
            </div>
        <?php } ?>
    </div>
    <!-- Bootstrap JS Bundle -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
    <!-- Script -->
    <script>
        function fetchCustomerDetails(orderId) {
            if (orderId) {
                fetch(`fetch_customer_details.php?order_id=${orderId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.customer_id) {
                            document.getElementById('customer_id').value = data.customer_id;
                            document.getElementById('customer_id').disabled = false;
                        } else {
                            document.getElementById('customer_id').value = '';
                            document.getElementById('customer_id').disabled = true;
                        }
                    })
                    .catch(error => console.error('Error fetching customer details:', error));
            } else {
                document.getElementById('customer_id').value = '';
                document.getElementById('customer_id').disabled = true;
            }
        }

        $(document).ready(function () {
            // Initialize DataTable
            $('#resultsTable').DataTable({
                "ordering": true,
                "pageLength": 10,
                "lengthChange": true,
                "searching": true
            });

            // Handle status update
            $(document).on('change', '.update-status-dropdown', function() {
                var orderId = $(this).data('order-id');
                var newStatus = $(this).val();

                if(newStatus !== "") {
                    if(confirm('Are you sure you want to update the status?')) {
                        $.ajax({
                            url: 'update_status.php',
                            type: 'POST',
                            data: {
                                order_id: orderId,
                                new_status: newStatus
                            },
                            dataType: 'json',
                            success: function(response) {
                                if(response.success) {
                                    alert(response.message);
                                    // Reload the page to reflect changes
                                    location.reload();
                                } else {
                                    alert('Error: ' + response.message);
                                }
                            },
                            error: function() {
                                alert('An error occurred while updating the order status.');
                            }
                        });
                    } else {
                        // Revert to previous value if user cancels
                        location.reload();
                    }
                }
            });
        });
    </script>
</body>
</html>
