<?php
session_start();
include 'db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $store_id = $_SESSION['store_id'];

    // Delete query
    $deleteQuery = "DELETE FROM measurements WHERE id = '$id' AND store_id = '$store_id'";

    if (mysqli_query($conn, $deleteQuery)) {
        header("Location: List_measurement_cot_wscotByCustomer.php");
        exit();
    } else {
        echo "Error deleting record: " . mysqli_error($conn);
    }
} else {
    echo "Invalid request.";
}
