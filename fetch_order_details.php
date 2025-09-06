<?php
// Include the database connection
include 'db_connection.php';

// Check if order_id is provided
if (isset($_GET['order_id'])) {
    $order_id = intval($_GET['order_id']);

    // Query to fetch customer name based on the order_id
    $query = "SELECT c.name AS customer_name 
              FROM orders o 
              JOIN customers c ON o.customer_id = c.id 
              WHERE o.id = $order_id";

    $result = mysqli_query($conn, $query);

    if ($result && $row = mysqli_fetch_assoc($result)) {
        // Return the customer details as JSON
        echo json_encode($row);
    } else {
        // Return an error response if no data is found
        echo json_encode(['error' => 'No details found for the selected order.']);
    }
} else {
    // Return an error response for invalid request
    echo json_encode(['error' => 'Invalid request.']);
}
?>
