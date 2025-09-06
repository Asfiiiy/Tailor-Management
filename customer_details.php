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

// Get the customer_id from the URL
if (isset($_GET['customer_id'])) {
    $customerId = $_GET['customer_id'];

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
    } else {
        die("Customer not found.");
    }

    // Query to fetch payment history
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
        $payments = mysqli_fetch_all($paymentResult, MYSQLI_ASSOC);
    } else {
        $payments = [];
    }
} else {
    die("No customer ID provided.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f8f9fa;
            animation: fadeIn 0.5s ease-in;
        }
        .container {
            margin-top: 20px;
        }
        h3 {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 20px;
            text-align: center;
            color: #007bff;
            animation: colorBlink 1s linear infinite;
        }
        @keyframes colorBlink {
            /* 0% { color: #ff5733; }
            10% { color: #ffbd33; } */
            /* 20% { color: #75e100; } */
            /* 30% { color: #1e90ff; } */
            /* 40% { color: #ff33d8; } */
            50% { color: #ff9100; }
            /* 60% { color: #32cd32; } */
            /* 70% { color: #f08080; } */
            /* 80% { color: #800080; } */
            /* 90% { color: #ff4500; } */
            100% { color: #007bff; }
        }
        .card {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            background-color: #ffffff;
            animation: fadeIn 0.7s ease-in;
        }
        .table th, .table td {
            text-align: center;
            vertical-align: middle;
            font-size: 1.1rem;
        }
        .table-striped tbody tr:nth-of-type(odd) {
            background-color: #f9f9f9;
        }
        .btn-return {
            width: 100%;
            padding: 12px;
            font-size: 1.2rem;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-align: center;
            transition: background-color 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .btn-return:hover {
            background-color: #0056b3;
        }
        .customer-info p, .payment-history p {
            font-size: 1.1rem;
            margin: 5px 0;
            color: #555;
        }
        
        /* Animations */
        @keyframes fadeIn {
            0% {
                opacity: 0;
            }
            100% {
                opacity: 1;
            }
        }

        @keyframes slideInFromLeft {
            0% {
                transform: translateX(-100%);
                opacity: 0;
            }
            100% {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Media Queries for different screen sizes */
        @media (max-width: 1200px) {
            .container {
                margin-top: 15px;
            }
            h3 {
                font-size: 1.8rem;
            }
        }

        @media (max-width: 991px) {
            .container {
                margin-top: 10px;
            }
            .card {
                padding: 15px;
            }
            h3 {
                font-size: 1.6rem;
            }
        }

        @media (max-width: 767px) {
            .container {
                margin-top: 10px;
                padding-left: 5px;
                padding-right: 5px;
            }
            h3 {
                font-size: 1.4rem;
            }
            .btn-return {
                padding: 10px;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding-left: 5px;
                padding-right: 5px;
            }
            .table th, .table td {
                font-size: 0.9rem;
            }
            .customer-info p, .payment-history p {
                font-size: 1rem;
            }
            h3 {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <h3>Customer Details</h3>

    <!-- Customer Information Section -->
    <div class="card p-4 customer-info">
        <h5>Customer Information</h5>
        <p><strong>Name:</strong> <?php echo htmlspecialchars($customer['name']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($customer['email']); ?></p>
        <p><strong>Phone:</strong> <?php echo htmlspecialchars($customer['phone']); ?></p>
        <p><strong>Phone 1:</strong> <?php echo htmlspecialchars($customer['phone1']); ?></p>
        <p><strong>Phone 2:</strong> <?php echo htmlspecialchars($customer['phone2']); ?></p>
        <p><strong>Address:</strong> <?php echo htmlspecialchars($customer['address']); ?></p>
    </div>

    <!-- Payment History Section -->
    <div class="card p-4 payment-history">
        <h5>Payment History</h5>
        <?php if (!empty($payments)): ?>
            <table class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Subtotal</th>
                        <th>Discount</th>
                        <th>Total</th>
                        <th>Advance Payment</th>
                        <th>Remaining</th>
                        <th>Payment</th>
                        <th>Due</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($payment['payment_date']); ?></td>
                            <td><?php echo number_format($payment['subtotal'], 2); ?></td>
                            <td><?php echo number_format($payment['discount'], 2); ?></td>
                            <td><?php echo number_format($payment['total'], 2); ?></td>
                            <td><?php echo number_format($payment['advance_payment'], 2); ?></td>
                            <td><?php echo number_format($payment['remaining'], 2); ?></td>
                            <td><?php echo number_format($payment['payment'], 2); ?></td>
                            <td><?php echo number_format($payment['due'], 2); ?></td>
                            <td><?php echo htmlspecialchars($payment['details']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No payment history available.</p>
        <?php endif; ?>
    </div>

    <!-- Return Button -->
    <a href="customer_ledger_history.php" class="btn-return">Return to Customer Ledger</a>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
