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

// Check if the ID is passed in the URL
if (isset($_GET['id'])) {
    $pant_id = $_GET['id'];

    // Fetch pant measurement data based on the ID
    $store_id = $_SESSION['store_id'];
    $query = "SELECT pm.id, c.name AS customer_name, pm.pant_length, pm.waist, pm.hip, pm.knee, pm.bottom, pm.thigh, pm.body, pm.inseam, pm.description
              FROM pant_measurements pm
              JOIN customers c ON pm.customer_id = c.id
              WHERE pm.id = '$pant_id' AND pm.store_id = '$store_id'";
    $result = mysqli_query($conn, $query);

    // Check if the pant measurement exists
    if (mysqli_num_rows($result) == 0) {
        echo "<script>alert('Pant measurement not found.'); window.location.href = 'pant_list.php';</script>";
        exit();
    }

    // Fetch the existing data
    $row = mysqli_fetch_assoc($result);
} else {
    echo "<script>alert('Invalid request.'); window.location.href = 'pant_list.php';</script>";
    exit();
}

// Handle the form submission for updating the data
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get the form data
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

    // Update the pant measurement in the database
    $update_query = "UPDATE pant_measurements SET
                     customer_id = '$customer_id',
                     pant_length = '$pant_length',
                     waist = '$waist',
                     hip = '$hip',
                     knee = '$knee',
                     bottom = '$bottom',
                     thigh = '$thigh',
                     body = '$body',
                     inseam = '$inseam',
                     description = '$description'
                     WHERE id = '$pant_id' AND store_id = '$store_id'";

    if (mysqli_query($conn, $update_query)) {
        echo "<script>alert('Pant measurement updated successfully.'); window.location.href = 'pant_list.php';</script>";
    } else {
        echo "<script>alert('Error updating the pant measurement: " . mysqli_error($conn) . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Update Pant Measurement</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3>Update Pant Measurement</h3>
            <a href="pant_list.php" class="btn btn-primary">Back to List</a>
        </div>

        <div class="card p-4 shadow-lg">
            <form method="POST" action="">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="customer_id" class="form-label">Customer Name</label>
                        <select name="customer_id" id="customer_id" class="form-select" required>
                            <option value="">Select Customer</option>
                            <?php
                            // Fetch customers for the logged-in store
                            $customers_query = "SELECT id, name FROM customers WHERE store_id = '$store_id'";
                            $customers_result = mysqli_query($conn, $customers_query);
                            while ($customer = mysqli_fetch_assoc($customers_result)) {
                                $selected = ($customer['id'] == $row['customer_id']) ? 'selected' : '';
                                echo "<option value='" . $customer['id'] . "' $selected>" . htmlspecialchars($customer['name']) . "</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="pant_length" class="form-label">Pant Length</label>
                        <input type="number" name="pant_length" id="pant_length" class="form-control" value="<?php echo $row['pant_length']; ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="waist" class="form-label">Waist</label>
                        <input type="number" name="waist" id="waist" class="form-control" value="<?php echo $row['waist']; ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="hip" class="form-label">Hip</label>
                        <input type="number" name="hip" id="hip" class="form-control" value="<?php echo $row['hip']; ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="knee" class="form-label">Knee</label>
                        <input type="number" name="knee" id="knee" class="form-control" value="<?php echo $row['knee']; ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="bottom" class="form-label">Bottom</label>
                        <input type="number" name="bottom" id="bottom" class="form-control" value="<?php echo $row['bottom']; ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="thigh" class="form-label">Thigh</label>
                        <input type="number" name="thigh" id="thigh" class="form-control" value="<?php echo $row['thigh']; ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="body" class="form-label">Body</label>
                        <input type="number" name="body" id="body" class="form-control" value="<?php echo $row['body']; ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="inseam" class="form-label">Inseam</label>
                        <input type="number" name="inseam" id="inseam" class="form-control" value="<?php echo $row['inseam']; ?>" required>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label">Description</label>
                        <textarea name="description" id="description" rows="3" class="form-control"><?php echo $row['description']; ?></textarea>
                    </div>
                </div>
                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-submit btn-primary">Update Measurement</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
