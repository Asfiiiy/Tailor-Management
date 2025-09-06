<?php
// update_status.php

header('Content-Type: application/json');

// Start the session
session_start();

// Include necessary files
include 'db_connection.php';
include 'OrderUpdater.php';

// Initialize response
$response = ['success' => false, 'message' => ''];

// Check if user is authenticated
if (!isset($_SESSION['user_id']) || !isset($_SESSION['store_id'])) {
    $response['message'] = 'Unauthorized access.';
    echo json_encode($response);
    exit();
}

// Check if required POST parameters are set
if (!isset($_POST['order_id']) || !isset($_POST['new_status'])) {
    $response['message'] = 'Missing parameters.';
    echo json_encode($response);
    exit();
}

$order_id = intval($_POST['order_id']);
$new_status = $_POST['new_status'];

// Initialize OrderUpdater
$orderUpdater = new OrderUpdater($conn, $_SESSION['store_id'], $_SESSION['user_id']);

// Update the status
$result = $orderUpdater->updateOrderStatus($order_id, $new_status);

echo json_encode($result);
?>
