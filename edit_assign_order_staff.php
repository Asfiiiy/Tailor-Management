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

// Fetch suit assignment data for editing
if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    $store_id = $_SESSION['store_id'];

    // Fetch the data from the database
    $query = "
        SELECT sa.id, sa.assign_date, sa.details, sa.quantity, sa.price, 
               o.id AS order_no, 
               c.name AS customer_name, 
               s.name AS staff_name, 
               u.unit_name AS item_name
        FROM suit_assignments sa
        LEFT JOIN orders o ON sa.order_id = o.id
        LEFT JOIN customers c ON sa.customer_id = c.id
        LEFT JOIN staff s ON sa.staff_id = s.id
        LEFT JOIN unit_prices u ON sa.unit_id = u.id
        WHERE sa.id = '$id' AND sa.store_id = '$store_id'
    ";

    $result = mysqli_query($conn, $query);

    // Check if the record exists
    if (mysqli_num_rows($result) == 0) {
        echo "<div class='alert alert-danger'>Record not found or you do not have permission to edit it.</div>";
        exit();
    }

    // Fetch the data
    $row = mysqli_fetch_assoc($result);
} else {
    echo "<div class='alert alert-danger'>No ID provided to edit.</div>";
    exit();
}

// Handle the form submission to update data
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $assign_date = mysqli_real_escape_string($conn, $_POST['assign_date']);
    $details = mysqli_real_escape_string($conn, $_POST['details']);
    $quantity = mysqli_real_escape_string($conn, $_POST['quantity']);
    $price = mysqli_real_escape_string($conn, $_POST['price']);

    // Update query
    $updateQuery = "
        UPDATE suit_assignments 
        SET assign_date = '$assign_date', details = '$details', quantity = '$quantity', price = '$price'
        WHERE id = '$id' AND store_id = '$store_id'
    ";

    if (mysqli_query($conn, $updateQuery)) {
        header("Location: list_assign_order_staff.php");
        exit();
    } else {
        echo "<div class='alert alert-danger'>Error updating record: " . mysqli_error($conn) . "</div>";
    }
}

?>
<!doctype html>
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

<!-- HTML for the edit page -->
<div class="container mt-4">
    <h3 class="text-center mb-4">Edit Suit Assignment</h3>
    <div class="card p-4 shadow">
        <form method="POST">
            <div class="mb-3">
                <label for="order_no" class="form-label">Order No</label>
                <input type="text" class="form-control" id="order_no" value="<?php echo $row['order_no']; ?>" disabled>
            </div>

            <div class="mb-3">
                <label for="customer_name" class="form-label">Customer Name</label>
                <input type="text" class="form-control" id="customer_name" value="<?php echo $row['customer_name']; ?>" disabled>
            </div>

            <div class="mb-3">
                <label for="staff_name" class="form-label">Staff Name</label>
                <input type="text" class="form-control" id="staff_name" value="<?php echo $row['staff_name']; ?>" disabled>
            </div>

            <div class="mb-3">
                <label for="item_name" class="form-label">Item Name</label>
                <input type="text" class="form-control" id="item_name" value="<?php echo $row['item_name']; ?>" disabled>
            </div>

            <div class="mb-3">
                <label for="assign_date" class="form-label">Assign Date</label>
                <input type="date" class="form-control" id="assign_date" name="assign_date" value="<?php echo $row['assign_date']; ?>" required>
            </div>

            <div class="mb-3">
                <label for="quantity" class="form-label">Assign Quantity</label>
                <input type="number" class="form-control" id="quantity" name="quantity" value="<?php echo $row['quantity']; ?>" required>
            </div>

            <div class="mb-3">
                <label for="price" class="form-label">Price</label>
                <input type="text" class="form-control" id="price" name="price" value="<?php echo $row['price']; ?>" required>
            </div>

            <div class="mb-3">
                <label for="details" class="form-label">Details</label>
                <textarea class="form-control" id="details" name="details" rows="4" required><?php echo $row['details']; ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="list_assign_order_staff.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
