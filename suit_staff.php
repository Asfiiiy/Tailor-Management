<?php
// Start the session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['store_id'])) {
    header("Location: login.php");
    exit();
}

// Include the database connection
include 'db_connection.php';

// Fetch Orders for the logged-in store
$store_id = $_SESSION['store_id'];
$orderQuery = "SELECT id FROM orders 
               WHERE store_id = '$store_id' 
               AND id NOT IN (SELECT order_id FROM suit_assignments WHERE store_id = '$store_id')";
$orderResult = mysqli_query($conn, $orderQuery);
if (!$orderResult) {
    die("Error fetching orders: " . mysqli_error($conn));
}

// Fetch Staff for the logged-in store
$staffQuery = "SELECT id, name FROM staff WHERE store_id = '$store_id'";
$staffResult = mysqli_query($conn, $staffQuery);
if (!$staffResult) {
    die("Error fetching staff: " . mysqli_error($conn));
}

// Fetch Units for the logged-in store
$unitQuery = "SELECT id, unit_name FROM unit_prices WHERE store_id = '$store_id'";
$unitResult = mysqli_query($conn, $unitQuery);
if (!$unitResult) {
    die("Error fetching units: " . mysqli_error($conn));
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    
    // Dynamically fetch customer_id based on the selected order_id
    $customerQuery = "SELECT customer_id FROM orders WHERE id = '$order_id' AND store_id = '$store_id'";
    $customerResult = mysqli_query($conn, $customerQuery);
    if ($customerResult && $customerRow = mysqli_fetch_assoc($customerResult)) {
        $customer_id = $customerRow['customer_id'];
    } else {
        die("<div class='alert alert-danger'>Error: Customer not found for the selected order.</div>");
    }

    $unit_id = mysqli_real_escape_string($conn, $_POST['unit_id']);
    $quantity = mysqli_real_escape_string($conn, $_POST['quantity']);
    $staff_id = mysqli_real_escape_string($conn, $_POST['staff_id']);
    $price = mysqli_real_escape_string($conn, $_POST['price']);
    $details = mysqli_real_escape_string($conn, $_POST['details']);

    // Insert data into suit_assignments
    $insertQuery = "INSERT INTO suit_assignments (order_id, customer_id, unit_id, quantity, staff_id, price, details, store_id) 
                    VALUES ('$order_id', '$customer_id', '$unit_id', '$quantity', '$staff_id', '$price', '$details', '$store_id')";

    if (mysqli_query($conn, $insertQuery)) {
        echo "<div class='alert alert-success'>Suit assigned successfully!</div>";
    } else {
        echo "<div class='alert alert-danger'>Error: " . mysqli_error($conn) . "</div>";
    }

    // Fetch existing payment record for the staff
    $paymentQuery = "SELECT id, remaining FROM staff_payments WHERE staff_id = '$staff_id' AND store_id = '$store_id'";
    $paymentResult = mysqli_query($conn, $paymentQuery);
    
    if (mysqli_num_rows($paymentResult) > 0) {
        // If there's an existing payment, update it
        $paymentRow = mysqli_fetch_assoc($paymentResult);
        $payment_id = $paymentRow['id'];
        $current_remaining = $paymentRow['remaining'];

        // Update the payment by adding the new price to the current remaining
        $new_remaining = $current_remaining + $price; // Adding new assignment price

        // Update the existing payment record
        $updatePaymentQuery = "UPDATE staff_payments 
                               SET remaining = '$new_remaining' 
                               WHERE id = '$payment_id'";

        if (mysqli_query($conn, $updatePaymentQuery)) {
            echo "<div class='alert alert-success'>Payment updated successfully!</div>";
        } else {
            echo "<div class='alert alert-danger'>Error: " . mysqli_error($conn) . "</div>";
        }
    } else {
        // If no existing payment record, insert a new one
        $insertPaymentQuery = "INSERT INTO staff_payments (staff_id, store_id, payment, remaining, payment_date, details) 
                               VALUES ('$staff_id', '$store_id', 0, '$price', CURDATE(), '$details')";

        if (mysqli_query($conn, $insertPaymentQuery)) {
            echo "<div class='alert alert-success'>Payment record created successfully!</div>";
        } else {
            echo "<div class='alert alert-danger'>Error: " . mysqli_error($conn) . "</div>";
        }
    }
}
?>


<!-- HTML Code -->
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
       
    </ul>
</li>

           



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
<div class="container mt-5">
    <h2 class="text-center">Suit Assign to Staff</h2>
    <form action="suit_staff.php" method="POST">
        <!-- Order No and Customer Name -->
        <div class="card p-4 mb-3 shadow-sm">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="order_id" class="form-label fw-bold">Order No</label>
                    <select name="order_id" id="order_id" class="form-select" onchange="fetchOrderDetails(this.value)" required>
                        <option value="" disabled selected>Select Order</option>
                        <?php while ($row = mysqli_fetch_assoc($orderResult)) {
                            echo "<option value='{$row['id']}'>{$row['id']}</option>";
                        } ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="customer_id" class="form-label fw-bold">Customer Name</label>
                    <input type="text" name="customer_id" id="customer_id" class="form-control" readonly required>
                </div>
            </div>
        </div>

        <!-- Items Details -->
        <div class="card p-4 mb-3 shadow-sm">
            <h5 class="mb-4 text-center">Items Details</h5>
            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="unit_id" class="form-label fw-bold">Unit Name</label>
                    <select name="unit_id" id="unit_id" class="form-select" required>
                        <option value="" disabled selected>Select Unit</option>
                        <?php while ($row = mysqli_fetch_assoc($unitResult)) {
                            echo "<option value='{$row['id']}'>{$row['unit_name']}</option>";
                        } ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="quantity" class="form-label fw-bold">Quantity</label>
                    <input type="number" name="quantity" id="quantity" class="form-control" placeholder="Quantity" required>
                </div>
                <div class="col-md-3">
                    <label for="staff_id" class="form-label fw-bold">Assign To</label>
                    <select name="staff_id" id="staff_id" class="form-select" required>
                        <option value="" disabled selected>Select Staff</option>
                        <?php while ($row = mysqli_fetch_assoc($staffResult)) {
                            echo "<option value='{$row['id']}'>{$row['name']}</option>";
                        } ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="price" class="form-label fw-bold">Price</label>
                    <input type="number" name="price" id="price" class="form-control" placeholder="Price" required>
                </div>
            </div>
            <div class="mb-3">
                <label for="details" class="form-label fw-bold">Details</label>
                <textarea name="details" id="details" class="form-control" rows="3" placeholder="Details"></textarea>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="text-center">
            <button type="submit" class="btn btn-primary px-4">Submit</button>
        </div>
    </form>
</div>

<!-- JavaScript -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>

<script>
    function fetchOrderDetails(orderId) {
    if (!orderId) return;

    // Fetch order details dynamically via AJAX
    fetch(`fetch_order_details.php?order_id=${orderId}`)
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.json();
        })
        .then(data => {
            if (data.customer_name) {
                document.getElementById('customer_id').value = data.customer_name;
            } else {
                alert(data.error || 'No details found for the selected order.');
                document.getElementById('customer_id').value = '';
            }
        })
        .catch(error => {
            console.error('Error fetching order details:', error);
            alert('An error occurred while fetching order details. Please try again.');
        });
}

</script>

 
   
</body>
</html>
