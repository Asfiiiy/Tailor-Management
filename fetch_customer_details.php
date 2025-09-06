<?php
// Include the database connection
include 'db_connection.php';

// Get the customer_id from the POST request
if (isset($_POST['customer_id'])) {
    $customerId = $_POST['customer_id'];

    // Query to fetch customer details
    $customerQuery = "
        SELECT 
            c.name, c.email, c.phone, c.phone1, c.phone2, c.address
        FROM 
            customers c
        WHERE 
            c.id = '$customerId'
    ";

    $customerResult = mysqli_query($conn, $customerQuery);
    if ($customerResult) {
        $customer = mysqli_fetch_assoc($customerResult);

        // Display the customer details
        echo "<h5>Customer Information</h5>";
        echo "<strong>Name:</strong> " . htmlspecialchars($customer['name']) . "<br>";
        echo "<strong>Email:</strong> " . htmlspecialchars($customer['email']) . "<br>";
        echo "<strong>Phone:</strong> " . htmlspecialchars($customer['phone']) . "<br>";
        echo "<strong>Phone 1:</strong> " . htmlspecialchars($customer['phone1']) . "<br>";
        echo "<strong>Phone 2:</strong> " . htmlspecialchars($customer['phone2']) . "<br>";
        echo "<strong>Address:</strong> " . htmlspecialchars($customer['address']) . "<br>";

        // Fetch payment details
        $paymentQuery = "
            SELECT 
                cp.payment_date, cp.subtotal, cp.previous_discount, cp.discount, cp.total, 
                cp.advance_payment, cp.remaining, cp.payment, cp.due, cp.details
            FROM 
                customer_payments cp
            WHERE 
                cp.customer_id = '$customerId'
        ";

        $paymentResult = mysqli_query($conn, $paymentQuery);
        if ($paymentResult) {
            echo "<h5>Payment History</h5>";
            echo "<table class='table'>";
            echo "<thead><tr><th>Date</th><th>Subtotal</th><th>Discount</th><th>Total</th><th>Advance Payment</th><th>Remaining</th><th>Payment</th><th>Due</th><th>Details</th></tr></thead><tbody>";
            while ($payment = mysqli_fetch_assoc($paymentResult)) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($payment['payment_date']) . "</td>";
                echo "<td>" . number_format($payment['subtotal'], 2) . "</td>";
                echo "<td>" . number_format($payment['discount'], 2) . "</td>";
                echo "<td>" . number_format($payment['total'], 2) . "</td>";
                echo "<td>" . number_format($payment['advance_payment'], 2) . "</td>";
                echo "<td>" . number_format($payment['remaining'], 2) . "</td>";
                echo "<td>" . number_format($payment['payment'], 2) . "</td>";
                echo "<td>" . number_format($payment['due'], 2) . "</td>";
                echo "<td>" . htmlspecialchars($payment['details']) . "</td>";
                echo "</tr>";
            }
            echo "</tbody></table>";
        } else {
            echo "No payment history available.";
        }
    } else {
        echo "No customer details found.";
    }
}
?>
