<?php
// Start the session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if the store_id is set in the session
if (!isset($_SESSION['store_id'])) {
    echo "<script>alert('Store ID is missing from the session. Please log in again.'); window.location.href = 'login.php';</script>";
    exit();
}

// Include the database connection
include 'db_connection.php';

// Debugging log function
function debug_log($message) {
    error_log($message, 3, "debug.log");
}

try {
    // Get the store_id from session
    $store_id = $_SESSION['store_id'];

    // Handle AJAX request for customer balance
    if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_balance' && isset($_GET['customer_id'])) {
        $customer_id = intval($_GET['customer_id']);
        $balance_query = "SELECT balance FROM customers WHERE id = $customer_id AND store_id = $store_id";
        $balance_result = mysqli_query($conn, $balance_query);

        if ($balance_result && $row = mysqli_fetch_assoc($balance_result)) {
            echo json_encode(['balance' => $row['balance']]);
        } else {
            echo json_encode(['balance' => '0.00']);
        }
        exit();
    }

    // Fetch customers for dropdown filtered by store_id
    $customers_query = "SELECT id, name FROM customers WHERE store_id = $store_id";
    $customers_result = mysqli_query($conn, $customers_query);
    if (!$customers_result) {
        throw new Exception("Error fetching customers: " . mysqli_error($conn));
    }

    // Fetch unit prices for dropdown filtered by store_id
    $units_query = "SELECT id, unit_name, unit_price FROM unit_prices WHERE store_id = $store_id";
    $units_result = mysqli_query($conn, $units_query);
    if (!$units_result) {
        throw new Exception("Error fetching units: " . mysqli_error($conn));
    }

    // Fetch all units into an array
    $units = [];
    while ($unit = mysqli_fetch_assoc($units_result)) {
        $units[] = $unit;
    }

    // Generate unique order number
    $order_number_query = "SELECT MAX(id) AS max_id FROM orders WHERE store_id = $store_id";
    $order_number_result = mysqli_query($conn, $order_number_query);
    if (!$order_number_result) {
        throw new Exception("Error fetching order number: " . mysqli_error($conn));
    }

    $order_number_row = mysqli_fetch_assoc($order_number_result);
    $order_number = ($order_number_row['max_id'] ?? 0) + 1;

    // Form submission logic
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $user_id = intval($_SESSION['user_id']);
        $orderNo = intval($_POST['orderNo']);
        $customer_id = intval($_POST['customerName']);
        $delivery_date = mysqli_real_escape_string($conn, $_POST['deliveryDate']);
        $subtotal = floatval($_POST['subtotal']);
        $discount = floatval($_POST['discount']);
        $total = floatval($_POST['total']);
        $paid = floatval($_POST['paid']);
        $remaining = floatval($_POST['remaining']);
        $orderDetails = mysqli_real_escape_string($conn, $_POST['orderDetails']);

        // Insert order into orders table
        $insertOrderQuery = "
        INSERT INTO orders 
        (user_id, customer_id, store_id, order_date, delivery_date, subtotal, discount, total, paid, remaining, details) 
        VALUES 
        ('$user_id', '$customer_id', '$store_id', NOW(), '$delivery_date', '$subtotal', '$discount', '$total', '$paid', '$remaining', '$orderDetails')
    ";
    
        if (!mysqli_query($conn, $insertOrderQuery)) {
            throw new Exception("Error inserting order: " . mysqli_error($conn));
        }

        // Redirect with success message
        echo "<script>alert('Order added successfully!'); window.location.href = 'list_order.php';</script>";
        exit();
    }
} catch (Exception $e) {
    debug_log($e->getMessage());
    echo "<script>alert('An error occurred. Please check the debug log.');</script>";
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

    <script>
        const units = <?php echo json_encode($units); ?>;
    </script>

   <!-- HTML Form for Adding Order -->
<!-- HTML Form for Adding Order -->
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Add New Order</h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Add Order</li>
            </ol>
        </nav>
    </div>
    <div class="card p-4">
        <form id="addOrderForm" action="add_order.php" method="POST">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="orderNo" class="form-label">Order No</label>
                    <input type="text" class="form-control" id="orderNo" name="orderNo" value="<?php echo $order_number; ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label for="customerName" class="form-label">Customer Name</label>
                    <select class="form-select" id="customerName" name="customerName" required>
                        <option value="">Select Customer</option>
                        <?php while ($customer = mysqli_fetch_assoc($customers_result)) { ?>
                            <option value="<?php echo $customer['id']; ?>"><?php echo htmlspecialchars($customer['name']); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="balance" class="form-label">Balance</label>
                    <input type="text" class="form-control" id="balance" name="balance" readonly>
                </div>
                <div class="col-md-3">
                    <label for="deliveryDate" class="form-label">Delivery Date</label>
                    <input type="date" class="form-control" id="deliveryDate" name="deliveryDate" required>
                </div>
            </div>
            <h5>Description List</h5>
            <table class="table table-bordered" id="descriptionTable">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total Amount</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Rows will be added dynamically -->
                </tbody>
            </table>
            <button type="button" class="btn btn-success mb-3" id="addRow">+ Add Row</button>
            <h5>Summary</h5>
            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="subtotal" class="form-label">Sub Total</label>
                    <input type="number" class="form-control" id="subtotal" name="subtotal" readonly>
                </div>
                <div class="col-md-2">
                    <label for="discount" class="form-label">Discount</label>
                    <input type="number" class="form-control" id="discount" name="discount" min="0" value="0">
                </div>
                <div class="col-md-2">
                    <label for="total" class="form-label">Total</label>
                    <input type="number" class="form-control" id="total" name="total" readonly>
                </div>
                <div class="col-md-2">
                    <label for="paid" class="form-label">Paid</label>
                    <input type="number" class="form-control" id="paid" name="paid" min="0" value="0">
                </div>
                <div class="col-md-3">
                    <label for="remaining" class="form-label">Remaining</label>
                    <input type="number" class="form-control" id="remaining" name="remaining" readonly>
                </div>
            </div>
            <div class="mb-3">
                <label for="orderDetails" class="form-label">Order Details</label>
                <textarea class="form-control" id="orderDetails" name="orderDetails" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-submit">Submit</button>
            <button type="button" class="btn btn-secondary" id="printOrderBtn">Print</button>
        </form>
    </div>
</div>

<script>
// Handle the Print button functionality
document.getElementById('printOrderBtn').addEventListener('click', function() {
    const orderDetails = document.getElementById('addOrderForm');
    
    // Get the customer name
    const customerName = document.getElementById('customerName').options[document.getElementById('customerName').selectedIndex].text;
    const balance = document.getElementById('balance').value;
    const deliveryDate = document.getElementById('deliveryDate').value;
    const subtotal = document.getElementById('subtotal').value;
    const discount = document.getElementById('discount').value;
    const total = document.getElementById('total').value;
    const paid = document.getElementById('paid').value;
    const remaining = document.getElementById('remaining').value;
    const orderDetailsText = document.getElementById('orderDetails').value;
    
    // Capture the dynamic description list
    const descriptions = [];
    document.querySelectorAll('#descriptionTable tbody tr').forEach(row => {
        const description = row.querySelector('.description').options[row.querySelector('.description').selectedIndex].text;
        const price = row.querySelector('.price').value;
        const quantity = row.querySelector('.quantity').value;
        const totalAmount = row.querySelector('.totalAmount').value;
        descriptions.push(`<tr><td>${description}</td><td>${price}</td><td>${quantity}</td><td>${totalAmount}</td></tr>`);
    });
    
    const printContent = `
        <html>
        <head><title>Order Details</title></head>
        <body>
            <h3>Order No: ${document.getElementById('orderNo').value}</h3>
            <p><strong>Customer:</strong> ${customerName}</p>
            <p><strong>Balance:</strong> ${balance}</p>
            <p><strong>Delivery Date:</strong> ${deliveryDate}</p>
            <p><strong>Order Details:</strong> ${orderDetailsText}</p>
            <table border="1" cellpadding="5">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total Amount</th>
                    </tr>
                </thead>
                <tbody>
                    ${descriptions.join('')}
                </tbody>
            </table>
            <p><strong>Subtotal:</strong> ${subtotal}</p>
            <p><strong>Discount:</strong> ${discount}</p>
            <p><strong>Total:</strong> ${total}</p>
            <p><strong>Paid:</strong> ${paid}</p>
            <p><strong>Remaining:</strong> ${remaining}</p>
        </body>
        </html>
    `;
    
    const printWindow = window.open('', '', 'height=600,width=800');
    printWindow.document.write(printContent);
    printWindow.document.close();
    printWindow.print();
});
</script>

<script>
   document.addEventListener('DOMContentLoaded', function () {
    const customerNameSelect = document.querySelector('#customerName');
    const balanceInput = document.querySelector('#balance');
    const addRowButton = document.querySelector('#addRow');
    const tableBody = document.querySelector('#descriptionTable tbody');
    const subtotalInput = document.querySelector('#subtotal');
    const discountInput = document.querySelector('#discount');
    const totalInput = document.querySelector('#total');
    const paidInput = document.querySelector('#paid');
    const remainingInput = document.querySelector('#remaining');

    // Fetch customer balance dynamically
    customerNameSelect.addEventListener('change', function () {
        const customerId = this.value;
        if (customerId) {
            fetch(`add_order.php?ajax=get_balance&customer_id=${customerId}`)
                .then(response => response.json())
                .then(data => {
                    balanceInput.value = data.balance ? parseFloat(data.balance).toFixed(2) : '0.00';
                })
                .catch(() => {
                    balanceInput.value = '0.00';
                });
        } else {
            balanceInput.value = '';
        }
    });

    // Function to calculate subtotal, total, and remaining balance
    function updateSummary() {
        let subtotal = 0;
        document.querySelectorAll('.totalAmount').forEach(input => {
            subtotal += parseFloat(input.value) || 0;
        });

        subtotalInput.value = subtotal.toFixed(2);

        const discount = parseFloat(discountInput.value) || 0;
        const total = subtotal - discount;
        totalInput.value = total.toFixed(2);

        const paid = parseFloat(paidInput.value) || 0;
        remainingInput.value = (total - paid).toFixed(2);
    }

    // Add a new row dynamically
    addRowButton.addEventListener('click', function () {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>
                <select class="form-select description" required>
                    ${units.map(unit => `<option value="${unit.id}" data-price="${unit.unit_price}">${unit.unit_name}</option>`).join('')}
                </select>
            </td>
            <td><input type="number" class="form-control price" readonly></td>
            <td><input type="number" class="form-control quantity" min="1" value="1" required></td>
            <td><input type="number" class="form-control totalAmount" readonly></td>
            <td><button type="button" class="btn btn-danger btn-sm removeRow">X</button></td>
        `;

        tableBody.appendChild(row);

        const description = row.querySelector('.description');
        const price = row.querySelector('.price');
        const quantity = row.querySelector('.quantity');
        const totalAmount = row.querySelector('.totalAmount');

        description.addEventListener('change', function () {
            const selectedOption = description.options[description.selectedIndex];
            const unitPrice = parseFloat(selectedOption.dataset.price || 0);
            price.value = unitPrice.toFixed(2);
            totalAmount.value = (unitPrice * quantity.value).toFixed(2);
            updateSummary();
        });

        quantity.addEventListener('input', function () {
            const unitPrice = parseFloat(price.value) || 0;
            totalAmount.value = (unitPrice * quantity.value).toFixed(2);
            updateSummary();
        });

        row.querySelector('.removeRow').addEventListener('click', function () {
            row.remove();
            updateSummary();
        });
    });

    [discountInput, paidInput].forEach(input => {
        input.addEventListener('input', updateSummary);
    });
});

</script>



    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
