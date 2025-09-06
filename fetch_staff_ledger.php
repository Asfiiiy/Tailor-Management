<?php
// Include the database connection
include 'db_connection.php';

// Start the session
session_start();

// Ensure store_id is available
$store_id = $_SESSION['store_id'];

// Fetch staff ledger data from staff_payments only
$query = "
    SELECT 
        s.id, 
        s.name, 
        SUM(sp.payment) AS total_payment,
        SUM(sp.remaining) AS total_remaining_balance
    FROM staff s
    LEFT JOIN staff_payments sp ON s.id = sp.staff_id
    WHERE s.store_id = {$store_id}
    GROUP BY s.id, s.name
    ORDER BY s.name ASC
";

$result = mysqli_query($conn, $query);

// Check for query errors
if (!$result) {
    die("SQL Error: " . mysqli_error($conn));
}

// Prepare data to return as JSON
$staff_data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $staff_data[] = [
        'name' => $row['name'],
        'total_payment' => number_format($row['total_payment'], 2),
        'total_remaining_balance' => number_format($row['total_remaining_balance'], 2)
    ];
}

// Return the data as a JSON response
echo json_encode($staff_data);
?>
