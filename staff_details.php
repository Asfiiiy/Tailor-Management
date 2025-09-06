<?php
// Start the session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Assuming the user has a store_id in their session
$user_store_id = $_SESSION['store_id'];

// Include the database connection
include 'db_connection.php'; // Assuming your connection is in a separate file

// Check if the staff_id is passed in the URL
if (isset($_GET['staff_id'])) {
    $staff_id = $_GET['staff_id'];

    // SQL query to fetch the detailed information for the selected staff member
    $staff_details_query = "SELECT sa.order_id, sa.quantity, sa.price, sp.payment, sp.remaining, sp.payment_date, sp.details, s.name as staff_name
                            FROM staff_payments sp
                            JOIN suit_assignments sa ON sa.staff_id = sp.staff_id
                            JOIN staff s ON s.id = sp.staff_id
                            WHERE sp.staff_id = ? AND sp.store_id = ?";

    // Prepare the query
    $stmt = $conn->prepare($staff_details_query);
    
    if ($stmt === false) {
        // Print an error message if the statement preparation fails
        die("Error preparing statement: " . $conn->error);
    }

    // Bind parameters and execute the query
    $stmt->bind_param("ii", $staff_id, $user_store_id); // Filter by store_id as well
    $stmt->execute();
    $details_result = $stmt->get_result();

    // Calculate the sum of price and remaining
    $total_price = 0;
    $total_remaining = 0;

    if ($details_result->num_rows > 0) {
        // Fetch the staff name and calculate the sums
        while ($row = $details_result->fetch_assoc()) {
            $total_price += $row['price'];
            $total_remaining = $row['remaining'];  // We will take the last remaining value for this staff member
            $staff_name = $row['staff_name']; // Fetching staff name
        }
    } else {
        echo "<p>No details found for this staff member.</p>";
    }

    // Reset the result pointer for re-display
    $details_result->data_seek(0);

    $stmt->close();
} else {
    echo "<p>No staff selected.</p>";
}

// Close database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Payment Details</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f9;
        }

        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        header {
            text-align: center;
            padding: 20px;
        }

        header h1 {
            margin: 0;
            color: #333;
        }

        .details-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .details-header h2 {
            margin: 0;
            color: #333;
        }

        .staff-info {
            display: flex;
            justify-content: space-between;
            width: 100%;
        }

        .staff-info p {
            font-size: 18px;
            color:rgb(17, 174, 236);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        table th, table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        table th {
            background-color:rgb(74, 192, 221);
            color: white;
        }

        table tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 14px;
            color: #777;
        }

        .btn-back {
            display: block;
            width: 200px;
            margin: 20px auto;
            padding: 10px;
            background-color:rgb(25, 224, 231);
            color: white;
            text-align: center;
            font-size: 16px;
            text-decoration: none;
            border-radius: 5px;
        }

        .btn-back:hover {
            background-color:rgb(226, 34, 140);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .details-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .staff-info p {
                font-size: 16px;
            }

            table th, table td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <header>
        <h1>Staff Payment Details</h1>
    </header>

    <div class="details-header">
        <h2>Staff #<?php echo $staff_id; ?> - Details</h2>
    </div>

    <!-- Staff Information -->
    <div class="staff-info">
        <p><strong>Staff Name: </strong><?php echo $staff_name; ?></p>
        <p><strong>Remaining: </strong><?php echo number_format($total_remaining, 2); ?></p>
        <p><strong>Total Price: </strong><?php echo number_format($total_price, 2); ?></p>
    </div>

    <?php
    if ($details_result->num_rows > 0) {
        echo "<table>";
        echo "<thead>
                <tr>
                    <th>Order ID</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Payment</th>
                    <th>Remaining</th>
                    <th>Payment Date</th>
                    <th>Details</th>
                </tr>
              </thead>";
        echo "<tbody>";

        // Output the detailed data
        while ($detail_row = $details_result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $detail_row['order_id'] . "</td>";
            echo "<td>" . $detail_row['quantity'] . "</td>";
            echo "<td>" . number_format($detail_row['price'], 2) . "</td>";
            echo "<td>" . number_format($detail_row['payment'], 2) . "</td>";
            echo "<td>" . number_format($detail_row['remaining'], 2) . "</td>";
            echo "<td>" . $detail_row['payment_date'] . "</td>";
            echo "<td>" . $detail_row['details'] . "</td>";
            echo "</tr>";
        }

        echo "</tbody>";
        echo "</table>";
    }
    ?>

    <a href="staff_ledger.php" class="btn-back">Back to Staff Ledger</a>

    <div class="footer">
        <p>&copy; 2025 Staff Payments Ledger | All rights reserved</p>
    </div>
</div>

</body>
</html>
