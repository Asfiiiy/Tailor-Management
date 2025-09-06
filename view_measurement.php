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

// Get the measurement id from the URL
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $store_id = $_SESSION['store_id']; // Get the store ID of the logged-in user

    // Fetch the existing data from the database
    $query = "SELECT m.*, c.name AS customer_name, s.store_name 
              FROM measurements m 
              LEFT JOIN customers c ON m.customer_id = c.id 
              LEFT JOIN stores s ON m.store_id = s.store_id 
              WHERE m.id = '$id' AND m.store_id = '$store_id'";

    $result = mysqli_query($conn, $query);
    $measurement = mysqli_fetch_assoc($result);

    // If the measurement is not found, redirect to the list page
    if (!$measurement) {
        header("Location: List_measurement_cot_wscotByCustomer.php");
        exit();
    }
} else {
    // If id is not passed, redirect to the list page
    header("Location: List_measurement_cot_wscotByCustomer.php");
    exit();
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


<!-- Content -->
<div class="container mt-4">
    <h3>View Coat/Waistcoat Measurement Details</h3>
    <div class="card p-4">
        <div class="table-responsive">
            <table class="table table-bordered">
                <tr>
                    <th>Customer</th>
                    <td><?php echo htmlspecialchars($measurement['customer_name']); ?></td>
                </tr>
                <tr>
                    <th>Store</th>
                    <td><?php echo htmlspecialchars($measurement['store_name']); ?></td>
                </tr>
                <tr>
                    <th>Coat Lambai</th>
                    <td><?php echo htmlspecialchars($measurement['coat_lambai']); ?></td>
                </tr>
                <tr>
                    <th>Wascoat Lambai</th>
                    <td><?php echo htmlspecialchars($measurement['wascoat_lambai']); ?></td>
                </tr>
                <tr>
                    <th>Bazoo</th>
                    <td><?php echo htmlspecialchars($measurement['bazoo']); ?></td>
                </tr>
                <tr>
                    <th>Shoulder</th>
                    <td><?php echo htmlspecialchars($measurement['shoulder']); ?></td>
                </tr>
                <tr>
                    <th>Chati</th>
                    <td><?php echo htmlspecialchars($measurement['chati']); ?></td>
                </tr>
                <tr>
                    <th>Kamar</th>
                    <td><?php echo htmlspecialchars($measurement['kamar']); ?></td>
                </tr>
                <tr>
                    <th>Hip</th>
                    <td><?php echo htmlspecialchars($measurement['hip']); ?></td>
                </tr>
                <tr>
                    <th>Galla</th>
                    <td><?php echo htmlspecialchars($measurement['galla']); ?></td>
                </tr>
                <tr>
                    <th>Kalar Size</th>
                    <td><?php echo htmlspecialchars($measurement['kalor_size']); ?></td>
                </tr>
                <tr>
                    <th>Bazoo Design</th>
                    <td><?php echo htmlspecialchars($measurement['bazoo_design']); ?></td>
                </tr>
                <tr>
                    <th>Shoulder Design</th>
                    <td><?php echo htmlspecialchars($measurement['shoulder_design']); ?></td>
                </tr>
                <tr>
                    <th>Button Design</th>
                    <td><?php echo htmlspecialchars($measurement['button_design']); ?></td>
                </tr>
                <tr>
                    <th>Design</th>
                    <td><?php echo htmlspecialchars($measurement['design']); ?></td>
                </tr>
                <tr>
                    <th>Description</th>
                    <td><?php echo htmlspecialchars($measurement['description']); ?></td>
                </tr>
                <tr>
                    <th>Created At</th>
                    <td><?php echo htmlspecialchars($measurement['created_at']); ?></td>
                </tr>
                <tr>
                    <th>Updated At</th>
                    <td><?php echo htmlspecialchars($measurement['updated_at']); ?></td>
                </tr>
            </table>
        </div>
        <a href="List_measurement_cot_wscotByCustomer.php" class="btn btn-primary">Back to List</a>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
