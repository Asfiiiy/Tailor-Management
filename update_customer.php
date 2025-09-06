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

// Fetch customer details for editing
if (isset($_GET['id'])) {
    $customer_id = mysqli_real_escape_string($conn, $_GET['id']);
    $store_id = $_SESSION['store_id'];

    // Get customer data
    $query = "SELECT * FROM customers WHERE id = '$customer_id' AND store_id = '$store_id'";
    $result = mysqli_query($conn, $query);

    if (!$result) {
        die("SQL Error: " . mysqli_error($conn));
    }

    if (mysqli_num_rows($result) == 0) {
        echo "<div class='alert alert-danger'>Customer not found.</div>";
        exit();
    }

    $customer = mysqli_fetch_assoc($result);
} else {
    echo "<div class='alert alert-danger'>No customer ID provided.</div>";
    exit();
}

// Handle form submission to update customer details
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $reference = mysqli_real_escape_string($conn, $_POST['reference']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $register_no = mysqli_real_escape_string($conn, $_POST['register_no']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $town = mysqli_real_escape_string($conn, $_POST['town']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);

    // Update query
    $updateQuery = "
        UPDATE customers 
        SET name = '$name', reference = '$reference', phone1 = '$phone', register_no = '$register_no', city = '$city', town = '$town', address = '$address'
        WHERE id = '$customer_id' AND store_id = '$store_id'
    ";

    if (mysqli_query($conn, $updateQuery)) {
        // Redirect back to the list customers page after successful update
        header("Location: list_customer.php");  // Corrected URL
        exit(); // Ensure no further code is executed after the redirect
    } else {
        echo "<div class='alert alert-danger'>Error updating customer: " . mysqli_error($conn) . "</div>";
    }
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
<div class="container mt-4">
    <h3 class="text-center mb-4">Update Customer</h3>
    <div class="card p-3 shadow-sm">
        <form method="POST">
            <div class="mb-3">
                <label for="name" class="form-label">Name</label>
                <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($customer['name']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="reference" class="form-label">Reference</label>
                <input type="text" class="form-control" id="reference" name="reference" value="<?php echo htmlspecialchars($customer['reference']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="phone" class="form-label">Phone</label>
                <input type="text" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($customer['phone']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="register_no" class="form-label">Register No</label>
                <input type="text" class="form-control" id="register_no" name="register_no" value="<?php echo htmlspecialchars($customer['register_no']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="city" class="form-label">City</label>
                <input type="text" class="form-control" id="city" name="city" value="<?php echo htmlspecialchars($customer['city']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="town" class="form-label">Town</label>
                <input type="text" class="form-control" id="town" name="town" value="<?php echo htmlspecialchars($customer['town']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="address" class="form-label">Address</label>
                <textarea class="form-control" id="address" name="address" rows="3" required><?php echo htmlspecialchars($customer['address']); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="list_customer.php" class="btn btn-secondary">Cancel</a> <!-- Ensure the cancel link is correct -->
        </form>
    </div>
</div>
</body>
</html>
