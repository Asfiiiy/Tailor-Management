<?php
session_start();
include 'db_connection.php'; // Include your database connection

// Check if the user is logged in and store_id is set
if (!isset($_SESSION['user_id']) || !isset($_SESSION['store_id'])) {
    header("Location: user_login.php");
    exit();
}

// Fetch customers for the logged-in store
$store_id = $_SESSION['store_id'];
$query = "SELECT id, name FROM customers WHERE store_id = '$store_id'";
$result = mysqli_query($conn, $query);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_id = $_POST['customer_id'];
    $pant_length = $_POST['pant_length'];
    $waist = $_POST['waist'];
    $hip = $_POST['hip'];
    $knee = $_POST['knee'];
    $bottom = $_POST['bottom'];
    $thigh = $_POST['thigh'];
    $body = $_POST['body'];
    $inseam = $_POST['inseam'];
    $description = $_POST['description'];

    // Insert new measurement into the database
    $query = "INSERT INTO pant_measurements (customer_id, store_id, pant_length, waist, hip, knee, bottom, thigh, body, inseam, description) 
              VALUES ('$customer_id', '$store_id', '$pant_length', '$waist', '$hip', '$knee', '$bottom', '$thigh', '$body', '$inseam', '$description')";
    if (mysqli_query($conn, $query)) {
        $success_message = "Pant measurements saved successfully!";
    } else {
        $error_message = "Error saving pant measurements: " . mysqli_error($conn);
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
    </nav><div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>New Measurements (Pant)</h3>
        <a href="pant_list.php" class="btn btn-primary">Pant List</a>
    </div>

    <div class="card p-4 shadow-lg animate__animated animate__fadeIn">
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <!-- Form -->
        <form method="POST">
            <div class="row g-3">
                <!-- Customer Name -->
                <div class="col-md-6">
                    <label for="customer_id" class="form-label">
                        <img src="path/to/your/user-icon.png" alt="" class="img-icon" /> Customer Name
                    </label>
                    <select name="customer_id" id="customer_id" class="form-select" required>
                        <option value="">Select Customer</option>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Pant Length -->
                <div class="col-md-6">
                    <label for="pant_length" class="form-label">
                        <img src="pant.png" style="width: 27px; height: 30px; vertical-align: middle; margin-right: 8px;" alt="" class="img-icon" /> Pant Length
                    </label>
                    <input type="number" name="pant_length" id="pant_length" class="form-control" required>
                </div>

                <!-- Waist -->
                <div class="col-md-6">
                    <label for="waist" class="form-label">
                        <img src="human.png" style="width: 27px; height: 30px; vertical-align: middle; margin-right: 8px;" alt="" class="img-icon" /> Waist
                    </label>
                    <input type="number" name="waist" id="waist" class="form-control" required>
                </div>

                <!-- Hip -->
                <div class="col-md-6">
                    <label for="hip" class="form-label">
                        <img src="measure.png" style="width: 27px; height: 30px; vertical-align: middle; margin-right: 8px;" alt="" class="img-icon" /> Hip
                    </label>
                    <input type="number" name="hip" id="hip" class="form-control" required>
                </div>

                <!-- Knee -->
                <div class="col-md-6">
                    <label for="knee" class="form-label">
                        <img src="knee.png" style="width: 27px; height: 30px; vertical-align: middle; margin-right: 8px;" alt="" class="img-icon" /> Knee
                    </label>
                    <input type="number" name="knee" id="knee" class="form-control" required>
                </div>

                <!-- Bottom -->
                <div class="col-md-6">
                    <label for="bottom" class="form-label">
                        <img src="measure.png" style="width: 27px; height: 30px; vertical-align: middle; margin-right: 8px;" alt="" class="img-icon" /> Bottom
                    </label>
                    <input type="number" name="bottom" id="bottom" class="form-control" required>
                </div>

                <!-- Thigh -->
                <div class="col-md-6">
                    <label for="thigh" class="form-label">
                        <img src="thigh.png" style="width: 27px; height: 30px; vertical-align: middle; margin-right: 8px;" alt="" class="img-icon" /> Thigh
                    </label>
                    <input type="number" name="thigh" id="thigh" class="form-control" required>
                </div>

                <!-- Body -->
                <div class="col-md-6">
                    <label for="body" class="form-label">
                        <img src="body.png" style="width: 30px; height: 30px; vertical-align: middle; margin-right: 8px;" alt="" class="img-icon" /> Body
                    </label>
                    <input type="number" name="body" id="body" class="form-control" required>
                </div>

                <!-- Inseam -->
                <div class="col-md-6">
                    <label for="inseam" class="form-label">
                        <img src="inseam.jpg" style="width: 27px; height: 30px; vertical-align: middle; margin-right: 8px; " alt="" class="img-icon" /> Inseam
                    </label>
                    <input type="number" name="inseam" id="inseam" class="form-control" required>
                </div>

                <!-- Description -->
                <div class="col-12">
                    <label for="description" class="form-label">
                        <!-- <img src=".png" style="width: 27px; height: 30px; vertical-align: middle; margin-right: 8px;" alt="" class="img-icon" />  -->
                         Description 
                    </label>
                    <textarea name="description" id="description" rows="3" class="form-control"></textarea>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="text-center mt-4">
                <button type="submit" class="btn btn-submit">Submit</button>
            </div>
        </form>
    </div>
</div>


<!-- Bootstrap JS Bundle -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
<script src="scripts.js"></script>
</body>
</html>
